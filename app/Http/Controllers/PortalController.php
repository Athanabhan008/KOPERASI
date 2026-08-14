<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\ResignationRequest;
use App\Models\Saving;
use App\Models\SavingsType;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PortalController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        if ($request->expectsJson()) {
            $savings = Saving::with('savingsType')->where('user_id', $user->id)->get();
            $regularType = SavingsType::where('code', 'SIMP_REGULER')->first();
            $regularSaving = $regularType
                ? Saving::firstOrCreate(['user_id' => $user->id, 'savings_type_id' => $regularType->id], ['balance' => 0])
                : null;

            $totalBalance = $savings->sum('balance');
            $activeLoans = Loan::where('user_id', $user->id)->where('status', 'APPROVED')->get();
            $totalActiveLoan = $activeLoans->sum('remaining_amount');

            return response()->json([
                'total_balance' => (float) $totalBalance,
                'total_active_loan' => (float) $totalActiveLoan,
                'regular_balance' => (float) ($regularSaving->balance ?? 0),
                'savings' => $savings->map(fn ($s) => [
                    'name' => $s->savingsType->name ?? '-',
                    'balance' => (float) $s->balance,
                ]),
                'loans' => $activeLoans->map(fn ($l) => [
                    'amount' => (float) $l->amount,
                    'remaining_amount' => (float) $l->remaining_amount,
                ]),
            ]);
        }

        $otherMembers = User::where('id', '!=', $user->id)->whereIn('role', ['Anggota', 'Merchant'])->orderBy('full_name')->get();

        return view('portal.index', compact('user', 'otherMembers'));
    }

    public function transfer(Request $request)
    {
        $user = Auth::user();
        $data = $request->validate([
            'target_user_id' => ['required', 'exists:users,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'notes' => ['nullable', 'string'],
        ]);

        if ((int) $data['target_user_id'] === (int) $user->id) {
            return $this->ajaxError($request, 'Tidak dapat transfer ke akun sendiri.');
        }

        $regularType = SavingsType::where('code', 'SIMP_REGULER')->firstOrFail();

        DB::transaction(function () use ($user, $data, $regularType) {
            $mySaving = Saving::firstOrCreate(['user_id' => $user->id, 'savings_type_id' => $regularType->id], ['balance' => 0]);

            if ($mySaving->balance < $data['amount']) {
                abort(422, 'Saldo simpanan reguler tidak mencukupi.');
            }

            $mySaving->decrement('balance', $data['amount']);

            $targetSaving = Saving::firstOrCreate(['user_id' => $data['target_user_id'], 'savings_type_id' => $regularType->id], ['balance' => 0]);
            $targetSaving->increment('balance', $data['amount']);

            \App\Models\Transaction::create([
                'user_id' => $user->id,
                'savings_type_id' => $regularType->id,
                'type' => 'TRANSFER',
                'category' => 'Transfer Antar Anggota',
                'title' => 'Transfer ke ' . User::find($data['target_user_id'])->full_name,
                'amount' => $data['amount'],
                'notes' => $data['notes'] ?? null,
                'actor_id' => $user->id,
                'actor_name' => $user->full_name,
                'receipt_code' => 'TRF-' . now()->format('YmdHis'),
            ]);
        });

        return $this->ajaxSuccess($request, 'Transfer berhasil dilakukan.');
    }

    public function resign(Request $request)
    {
        $data = $request->validate(['reason' => ['required', 'string']]);

        ResignationRequest::create([
            'user_id' => Auth::id(),
            'reason' => $data['reason'],
            'status' => 'PENDING',
        ]);

        return $this->ajaxSuccess($request, 'Pengajuan pengunduran diri berhasil dikirim.');
    }
}
