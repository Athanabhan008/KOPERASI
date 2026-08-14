<?php

namespace App\Http\Controllers;

use App\Models\Investor;
use App\Models\InvestorLoan;
use Illuminate\Http\Request;

class InvestorController extends Controller
{
    public function index(Request $request)
    {
        if ($request->expectsJson()) {
            $investors = Investor::withCount('investorLoans')->latest()->get();

            return response()->json([
                'data' => $investors->map(fn ($inv) => [
                    'id' => $inv->id,
                    'name' => $inv->name,
                    'phone' => $inv->phone,
                    'email' => $inv->email,
                    'company' => $inv->company,
                ]),
            ]);
        }

        $investors = Investor::orderBy('name')->get();

        return view('investor.index', compact('investors'));
    }

    public function loans(Request $request)
    {
        $investorLoans = InvestorLoan::with('investor')->latest()->get();

        return response()->json([
            'data' => $investorLoans->map(fn ($il) => [
                'id' => $il->id,
                'investor_name' => $il->investor->name ?? '-',
                'amount' => (float) $il->amount,
                'status' => $il->status,
            ]),
        ]);
    }

    public function store(Request $request)
    {
        Investor::create($this->validateData($request));

        return $this->ajaxSuccess($request, 'Investor baru berhasil ditambahkan.');
    }

    public function update(Request $request, Investor $investor)
    {
        $investor->update($this->validateData($request));

        return $this->ajaxSuccess($request, 'Data investor berhasil diperbarui.');
    }

    public function destroy(Request $request, Investor $investor)
    {
        $investor->delete();

        return $this->ajaxSuccess($request, 'Investor berhasil dihapus.');
    }

    public function storeLoan(Request $request)
    {
        $data = $request->validate([
            'investor_id' => ['required', 'exists:investors,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'interest_percent' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);
        $data['status'] = 'PENDING';

        InvestorLoan::create($data);

        return $this->ajaxSuccess($request, 'Pinjaman dana investor berhasil dicatat.');
    }

    public function approveLoan(Request $request, InvestorLoan $investorLoan)
    {
        $investorLoan->update(['status' => 'APPROVED']);

        return $this->ajaxSuccess($request, 'Dana investor disetujui masuk kas koperasi.');
    }

    public function destroyLoan(Request $request, InvestorLoan $investorLoan)
    {
        $investorLoan->delete();

        return $this->ajaxSuccess($request, 'Data pinjaman investor berhasil dihapus.');
    }

    private function validateData(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:25'],
            'email' => ['nullable', 'email', 'max:255'],
            'company' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
