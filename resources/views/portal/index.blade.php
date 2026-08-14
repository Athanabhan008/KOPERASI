@extends('layouts.app')
@section('title', 'Portal Mandiri Anggota')

@section('content')
<div class="row g-3 mb-3">
    <div class="col-md-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#dcfce7;color:#16a34a;"><i class="fa-solid fa-wallet"></i></div>
            <div>
                <p class="text-muted small mb-1">Total Saldo Simpanan</p>
                <p class="fw-bold mb-0" id="v_totalBalance">Rp0</p>
            </div>
        </div>
    </div>
    <div class="col-md-6 col-lg-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:#ffe4e6;color:#e11d48;"><i class="fa-solid fa-hand-holding-dollar"></i></div>
            <div>
                <p class="text-muted small mb-1">Pinjaman Aktif</p>
                <p class="fw-bold mb-0" id="v_totalActiveLoan">Rp0</p>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card-kop mb-3">
            <h6 class="fw-bold mb-3">Rincian Simpanan Saya</h6>
            <table class="table table-kop" id="table-portal-savings">
                <thead><tr><th>Jenis Simpanan</th><th class="text-end">Saldo</th></tr></thead>
                <tbody><tr><td colspan="2" class="text-center text-muted">Memuat data...</td></tr></tbody>
            </table>
        </div>

        <div class="card-kop">
            <h6 class="fw-bold mb-3">Transfer Simpanan Reguler</h6>
            <form method="POST" id="formTransfer" action="{{ route('portal.transfer') }}"
                data-confirm-title="Kirim Transfer?"
                data-confirm-text="Pastikan penerima dan nominal transfer sudah benar.">
                @csrf
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Penerima</label>
                    <select name="target_user_id" class="form-select form-select-sm" required>
                        <option value="">-- Pilih Anggota --</option>
                        @foreach($otherMembers as $m)
                            <option value="{{ $m->id }}">{{ $m->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Nominal (Rp)</label>
                    <input type="number" name="amount" id="transfer_amount" class="form-control form-control-sm" min="1" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Catatan</label>
                    <input type="text" name="notes" class="form-control form-control-sm">
                </div>
                <button type="submit" class="btn btn-success w-100 fw-bold btn-sm">Kirim Transfer</button>
            </form>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card-kop mb-3">
            <h6 class="fw-bold mb-3">Pinjaman Aktif Saya</h6>
            <table class="table table-kop" id="table-portal-loans">
                <thead><tr><th>Nominal</th><th class="text-end">Sisa</th></tr></thead>
                <tbody><tr><td colspan="2" class="text-center text-muted">Memuat data...</td></tr></tbody>
            </table>
        </div>

        <div class="card-kop">
            <h6 class="fw-bold mb-3">Ajukan Pengunduran Diri</h6>
            <form method="POST" id="formResign" action="{{ route('portal.resign') }}"
                data-confirm-title="Ajukan Pengunduran Diri?"
                data-confirm-text="Pengajuan ini akan diteruskan ke pengurus untuk disetujui.">
                @csrf
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Alasan Pengunduran Diri</label>
                    <textarea name="reason" class="form-control form-control-sm" rows="3" required></textarea>
                </div>
                <button type="submit" class="btn btn-outline-danger w-100 fw-bold btn-sm">Ajukan Pengunduran Diri</button>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    async function loadPortalData() {
        try {
            const res = await fetch("{{ route('portal.index') }}", { headers: kopHeaders() });
            const json = await res.json();

            document.getElementById('v_totalBalance').textContent = formatRupiah(json.total_balance);
            document.getElementById('v_totalActiveLoan').textContent = formatRupiah(json.total_active_loan);
            document.getElementById('transfer_amount').max = json.regular_balance;

            const savingsBody = document.querySelector('#table-portal-savings tbody');
            savingsBody.innerHTML = json.savings.length
                ? json.savings.map((s) => `<tr><td>${s.name}</td><td class="text-end fw-bold">${formatRupiah(s.balance)}</td></tr>`).join('')
                : '<tr><td colspan="2" class="text-center text-muted">Belum ada data simpanan.</td></tr>';

            const loansBody = document.querySelector('#table-portal-loans tbody');
            loansBody.innerHTML = json.loans.length
                ? json.loans.map((l) => `<tr><td>${formatRupiah(l.amount)}</td><td class="text-end fw-bold">${formatRupiah(l.remaining_amount)}</td></tr>`).join('')
                : '<tr><td colspan="2" class="text-center text-muted">Tidak ada pinjaman aktif.</td></tr>';
        } catch (e) {
            kopShowErrors({ message: 'Gagal memuat data portal.' });
        }
    }

    document.getElementById('formTransfer').addEventListener('submit', function (e) {
        e.preventDefault();
        kopSubmitForm(this, { onSuccess: () => { this.reset(); loadPortalData(); } });
    });
    document.getElementById('formResign').addEventListener('submit', function (e) {
        e.preventDefault();
        kopSubmitForm(this, { onSuccess: () => this.reset() });
    });

    $(function () { loadPortalData(); });
</script>
@endsection
