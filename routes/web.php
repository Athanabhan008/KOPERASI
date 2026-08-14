<?php

use App\Http\Controllers\AnggotaController;
use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BusinessUnitController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvestorController;
use App\Http\Controllers\JurnalController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\MerchantController;
use App\Http\Controllers\PengurusController;
use App\Http\Controllers\PinjamanController;
use App\Http\Controllers\PortalController;
use App\Http\Controllers\SavingsTypeController;
use App\Http\Controllers\TellerController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes - Sistem Informasi Koperasi
| Auth berbasis session (guard 'web' bawaan Laravel), BUKAN Sanctum.
|--------------------------------------------------------------------------
*/

Route::get('/', fn () => redirect()->route('login'));

// Setup awal (Super Admin pertama) - saat database masih kosong
Route::get('/setup', [AuthController::class, 'showSetup'])->name('setup.show');
Route::post('/setup', [AuthController::class, 'setup'])->name('setup.store');

// Auth
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.store');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth.kop')->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Ganti Password - semua role
    Route::get('/ganti-password', [AuthController::class, 'showChangePassword'])->name('password.show');
    Route::post('/ganti-password', [AuthController::class, 'changePassword'])->name('password.update');

    // Portal Mandiri Anggota - semua role login bisa akses
    Route::get('/portal-anggota', [PortalController::class, 'index'])->name('portal.index');
    Route::post('/portal-anggota/transfer', [PortalController::class, 'transfer'])->name('portal.transfer');
    Route::post('/portal-anggota/resign', [PortalController::class, 'resign'])->name('portal.resign');

    // Data Anggota - Super Admin, Teller/Kasir
    Route::middleware('role:Super Admin,Teller / Kasir')->group(function () {
        Route::get('/anggota', [AnggotaController::class, 'index'])->name('anggota.index');
        Route::post('/anggota', [AnggotaController::class, 'store'])->name('anggota.store');
        Route::put('/anggota/{user}', [AnggotaController::class, 'update'])->name('anggota.update');
        Route::delete('/anggota/{user}', [AnggotaController::class, 'destroy'])->name('anggota.destroy');
        Route::post('/anggota/{user}/toggle-status', [AnggotaController::class, 'toggleStatus'])->name('anggota.toggle-status');
    });

    // Pengurus Koperasi - Super Admin
    Route::middleware('role:Super Admin')->group(function () {
        Route::get('/pengurus', [PengurusController::class, 'index'])->name('pengurus.index');
        Route::post('/pengurus', [PengurusController::class, 'store'])->name('pengurus.store');
        Route::delete('/pengurus/{user}', [PengurusController::class, 'destroy'])->name('pengurus.destroy');
    });

    // Pengaturan Jenis Simpanan - Super Admin
    Route::middleware('role:Super Admin')->group(function () {
        Route::get('/jenis-simpanan', [SavingsTypeController::class, 'index'])->name('jenis-simpanan.index');
        Route::post('/jenis-simpanan', [SavingsTypeController::class, 'store'])->name('jenis-simpanan.store');
        Route::put('/jenis-simpanan/{jenisSimpanan}', [SavingsTypeController::class, 'update'])->name('jenis-simpanan.update');
        Route::delete('/jenis-simpanan/{jenisSimpanan}', [SavingsTypeController::class, 'destroy'])->name('jenis-simpanan.destroy');
    });

    // Teller & Kasir Struk - Super Admin, Teller/Kasir
    Route::middleware('role:Super Admin,Teller / Kasir')->group(function () {
        Route::get('/teller', [TellerController::class, 'index'])->name('teller.index');
        Route::post('/teller', [TellerController::class, 'store'])->name('teller.store');
        Route::get('/teller/receipt/{transaction}', [TellerController::class, 'receipt'])->name('teller.receipt');
    });

    // Modul Pinjaman - Super Admin, Teller/Kasir, Anggota
    Route::middleware('role:Super Admin,Teller / Kasir,Anggota')->group(function () {
        Route::get('/pinjaman', [PinjamanController::class, 'index'])->name('pinjaman.index');
        Route::post('/pinjaman', [PinjamanController::class, 'store'])->name('pinjaman.store');
        Route::post('/pinjaman/{loan}/approve', [PinjamanController::class, 'approve'])->name('pinjaman.approve');
        Route::post('/pinjaman/{loan}/reject', [PinjamanController::class, 'reject'])->name('pinjaman.reject');
        Route::post('/pinjaman/{loan}/pay', [PinjamanController::class, 'pay'])->name('pinjaman.pay');
        Route::delete('/pinjaman/{loan}', [PinjamanController::class, 'destroy'])->name('pinjaman.destroy');
    });

    // Merchant / Mitra Usaha - Super Admin, Merchant, Anggota (Anggota hanya bisa akses jika owner_user_id-nya cocok, dicek di controller)
    Route::middleware('role:Super Admin,Merchant,Anggota')->group(function () {
        Route::get('/merchant', [MerchantController::class, 'index'])->name('merchant.index');
        Route::get('/merchant/payout-requests', [MerchantController::class, 'payoutRequests'])->name('merchant.payout-requests');
        Route::post('/merchant', [MerchantController::class, 'store'])->name('merchant.store');
        Route::put('/merchant/{merchant}', [MerchantController::class, 'update'])->name('merchant.update');
        Route::delete('/merchant/{merchant}', [MerchantController::class, 'destroy'])->name('merchant.destroy');
        Route::post('/merchant/{merchant}/payout', [MerchantController::class, 'payout'])->name('merchant.payout');

        // Portal Merchant (role Merchant) - tampilan & alur transaksi setara Teller
        Route::post('/merchant/portal/transaksi', [MerchantController::class, 'portalStore'])->name('merchant.portal.store');
        Route::get('/merchant/portal/transaksi', [MerchantController::class, 'portalTransactions'])->name('merchant.portal.transactions');
        Route::get('/merchant/portal/pinjaman-anggota', [MerchantController::class, 'portalMemberLoans'])->name('merchant.portal.member-loans');
        Route::get('/merchant/portal/struk/{transaction}', [MerchantController::class, 'portalReceipt'])->name('merchant.portal.receipt');
    });

    // Unit Usaha Koperasi - Super Admin, Teller/Kasir
    Route::middleware('role:Super Admin,Teller / Kasir')->group(function () {
        Route::get('/unit-usaha', [BusinessUnitController::class, 'index'])->name('unit-usaha.index');
        Route::post('/unit-usaha', [BusinessUnitController::class, 'store'])->name('unit-usaha.store');
        Route::put('/unit-usaha/{unitUsaha}', [BusinessUnitController::class, 'update'])->name('unit-usaha.update');
        Route::delete('/unit-usaha/{unitUsaha}', [BusinessUnitController::class, 'destroy'])->name('unit-usaha.destroy');
    });

    // Investor & Kreditur - Super Admin
    Route::middleware('role:Super Admin')->group(function () {
        Route::get('/investor', [InvestorController::class, 'index'])->name('investor.index');
        Route::post('/investor', [InvestorController::class, 'store'])->name('investor.store');
        Route::put('/investor/{investor}', [InvestorController::class, 'update'])->name('investor.update');
        Route::delete('/investor/{investor}', [InvestorController::class, 'destroy'])->name('investor.destroy');
        Route::get('/investor-loan', [InvestorController::class, 'loans'])->name('investor-loan.index');
        Route::post('/investor-loan', [InvestorController::class, 'storeLoan'])->name('investor-loan.store');
        Route::post('/investor-loan/{investorLoan}/approve', [InvestorController::class, 'approveLoan'])->name('investor-loan.approve');
        Route::delete('/investor-loan/{investorLoan}', [InvestorController::class, 'destroyLoan'])->name('investor-loan.destroy');
    });

    // Jurnal & Mutasi Harian - Super Admin, Teller/Kasir
    Route::middleware('role:Super Admin,Teller / Kasir')->group(function () {
        Route::get('/jurnal', [JurnalController::class, 'index'])->name('jurnal.index');
        Route::post('/jurnal', [JurnalController::class, 'store'])->name('jurnal.store');
        Route::post('/jurnal/kategori', [JurnalController::class, 'storeCategory'])->name('jurnal.kategori.store');
        Route::delete('/jurnal/{transaction}', [JurnalController::class, 'destroy'])->name('jurnal.destroy');
    });

    // Laporan Keuangan & SHU - Super Admin
    Route::middleware('role:Super Admin')->group(function () {
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/data', [LaporanController::class, 'data'])->name('laporan.data');
    });

    // Approval Center - Super Admin
    Route::middleware('role:Super Admin')->group(function () {
        Route::get('/approval', [ApprovalController::class, 'index'])->name('approval.index');
        Route::post('/approval/resignation/{resignation}/approve', [ApprovalController::class, 'approveResignation'])->name('approval.resignation.approve');
        Route::post('/approval/resignation/{resignation}/reject', [ApprovalController::class, 'rejectResignation'])->name('approval.resignation.reject');
        Route::post('/approval/payout/{payout}/approve', [ApprovalController::class, 'approvePayout'])->name('approval.payout.approve');
        Route::post('/approval/payout/{payout}/reject', [ApprovalController::class, 'rejectPayout'])->name('approval.payout.reject');
    });
});
