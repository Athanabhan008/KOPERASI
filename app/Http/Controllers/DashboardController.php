<?php

namespace App\Http\Controllers;

use App\Models\Loan;
use App\Models\Merchant;
use App\Models\Saving;
use App\Models\Transaction;
use App\Models\User;
use App\Models\BusinessUnit;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $totalAnggota = User::whereIn('role', ['Anggota', 'Merchant'])->count();
        $totalSimpanan = Saving::sum('balance');
        $totalSimpananAnggota = Saving::where('user_id', $user->id)->sum('balance');
        $totalPinjamanAktif = Loan::where('status', 'APPROVED')->sum('remaining_amount');
        $totalPinjamanAktifUser = Loan::where('user_id', $user->id)
        ->whereIn('status', ['APPROVED', 'PAID_OFF'])
        ->sum('sisa_tagihan');
        $totalSaldoMerchant = Merchant::sum('balance');
        $totalUnitUsaha = BusinessUnit::count();

        $recentTransactions = Transaction::with(['user', 'actor'])
            ->latest()
            ->take(5)
            ->get();

        return view('dashboard.index', compact(
            'user', 'totalAnggota', 'totalSimpanan', 'totalSimpananAnggota', 'totalPinjamanAktif',
            'totalPinjamanAktifUser', 'totalSaldoMerchant', 'totalUnitUsaha', 'recentTransactions'
        ));
    }
}
