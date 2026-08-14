<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\Merchant;
use App\Models\PayoutRequest;
use App\Models\Saving;
use App\Models\SavingsType;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MerchantController extends Controller
{
    /**
     * Route ini dipakai bersama:
     * - Siapa pun (role apa saja) yang tercatat sebagai owner_user_id di tabel merchants
     *   -> Portal Merchant miliknya sendiri (tampilan & alur transaksi setara Teller)
     * - Super Admin (yang bukan owner merchant manapun)
     *   -> halaman manajemen merchant (list, tambah/edit, riwayat pencairan semua merchant)
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        $merchant = Merchant::where('owner_user_id', $user->id)->first();

        if ($merchant) {
            $members = User::where('role', 'Anggota')->where('status', 'Aktif')->orderBy('full_name')->get();
            $savingsTypes = SavingsType::orderBy('id')->get();

            return view('merchant.portal', compact('merchant', 'members', 'savingsTypes'));
        }

        // Bukan pemilik merchant manapun -> hanya Super Admin yang boleh lihat halaman manajemen.
        abort_unless($user->role === 'Super Admin', 403);

        if ($request->expectsJson()) {
            $merchants = Merchant::with('owner')->latest()->get();

            return response()->json([
                'data' => $merchants->map(fn ($m) => [
                    'id' => $m->id,
                    'name' => $m->name,
                    'owner_user_id' => $m->owner_user_id,
                    'owner_name' => $m->owner->full_name ?? '-',
                    'category' => $m->category,
                    'address' => $m->address,
                    'balance' => (float) $m->balance,
                ]),
            ]);
        }

        $users = User::where('status', 'Aktif')->orderBy('full_name')->get();

        return view('merchant.index', compact('users'));
    }

    public function store(Request $request)
    {
        abort_unless(Auth::user()->role === 'Super Admin', 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'owner_user_id' => ['nullable', 'exists:users,id'],
            'category' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
        ]);

        Merchant::create($data + ['balance' => 0]);

        return $this->ajaxSuccess($request, 'Data merchant berhasil disimpan.');
    }

    public function update(Request $request, Merchant $merchant)
    {
        abort_unless(Auth::user()->role === 'Super Admin', 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'owner_user_id' => ['nullable', 'exists:users,id'],
            'category' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string'],
        ]);

        $merchant->update($data);

        return $this->ajaxSuccess($request, 'Data merchant berhasil diperbarui.');
    }

    public function destroy(Request $request, Merchant $merchant)
    {
        abort_unless(Auth::user()->role === 'Super Admin', 403);

        $merchant->delete();

        return $this->ajaxSuccess($request, 'Data merchant berhasil dihapus.');
    }

    public function payoutRequests(Request $request)
    {
        abort_unless(Auth::user()->role === 'Super Admin', 403);

        $requests = PayoutRequest::with('merchant')->where('type', 'MERCHANT')->latest()->get();

        return response()->json([
            'data' => $requests->map(fn ($r) => [
                'id' => $r->id,
                'merchant_name' => $r->merchant->name ?? '-',
                'amount' => (float) $r->amount,
                'destination' => $r->destination,
                'status' => $r->status,
            ]),
        ]);
    }

    public function payout(Request $request, Merchant $merchant)
    {
        $user = Auth::user();
        abort_unless($user->role === 'Super Admin' || $merchant->owner_user_id === $user->id, 403);

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:' . $merchant->balance],
            'destination' => ['required', 'in:CASH,TRANSFER'],
        ]);

        PayoutRequest::create([
            'type' => 'MERCHANT',
            'merchant_id' => $merchant->id,
            'amount' => $data['amount'],
            'destination' => $data['destination'],
            'status' => 'PENDING',
        ]);

        return $this->ajaxSuccess($request, 'Pengajuan pencairan saldo berhasil dikirim.');
    }

    /* =====================================================================
     * PORTAL MERCHANT
     * Merchant di sini bertindak sebagai "agen" seperti Teller:
     * - Setor / Tarik Saldo -> mempengaruhi saldo SIMPANAN anggota yang dipilih
     *   (kolom savings.balance), BUKAN saldo merchant.
     * - Bayar Pinjaman -> mengurangi kolom sisa_tagihan pada loan milik anggota
     *   yang dipilih (remaining_amount / total pengembalian tidak berubah).
     * Saldo merchant sendiri (merchants.balance) hanya bisa dicairkan lewat
     * fitur "Cairkan Saldo Merchant" (method payout(), lalu disetujui Admin).
     * ===================================================================== */

    public function portalStore(Request $request)
    {
        $user = Auth::user();
        $merchant = Merchant::where('owner_user_id', $user->id)->firstOrFail();

        $data = $request->validate([
            'tx_type' => ['required', 'in:DEPOSIT,WITHDRAW,BAYAR_PINJAMAN'],
            'user_id' => ['required', 'exists:users,id'],
            'savings_type_id' => ['required_if:tx_type,DEPOSIT,WITHDRAW', 'nullable', 'exists:savings_types,id'],
            'loan_id' => ['required_if:tx_type,BAYAR_PINJAMAN', 'nullable', 'exists:loans,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'notes' => ['nullable', 'string'],
        ]);

        $amount = (float) $data['amount'];
        $receiptCode = 'MTX-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(4));

        $transaction = DB::transaction(function () use ($data, $amount, $merchant, $receiptCode, $user) {
            $loanId = null;
            $savingsTypeId = null;

            if ($data['tx_type'] === 'DEPOSIT') {
                $savingsType = SavingsType::findOrFail($data['savings_type_id']);
                $saving = Saving::firstOrCreate(
                    ['user_id' => $data['user_id'], 'savings_type_id' => $savingsType->id],
                    ['balance' => 0]
                );
                $saving->increment('balance', $amount);

                $type = 'DEPOSIT';
                $title = 'Setor Saldo - ' . $savingsType->name . ' (via Merchant ' . $merchant->name . ')';
                $savingsTypeId = $savingsType->id;
            } elseif ($data['tx_type'] === 'WITHDRAW') {
                $savingsType = SavingsType::findOrFail($data['savings_type_id']);
                if (! $savingsType->is_withdrawable) {
                    abort(422, 'Jenis simpanan ini tidak dapat ditarik.');
                }
                $saving = Saving::firstOrCreate(
                    ['user_id' => $data['user_id'], 'savings_type_id' => $savingsType->id],
                    ['balance' => 0]
                );
                if ($saving->balance < $amount) {
                    abort(422, 'Saldo anggota tidak mencukupi untuk penarikan.');
                }
                $saving->decrement('balance', $amount);

                $type = 'WITHDRAW';
                $title = 'Tarik Saldo - ' . $savingsType->name . ' (via Merchant ' . $merchant->name . ')';
                $savingsTypeId = $savingsType->id;
            } else { // BAYAR_PINJAMAN
                $loan = Loan::where('id', $data['loan_id'])->where('user_id', $data['user_id'])->firstOrFail();

                if ($amount > $loan->sisa_tagihan) {
                    abort(422, 'Nominal melebihi sisa tagihan pinjaman.');
                }

                $sisaTagihan = max($loan->sisa_tagihan - $amount, 0);
                $loan->update([
                    'sisa_tagihan' => $sisaTagihan,
                    'status' => $sisaTagihan <= 0 ? 'PAID_OFF' : 'APPROVED',
                ]);

                $type = 'BAYAR_PINJAMAN';
                $title = 'Bayar Angsuran Pinjaman #' . $loan->id . ' (via Merchant ' . $merchant->name . ')';
                $loanId = $loan->id;
            }

            return Transaction::create([
                'user_id' => $data['user_id'],
                'merchant_id' => $merchant->id,
                'loan_id' => $loanId,
                'savings_type_id' => $savingsTypeId,
                'type' => $type,
                'category' => 'Merchant',
                'title' => $title,
                'amount' => $amount,
                'notes' => $data['notes'] ?? null,
                'actor_id' => $user->id,
                'actor_name' => $user->full_name,
                'receipt_code' => $receiptCode,
            ]);
        });

        return $this->ajaxSuccess(
            $request,
            'Transaksi berhasil diproses.',
            [
                'receipt_url' => route('merchant.portal.receipt', $transaction),
                'balance' => (float) $merchant->fresh()->balance,
            ]
        );
    }

    /**
     * Daftar pinjaman aktif (status APPROVED, sisa_tagihan > 0) milik seorang anggota.
     * Dipakai untuk mengisi pilihan pinjaman secara dinamis saat tx_type = Bayar Pinjaman.
     */
    public function portalMemberLoans(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'exists:users,id'],
        ]);

        $loans = Loan::where('user_id', $data['user_id'])
            ->where('status', 'APPROVED')
            ->where('sisa_tagihan', '>', 0)
            ->latest()
            ->get();

        return response()->json([
            'data' => $loans->map(fn ($l) => [
                'id' => $l->id,
                'label' => 'Pinjaman #' . $l->id . ' — Sisa Tagihan: ' . number_format($l->sisa_tagihan, 0, ',', '.'),
                'sisa_tagihan' => (float) $l->sisa_tagihan,
            ]),
        ]);
    }

    public function portalTransactions(Request $request)
    {
        $user = Auth::user();
        $merchant = Merchant::where('owner_user_id', $user->id)->firstOrFail();

        $transactions = Transaction::with('user')->where('merchant_id', $merchant->id)->latest()->take(30)->get();

        return response()->json([
            'data' => $transactions->map(fn ($t) => [
                'id' => $t->id,
                'created_at' => $t->created_at->format('d/m/Y H:i'),
                'user_name' => $t->user->full_name ?? '-',
                'type' => $t->type,
                'amount' => (float) $t->amount,
                'receipt_url' => route('merchant.portal.receipt', $t),
            ]),
        ]);
    }

    public function portalReceipt(Transaction $transaction)
    {
        abort_if($transaction->merchant_id === null, 404);
        $transaction->load('merchant');

        return view('merchant.portal-receipt', compact('transaction'));
    }
}
