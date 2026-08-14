@extends('layouts.app')
@section('title', 'Laporan Keuangan & SHU')

@section('content')
<div class="space-y-6">
    <!-- Header Action Bar -->
    <div class="card-kop d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3 mb-3">
        <div>
            <h5 class="fw-bold mb-1"><i class="fa-solid fa-file-invoice-dollar text-success"></i> Laporan Keuangan Lengkap &amp; Pembagian SHU</h5>
            <p class="text-muted small mb-0">Laporan Neraca (Aktiva vs Pasiva), Laba/Rugi, Rincian Simpanan, &amp; Kalkulasi SHU Proporsional. Data dimuat otomatis via AJAX.</p>
        </div>
        <button id="btnExportExcel" class="btn btn-success btn-sm fw-bold" disabled>
            <i class="fa-solid fa-file-excel"></i> Export Ke Excel (.XLSX)
        </button>
    </div>

    <div id="laporanLoading" class="card-kop text-center text-muted py-5">
        <span class="spinner-border spinner-border-sm me-2"></span> Memuat data laporan...
    </div>

    <div id="laporanContent" class="d-none">
        <!-- Section 1: Neraca & Laba Rugi -->
        <div class="row g-3 mb-3">
            <!-- NERACA -->
            <div class="col-lg-6">
                <div class="card-kop h-100">
                    <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3">
                        <h6 class="fw-bold mb-0"><i class="fa-solid fa-scale-balanced text-primary"></i> Laporan Neraca (Balance Sheet)</h6>
                        <span id="badgeBalance" class="badge">-</span>
                    </div>
                    <div class="row g-3 small">
                        <div class="col-md-6">
                            <div class="bg-primary-subtle rounded-3 p-3 h-100">
                                <p class="fw-bold text-primary text-uppercase border-bottom pb-1 mb-2">Aset / Aktiva</p>
                                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Kas / Bank:</span><strong id="v_kasBank">-</strong></div>
                                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Piutang Pinjaman:</span><strong id="v_piutang">-</strong></div>
                                <div class="d-flex justify-content-between border-top pt-2 mt-2 fw-bold text-primary"><span>TOTAL AKTIVA:</span><span id="v_totalAktiva">-</span></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="bg-secondary-subtle rounded-3 p-3 h-100">
                                <p class="fw-bold text-uppercase border-bottom pb-1 mb-2">Kewajiban &amp; Ekuitas / Pasiva</p>
                                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Simpanan Pokok:</span><strong id="v_sp">-</strong></div>
                                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Simpanan Wajib:</span><strong id="v_sw">-</strong></div>
                                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Simpanan Sukarela:</span><strong id="v_sr">-</strong></div>
                                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Saldo Merchant:</span><strong id="v_merchant">-</strong></div>
                                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Pinjaman Investor:</span><strong id="v_investor">-</strong></div>
                                <div class="d-flex justify-content-between mb-1"><span class="text-muted">Modal &amp; SHU Ditahan:</span><strong id="v_modalShu">-</strong></div>
                                <div class="d-flex justify-content-between border-top pt-2 mt-2 fw-bold"><span>TOTAL PASIVA:</span><span id="v_totalPasiva">-</span></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- LABA RUGI -->
            <div class="col-lg-6">
                <div class="card-kop h-100">
                    <div class="d-flex justify-content-between align-items-center border-bottom pb-3 mb-3">
                        <h6 class="fw-bold mb-0"><i class="fa-solid fa-chart-line text-success"></i> Laporan Laba / Rugi (Income Statement)</h6>
                        <span id="badgeLaba" class="badge">-</span>
                    </div>
                    <div class="small">
                        <div class="bg-success-subtle rounded-3 p-3 mb-2">
                            <p class="fw-bold text-success text-uppercase border-bottom pb-1 mb-2">Pendapatan Usaha</p>
                            <div class="d-flex justify-content-between mb-1"><span class="text-muted">Jasa / Bunga Pinjaman:</span><strong id="v_bunga">-</strong></div>
                            <div class="d-flex justify-content-between mb-1"><span class="text-muted">Pendapatan Unit Usaha:</span><strong id="v_unitUsaha">-</strong></div>
                            <div class="d-flex justify-content-between mb-1"><span class="text-muted">Biaya Administrasi &amp; Merchant:</span><strong id="v_adminFee">-</strong></div>
                            <div class="d-flex justify-content-between border-top pt-2 mt-2 fw-bold text-success"><span>TOTAL PENDAPATAN:</span><span id="v_totalPendapatan">-</span></div>
                        </div>
                        <div class="bg-danger-subtle rounded-3 p-3 mb-2">
                            <p class="fw-bold text-danger text-uppercase border-bottom pb-1 mb-2">Beban Operasional</p>
                            <div class="d-flex justify-content-between mb-1"><span class="text-muted">Pinjaman ke Anggota (Piutang):</span><strong id="v_bebanPinjaman">-</strong></div>
                            <div class="d-flex justify-content-between mb-1"><span class="text-muted">Transaksi Pengeluaran:</span><strong id="v_bebanPengeluaran">-</strong></div>
                            <div class="d-flex justify-content-between border-top pt-2 mt-2 fw-bold text-danger"><span>TOTAL BEBAN:</span><span id="v_totalBeban">-</span></div>
                        </div>
                        <div class="rounded-3 p-3 d-flex justify-content-between align-items-center" style="background:#0f172a;color:#fff;">
                            <div>
                                <p class="text-uppercase small mb-0" style="color:#94a3b8;">Laba Bersih / SHU Berjalan</p>
                                <p class="mb-0" style="color:#94a3b8;font-size:.7rem;">(Pendapatan Usaha - Beban Operasional)</p>
                            </div>
                            <span id="v_laba" class="fw-bold fs-4" style="color:#34d399;">-</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Section 2: Rincian Simpanan & SHU -->
        <div class="card-kop">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-3">
                <div>
                    <h6 class="fw-bold mb-1"><i class="fa-solid fa-users text-success"></i> Rincian Simpanan &amp; Pembagian SHU Proporsional Anggota</h6>
                    <p class="text-muted small mb-0">Rumus: <strong>SHU Jasa Modal</strong> (50% x SHU x Simpanan Anggota / Total Simpanan) + <strong>SHU Jasa Usaha</strong> (50% x SHU x Partisipasi Anggota / Total Partisipasi).</p>
                </div>
                <div class="w-100" style="max-width:280px;">
                    <input type="text" id="searchMember" class="form-control form-control-sm" placeholder="Cari Nama atau NIK Anggota...">
                </div>
            </div>

            <div class="row g-2 small mb-3">
                <div class="col-sm-4">
                    <div class="border rounded-3 p-3 bg-light">
                        <span class="text-muted d-block" style="font-size:.7rem;">Total Pool SHU Operasional:</span>
                        <strong id="v_poolShu">-</strong>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="border border-success-subtle rounded-3 p-3 bg-success-subtle">
                        <span class="text-success d-block" style="font-size:.7rem;">Pool SHU Jasa Modal (50%):</span>
                        <strong id="v_poolModal" class="text-success">-</strong>
                    </div>
                </div>
                <div class="col-sm-4">
                    <div class="border border-primary-subtle rounded-3 p-3 bg-primary-subtle">
                        <span class="text-primary d-block" style="font-size:.7rem;">Pool SHU Jasa Usaha (50%):</span>
                        <strong id="v_poolUsaha" class="text-primary">-</strong>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-kop align-middle w-100" id="table-shu">
                    <thead>
                        <tr>
                            <th>Anggota / NIK</th>
                            <th class="text-end">Simpanan Pokok</th>
                            <th class="text-end">Simpanan Wajib</th>
                            <th class="text-end">Simpanan Sukarela</th>
                            <th class="text-end fw-bold">Total Simpanan</th>
                            <th class="text-end">Partisipasi Usaha</th>
                            <th class="text-end text-success">SHU Jasa Modal</th>
                            <th class="text-end text-primary">SHU Jasa Usaha</th>
                            <th class="text-end fw-bold text-success">Total SHU Diterima</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                    <tfoot class="table-light fw-bold"></tfoot>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.sheetjs.com/xlsx-latest/package/dist/xlsx.full.min.js"></script>
<script src="{{ asset('js/laporan-shu.js') }}" data-endpoint="{{ route('laporan.data', [], false) }}"></script>
@endsection
