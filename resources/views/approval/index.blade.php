@extends('layouts.app')
@section('title', 'Approval Center')

@section('content')
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card-kop h-100">
            <h6 class="fw-bold mb-3">Pengunduran Diri Anggota</h6>
            <div id="listResignations"><p class="text-muted small"><span class="spinner-border spinner-border-sm"></span> Memuat...</p></div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card-kop h-100">
            <h6 class="fw-bold mb-3">Pencairan Saldo (Payout)</h6>
            <div id="listPayouts"><p class="text-muted small"><span class="spinner-border spinner-border-sm"></span> Memuat...</p></div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card-kop h-100">
            <h6 class="fw-bold mb-3">Pengajuan Pinjaman</h6>
            <div id="listLoans"><p class="text-muted small"><span class="spinner-border spinner-border-sm"></span> Memuat...</p></div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    async function loadApprovalData() {
        try {
            const res = await fetch("{{ route('approval.index') }}", { headers: kopHeaders() });
            const json = await res.json();
            renderResignations(json.resignations);
            renderPayouts(json.payouts);
            renderLoans(json.loans);
        } catch (e) {
            kopShowErrors({ message: 'Gagal memuat data approval.' });
        }
    }

    function renderResignations(list) {
        const el = document.getElementById('listResignations');
        el.innerHTML = list.length ? list.map((r) => `
            <div class="border rounded-3 p-2 mb-2">
                <div class="fw-bold small">${r.user_name}</div>
                <div class="text-muted mb-2" style="font-size:.75rem;">${r.reason || '-'}</div>
                <button type="button" class="btn btn-sm btn-outline-success" onclick="approveResignation(${r.id})">Setujui</button>
                <button type="button" class="btn btn-sm btn-outline-danger" onclick="rejectResignation(${r.id})">Tolak</button>
            </div>
        `).join('') : '<p class="text-muted small">Tidak ada pengajuan.</p>';
    }

    function renderPayouts(list) {
        const el = document.getElementById('listPayouts');
        el.innerHTML = list.length ? list.map((p) => `
            <div class="border rounded-3 p-2 mb-2">
                <div class="fw-bold small">${p.name}</div>
                <div class="text-muted mb-2" style="font-size:.75rem;">${formatRupiah(p.amount)} &middot; ${p.destination}</div>
                <button type="button" class="btn btn-sm btn-outline-success" onclick="approvePayout(${p.id})">Setujui</button>
                <button type="button" class="btn btn-sm btn-outline-danger" onclick="rejectPayout(${p.id})">Tolak</button>
            </div>
        `).join('') : '<p class="text-muted small">Tidak ada pengajuan.</p>';
    }

    function renderLoans(list) {
        const el = document.getElementById('listLoans');
        el.innerHTML = list.length ? list.map((l) => `
            <div class="border rounded-3 p-2 mb-2">
                <div class="fw-bold small">${l.user_name}</div>
                <div class="text-muted mb-2" style="font-size:.75rem;">${formatRupiah(l.amount)} &middot; ${l.tenor_months} bln</div>
                <a href="{{ route('pinjaman.index') }}" class="btn btn-sm btn-outline-primary">Kelola di Modul Pinjaman</a>
            </div>
        `).join('') : '<p class="text-muted small">Tidak ada pengajuan.</p>';
    }

    function approveResignation(id) {
        kopAjaxAction(`/approval/resignation/${id}/approve`, { title: 'Setujui Pengunduran Diri?', onSuccess: loadApprovalData });
    }
    function rejectResignation(id) {
        kopAjaxAction(`/approval/resignation/${id}/reject`, { title: 'Tolak Pengunduran Diri?', confirmColor: '#dc3545', icon: 'warning', onSuccess: loadApprovalData });
    }
    function approvePayout(id) {
        kopAjaxAction(`/approval/payout/${id}/approve`, { title: 'Setujui Pencairan?', onSuccess: loadApprovalData });
    }
    function rejectPayout(id) {
        kopAjaxAction(`/approval/payout/${id}/reject`, { title: 'Tolak Pencairan?', confirmColor: '#dc3545', icon: 'warning', onSuccess: loadApprovalData });
    }

    $(function () { loadApprovalData(); });
</script>
@endsection
