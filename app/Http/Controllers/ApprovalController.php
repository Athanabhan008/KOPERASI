<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\PayoutRequest;
use App\Models\ResignationRequest;
use Illuminate\Http\Request;

class ApprovalController extends Controller
{
    public function index(Request $request)
    {
        if ($request->expectsJson()) {
            $pendingLoans = Loan::with('user')->where('status', 'PENDING')->latest()->get();
            $pendingResignations = ResignationRequest::with('user')->where('status', 'PENDING')->latest()->get();
            $pendingPayouts = PayoutRequest::with(['merchant', 'investor'])->where('status', 'PENDING')->latest()->get();

            return response()->json([
                'loans' => $pendingLoans->map(fn ($l) => [
                    'id' => $l->id,
                    'user_name' => $l->user->full_name ?? '-',
                    'amount' => (float) $l->amount,
                    'tenor_months' => $l->tenor_months,
                ]),
                'resignations' => $pendingResignations->map(fn ($r) => [
                    'id' => $r->id,
                    'user_name' => $r->user->full_name ?? '-',
                    'reason' => $r->reason,
                ]),
                'payouts' => $pendingPayouts->map(fn ($p) => [
                    'id' => $p->id,
                    'name' => $p->merchant->name ?? ($p->investor->name ?? '-'),
                    'amount' => (float) $p->amount,
                    'destination' => $p->destination,
                ]),
            ]);
        }

        return view('approval.index');
    }

    public function approveResignation(Request $request, ResignationRequest $resignation)
    {
        $resignation->update(['status' => 'APPROVED']);
        $resignation->user->update(['status' => 'Non-Aktif']);

        return $this->ajaxSuccess($request, 'Pengajuan pengunduran diri disetujui.');
    }

    public function rejectResignation(Request $request, ResignationRequest $resignation)
    {
        $resignation->update(['status' => 'REJECTED']);

        return $this->ajaxSuccess($request, 'Pengajuan pengunduran diri ditolak.');
    }

    public function approvePayout(Request $request, PayoutRequest $payout)
    {
        $payout->update(['status' => 'APPROVED']);

        if ($payout->type === 'MERCHANT' && $payout->merchant) {
            $payout->merchant->decrement('balance', $payout->amount);
        }

        return $this->ajaxSuccess($request, 'Pengajuan pencairan disetujui.');
    }

    public function rejectPayout(Request $request, PayoutRequest $payout)
    {
        $payout->update(['status' => 'REJECTED']);

        return $this->ajaxSuccess($request, 'Pengajuan pencairan ditolak.');
    }
}
