<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PinjamanController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        if ($request->expectsJson()) {
            if ($user->role === 'Anggota') {
                $loans = Loan::with('user')->where('user_id', $user->id)->latest()->get();
            } else {
                $loans = Loan::with('user')->latest()->get();
            }

            return response()->json([
                'data' => $loans->map(fn ($l) => [
                    'id' => $l->id,
                    'user_name' => $l->user->full_name ?? '-',
                    'amount' => (float) $l->amount,
                    'tenor_months' => $l->tenor_months,
                    'interest_percent' => (float) $l->interest_percent,
                    'remaining_amount' => (float) $l->remaining_amount, // Total Pengembalian (tetap)
                    'sisa_tagihan' => (float) $l->sisa_tagihan, // Sisa yang harus dibayar (berkurang tiap angsuran)
                    'status' => $l->status,
                ]),
            ]);
        }

        $members = User::whereIn('role', ['Anggota', 'Merchant'])->where('status', 'Aktif')->orderBy('full_name')->get();

        return view('pinjaman.index', compact('members', 'user'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        $data = $request->validate([
            'user_id' => ['nullable', 'exists:users,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'tenor_months' => ['required', 'integer', 'min:1'],
            'interest_percent' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        $userId = $user->role === 'Anggota' ? $user->id : ($data['user_id'] ?? $user->id);

        // Total Pengembalian, mengikuti perhitungan hitungAngsuran() di app.js:
        // totalBayar = amount + interest_percent
        $totalPengembalian = $data['amount'] + $data['interest_percent'];

        Loan::create([
            'user_id' => $userId,
            'amount' => $data['amount'],
            'tenor_months' => $data['tenor_months'],
            'interest_percent' => $data['interest_percent'],
            'remaining_amount' => $totalPengembalian, // total pengembalian, nilai tetap
            'sisa_tagihan' => $totalPengembalian, // sisa tagihan awal = total pengembalian
            'status' => 'PENDING',
            'notes' => $data['notes'] ?? null,
        ]);

        return $this->ajaxSuccess($request, 'Pengajuan pinjaman berhasil dikirim, menunggu persetujuan.');
    }

    public function approve(Request $request, Loan $loan)
    {
        $loan->update(['status' => 'APPROVED']);

        return $this->ajaxSuccess($request, 'Pinjaman disetujui.');
    }

    public function reject(Request $request, Loan $loan)
    {
        $loan->update(['status' => 'REJECTED']);

        return $this->ajaxSuccess($request, 'Pinjaman ditolak.');
    }

    public function pay(Request $request, Loan $loan)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:' . $loan->sisa_tagihan],
        ]);

        // remaining_amount TIDAK berubah, tetap sebagai total pengembalian.
        // Yang berkurang adalah sisa_tagihan.
        $sisaTagihan = max($loan->sisa_tagihan - $data['amount'], 0);

        $loan->update([
            'sisa_tagihan' => $sisaTagihan,
            'status' => $sisaTagihan <= 0 ? 'PAID_OFF' : 'APPROVED',
        ]);

        // Catat pembayaran angsuran ke tabel transactions.
        // Sesuaikan nama kolom di sini jika struktur tabel transactions Anda berbeda.
        Transaction::create([
            'user_id' => $loan->user_id,
            'loan_id' => $loan->id,
            'type' => 'Bayar Angsuran',
            'amount' => $data['amount'],
            'description' => 'Pembayaran angsuran pinjaman #' . $loan->id,
        ]);

        return $this->ajaxSuccess($request, 'Angsuran pinjaman berhasil dicatat.');
    }

    public function destroy(Request $request, Loan $loan)
    {
        $loan->delete();

        return $this->ajaxSuccess($request, 'Data pinjaman berhasil dihapus.');
    }
}
