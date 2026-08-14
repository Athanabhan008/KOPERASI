<?php

namespace App\Http\Controllers;

use App\Models\BusinessUnit;
use App\Models\InvestorLoan;
use App\Models\Loan;
use App\Models\Merchant;
use App\Models\Saving;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;

class LaporanController extends Controller
{
    /**
     * Halaman Laporan Keuangan & SHU. Seluruh angka (neraca, laba/rugi,
     * dan pembagian SHU proporsional per anggota) dihitung di sisi
     * client (JavaScript murni) dari data mentah yang diambil via AJAX
     * lewat endpoint data() di bawah - lihat public/js/laporan-shu.js.
     */
    public function index()
    {
        return view('laporan.index');
    }

    public function data(Request $request)
    {
        $users = User::whereIn('role', ['Anggota', 'Merchant', 'Super Admin'])->get()
            ->map(fn ($u) => [
                'id' => $u->id,
                'fullName' => $u->full_name,
                'nik' => $u->nik,
                'role' => $u->role,
            ]);

        $savings = Saving::with('savingsType')->get()->map(fn ($s) => [
            'userId' => $s->user_id,
            'balance' => (float) $s->balance,
            'savingsTypeCode' => $s->savingsType?->code,
        ]);

        $loans = Loan::get()->map(fn ($l) => [
            'userId' => $l->user_id,
            'amount' => (float) $l->amount,
            'remainingAmount' => (float) $l->remaining_amount,
            'status' => $l->status,
        ]);

        $transactions = Transaction::get()->map(fn ($t) => [
            'type' => $t->type,
            'category' => $t->category,
            'title' => $t->title,
            'notes' => $t->notes,
            'amount' => (float) $t->amount,
            'actorId' => $t->actor_id,
        ]);

        $businessUnits = BusinessUnit::get()->map(fn ($bu) => [
            'name' => $bu->name,
            'category' => $bu->category,
            // Skema koperasi ini tidak menyimpan omzet unit usaha secara terpisah;
            // pemasukannya sudah tercatat lewat Jurnal (kategori transaksi IN),
            // sehingga sudah otomatis masuk ke Total Pendapatan Usaha di laporan.
            'totalRevenue' => 0,
        ]);

        $investorLoans = InvestorLoan::get()->map(fn ($il) => [
            'amount' => (float) $il->amount,
            'status' => $il->status,
        ]);

        $merchants = Merchant::get()->map(fn ($m) => [
            'balance' => (float) $m->balance,
        ]);

        return response()->json([
            'users' => $users,
            'savings' => $savings,
            'loans' => $loans,
            'transactions' => $transactions,
            'businessUnits' => $businessUnits,
            'investorLoans' => $investorLoans,
            'merchants' => $merchants,
        ]);
    }
}
