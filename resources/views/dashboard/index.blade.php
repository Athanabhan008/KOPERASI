@extends('layouts.app')
@section('title', 'Dashboard Overview')

@section('content')
<div class="rounded-4 p-4 mb-4 text-white" style="background:linear-gradient(90deg,#065f46,#0f766e);">
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
        <div>
            <h3 class="fw-bold mb-1">Halo, {{ $user->full_name }}!</h3>
            <p class="mb-0 opacity-75 small" style="font-size:.8rem;">
                Saldo Anda: <span class="fw-bold">Rp{{ number_format($totalSimpananAnggota ?? 0, 0, ',', '.') }}</span>
            </p>
        </div>
        <div class="bg-white bg-opacity-10 border border-white border-opacity-25 rounded-3 px-3 py-2 text-end">
            <div class="text-uppercase small opacity-75" style="font-size:.65rem;">Total Anggota Terdaftar</div>
            <div class="fs-4 fw-bold">{{ $totalAnggota }} Anggota</div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#dcfce7;color:#16a34a;"><i class="fa-solid fa-vault"></i></div>
            <div>
                <p class="text-muted small mb-1">Total Simpanan Seluruh Anggota</p>
                <p class="fw-bold mb-0">{{ 'Rp' . number_format($totalSimpanan, 0, ',', '.') }}</p>
            </div>
        </div>
    </div>

    <div class="col-md-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#ffe4e6;color:#e11d48;"><i class="fa-solid fa-hand-holding-dollar"></i></div>
            <div>
                <p class="text-muted small mb-1">Pinjaman Aktif Anda</p>
                <p class="fw-bold mb-0">{{ 'Rp' . number_format($totalPinjamanAktifUser, 0, ',', '.') }}</p>
            </div>
        </div>
    </div>

    @if (auth()->user()->role !== 'Anggota')
    <div class="col-md-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#ffe4e6;color:#e11d48;"><i class="fa-solid fa-hand-holding-dollar"></i></div>
            <div>
                <p class="text-muted small mb-1">Outs. Pinjaman Aktif</p>
                <p class="fw-bold mb-0">{{ 'Rp' . number_format($totalPinjamanAktif, 0, ',', '.') }}</p>
            </div>
        </div>
    </div>

    <div class="col-md-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#fef3c7;color:#b45309;"><i class="fa-solid fa-store"></i></div>
            <div>
                <p class="text-muted small mb-1">Saldo Mitra Merchant</p>
                <p class="fw-bold mb-0">{{ 'Rp' . number_format($totalSaldoMerchant, 0, ',', '.') }}</p>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#dbeafe;color:#1d4ed8;"><i class="fa-solid fa-briefcase"></i></div>
            <div>
                <p class="text-muted small mb-1">Unit Usaha Koperasi</p>
                <p class="fw-bold mb-0">{{ $totalUnitUsaha }} Unit</p>
            </div>
        </div>
    </div>
    @endif
</div>

<div class="card-kop">
    <h6 class="fw-bold mb-3"><i class="fa-solid fa-clock-rotate-left text-success"></i> Transaksi Terakhir</h6>

    @if($recentTransactions->isEmpty())
        <div class="text-center text-muted py-5">
            <i class="fa-solid fa-inbox fa-2x mb-2 d-block"></i>
            Belum ada transaksi. Silakan input transaksi manual via Kasir Teller / Portal Anggota.
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-kop align-middle mb-0" id="table-dashboard">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Kategori / Deskripsi</th>
                        <th>Tipe</th>
                        <th class="text-end">Nominal</th>
                        <th class="text-center">Petugas/Aktor</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($recentTransactions as $t)
                        <tr>
                            <td>{{ $t->created_at->translatedFormat('d M Y H:i') }}</td>
                            <td>
                                <div class="fw-bold">{{ $t->title }}</div>
                                <div class="text-muted" style="font-size:.7rem;">{{ $t->notes ?? '-' }}</div>
                            </td>
                            <td>
                                @php $isIn = in_array($t->type, ['IN','DEPOSIT']); @endphp
                                <span class="badge {{ $isIn ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                                    {{ $isIn ? 'PEMASUKAN' : 'PENGELUARAN' }}
                                </span>
                            </td>
                            <td class="text-end fw-bold">{{ 'Rp' . number_format($t->amount, 0, ',', '.') }}</td>
                            <td class="text-center">{{ $t->actor_name ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection

@section('scripts')
<script>
    $(function () {
        initKopDataTable('#table-dashboard', { order: [] });
    });
</script>
@endsection
