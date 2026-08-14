<?php

namespace App\Http\Controllers;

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
    public function index(Request $request)
    {
        if ($request->expectsJson()) {
            $recentTransactions = Transaction::with(['user', 'savingsType'])->latest()->take(30)->get();

            return response()->json([
                'data' => $recentTransactions->map(fn ($t) => [
                    'id' => $t->id,
                    'created_at' => $t->created_at->format('d/m/Y H:i'),
                    'user_name' => $t->user->full_name ?? '-',
                    'type' => $t->type,
                    'amount' => (float) $t->amount,
                    'receipt_url' => route('teller.receipt', $t),
                ]),
            ]);
        }

        $members = User::whereIn('role', ['Anggota', 'Merchant'])->where('status', 'Aktif')->orderBy('full_name')->get();
        $savingsTypes = SavingsType::orderBy('id')->get();

        return view('teller.index', compact('members', 'savingsTypes'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'tx_type' => ['required', 'in:DEPOSIT,WITHDRAW,TRANSFER'],
            'user_id' => ['required', 'exists:users,id'],
            'savings_type_id' => ['required', 'exists:savings_types,id'],
            'target_user_id' => ['nullable', 'exists:users,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'notes' => ['nullable', 'string'],
        ]);

        $amount = (float) $data['amount'];
        $savingsType = SavingsType::findOrFail($data['savings_type_id']);
        $receiptCode = 'TRX-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(4));

        $transaction = DB::transaction(function () use ($data, $amount, $savingsType, $receiptCode) {
            $saving = Saving::firstOrCreate(
                ['user_id' => $data['user_id'], 'savings_type_id' => $savingsType->id],
                ['balance' => 0]
            );

            if ($data['tx_type'] === 'DEPOSIT') {
                $saving->increment('balance', $amount);
                $type = 'DEPOSIT';
            } elseif ($data['tx_type'] === 'WITHDRAW') {
                if (! $savingsType->is_withdrawable) {
                    abort(422, 'Jenis simpanan ini tidak dapat ditarik.');
                }
                if ($saving->balance < $amount) {
                    abort(422, 'Saldo tidak mencukupi untuk penarikan.');
                }
                $saving->decrement('balance', $amount);
                $type = 'WITHDRAW';
            } else { // TRANSFER
                if (! $savingsType->is_withdrawable) {
                    abort(422, 'Jenis simpanan ini tidak dapat ditransfer.');
                }
                if ($saving->balance < $amount) {
                    abort(422, 'Saldo tidak mencukupi untuk transfer.');
                }
                if (empty($data['target_user_id'])) {
                    abort(422, 'Penerima transfer wajib dipilih.');
                }
                $saving->decrement('balance', $amount);

                $targetSaving = Saving::firstOrCreate(
                    ['user_id' => $data['target_user_id'], 'savings_type_id' => $savingsType->id],
                    ['balance' => 0]
                );
                $targetSaving->increment('balance', $amount);
                $type = 'TRANSFER';
            }

            return Transaction::create([
                'user_id' => $data['user_id'],
                'savings_type_id' => $savingsType->id,
                'type' => $type,
                'category' => 'Simpanan',
                'title' => $type . ' - ' . $savingsType->name,
                'amount' => $amount,
                'notes' => $data['notes'] ?? null,
                'actor_id' => Auth::id(),
                'actor_name' => Auth::user()->full_name,
                'receipt_code' => $receiptCode,
            ]);
        });

        return $this->ajaxSuccess(
            $request,
            'Transaksi berhasil diproses.',
            ['receipt_url' => route('teller.receipt', $transaction)],
            redirect()->route('teller.index')
        );
    }

    public function receipt(Transaction $transaction)
    {
        $transaction->load(['user', 'savingsType', 'actor']);

        return view('teller.receipt', compact('transaction'));
    }
}
