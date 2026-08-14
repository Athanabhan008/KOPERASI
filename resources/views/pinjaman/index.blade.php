@extends('layouts.app')
@section('title', 'Modul Pinjaman')

@section('content')
<div class="row g-3">
    <div class="col-lg-5">
        <div class="card-kop">
            <h6 class="fw-bold mb-3"><i class="fa-solid fa-hand-holding-dollar text-success"></i> Pengajuan Pinjaman</h6>
            <form method="POST" id="formPinjaman" class="ajax-form" action="{{ route('pinjaman.store') }}" data-ajax-table="#table-pinjaman"
                data-confirm-title="Ajukan Pinjaman?"
                data-confirm-text="Pastikan nominal, tenor, dan bunga pinjaman sudah benar.">
                @csrf
                @if($user->role !== 'Anggota')
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Anggota</label>
                        <select name="user_id" class="form-select form-select-sm" required>
                            <option value="">-- Pilih Anggota --</option>
                            @foreach($members as $m)
                                <option value="{{ $m->id }}">{{ $m->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Nominal Pinjaman (Rp)</label>
                    <input type="number" name="amount" id="loan_amount" class="form-control form-control-sm" min="1" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Tenor (Bulan)</label>
                    <input type="number" name="tenor_months" id="loan_tenor" class="form-control form-control-sm" value="12" min="1" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Jasa/Keuntungan</label>
                    <input type="number" name="interest_percent" id="loan_interest" class="form-control form-control-sm" value="5" step="0.1" min="0" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Catatan</label>
                    <textarea name="notes" class="form-control form-control-sm" rows="2"></textarea>
                </div>

                <div class="bg-light border rounded-3 p-2 mb-3" id="loan_simulation_result"></div>

                <button type="submit" class="btn btn-success w-100 fw-bold btn-sm">Ajukan Pinjaman</button>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card-kop">
            <h6 class="fw-bold mb-3">Daftar Pinjaman</h6>
            <div class="table-responsive">
                <table class="table table-kop align-middle w-100" id="table-pinjaman">
                    <thead>
                        <tr>
                            <th>Anggota</th>
                            <th class="text-end">Total Pengembalian</th>
                            <th class="text-end">Sisa Tagihan</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

@if($user->role !== 'Anggota')
<div class="modal fade" id="modalBayarAngsuran" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <form method="POST" id="formBayarAngsuran" class="ajax-form" data-ajax-table="#table-pinjaman"
                data-confirm-title="Bayar Angsuran?"
                data-confirm-text="Pastikan nominal angsuran sudah benar.">
                @csrf
                <div class="modal-header"><h6 class="modal-title">Bayar Angsuran</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="number" name="amount" id="bayar_amount" class="form-control form-control-sm" min="1" required placeholder="Nominal angsuran">
                </div>
                <div class="modal-footer">
                    <button class="btn btn-sm btn-success w-100">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection

@section('scripts')
<script>
    const isStaff = {{ $user->role !== 'Anggota' ? 'true' : 'false' }};
    const statusBadge = {
        APPROVED: 'bg-success-subtle text-success',
        PENDING: 'bg-warning-subtle text-warning',
        REJECTED: 'bg-danger-subtle text-danger',
        PAID_OFF: 'bg-secondary-subtle text-secondary',
    };

    function approveLoan(id) {
        kopAjaxAction(`/pinjaman/${id}/approve`, {
            title: 'Setujui Pinjaman?',
            message: 'Pinjaman ini akan disetujui dan dicairkan.',
            onSuccess: () => $('#table-pinjaman').DataTable().ajax.reload(null, false),
        });
    }

    function rejectLoan(id) {
        kopAjaxAction(`/pinjaman/${id}/reject`, {
            title: 'Tolak Pinjaman?',
            message: 'Pengajuan pinjaman ini akan ditolak.',
            icon: 'warning',
            confirmColor: '#dc3545',
            onSuccess: () => $('#table-pinjaman').DataTable().ajax.reload(null, false),
        });
    }

    function deleteLoan(id) {
        kopAjaxDelete(`/pinjaman/${id}`, {
            message: 'Data pinjaman ini akan dihapus permanen.',
            onSuccess: () => $('#table-pinjaman').DataTable().ajax.reload(null, false),
        });
    }

    function openBayarModal(id, maxAmount) {
        const form = document.getElementById('formBayarAngsuran');
        form.action = `/pinjaman/${id}/pay`;
        document.getElementById('bayar_amount').max = maxAmount;
        document.getElementById('bayar_amount').value = '';
        new bootstrap.Modal(document.getElementById('modalBayarAngsuran')).show();
    }

    $(function () {
        initKopAjaxDataTable('#table-pinjaman', "{{ route('pinjaman.index') }}", [
            {
                data: null,
                render: (row) => `<div class="fw-bold">${row.user_name}</div><div class="text-muted" style="font-size:.7rem;">${formatRupiah(row.amount)} / ${row.tenor_months} bln / ${row.interest_percent}%</div>`,
            },
            { data: 'remaining_amount', className: 'text-end', render: (d) => formatRupiah(d) },
            { data: 'sisa_tagihan', className: 'text-end fw-bold', render: (d) => formatRupiah(d) },
            {
                data: 'status',
                render: (d) => `<span class="badge ${statusBadge[d] || 'bg-secondary-subtle text-secondary'}">${d}</span>`,
            },
            {
                data: null,
                orderable: false,
                className: 'text-end',
                render: (row) => {
                    if (!isStaff) return '';
                    let html = '';
                    if (row.status === 'PENDING') {
                        html += `<button class="btn btn-sm btn-outline-success" onclick="approveLoan(${row.id})"><i class="fa-solid fa-check"></i></button>`;
                        html += `<button class="btn btn-sm btn-outline-danger" onclick="rejectLoan(${row.id})"><i class="fa-solid fa-xmark"></i></button>`;
                    }
                    if (row.status === 'APPROVED') {
                        html += `<button class="btn btn-sm btn-outline-primary" onclick="openBayarModal(${row.id}, ${row.sisa_tagihan})"><i class="fa-solid fa-money-bill"></i></button>`;
                    }
                    html += `<button type="button" class="btn btn-sm btn-outline-secondary" onclick="deleteLoan(${row.id})"><i class="fa-solid fa-trash"></i></button>`;
                    return html;
                },
            },
        ], { order: [] });
    });
</script>
@endsection
