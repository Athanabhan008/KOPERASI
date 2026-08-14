@extends('layouts.app')
@section('title', 'Investor & Kreditur')

@section('content')
<div class="row g-3 mb-3">
    <div class="col-lg-6">
        <div class="card-kop h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Data Investor</h6>
                <button class="btn btn-success btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#modalInvestor" onclick="resetInvestorForm()">
                    + Tambah Investor
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-kop align-middle w-100" id="table-investor">
                    <thead><tr><th>Nama</th><th>Kontak</th><th class="text-end">Aksi</th></tr></thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card-kop h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Dana Pinjaman Investor</h6>
                <button class="btn btn-outline-success btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#modalInvestorLoan">
                    + Catat Dana Masuk
                </button>
            </div>
            <div class="table-responsive">
                <table class="table table-kop align-middle w-100" id="table-investor-loan">
                    <thead><tr><th>Investor</th><th class="text-end">Nominal</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalInvestor" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" id="formInvestor" class="ajax-form" data-ajax-table="#table-investor" action="{{ route('investor.store') }}"
                data-confirm-title="Simpan Data Investor?"
                data-confirm-text="Pastikan data investor yang Anda masukkan sudah benar.">
                @csrf
                <div id="methodFieldInvestor"></div>
                <div class="modal-header"><h6 class="modal-title fw-bold" id="modalInvestorTitle">Tambah Investor</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2"><label class="form-label small fw-semibold">Nama</label>
                        <input type="text" name="name" id="inv_name" class="form-control form-control-sm" required></div>
                    <div class="mb-2"><label class="form-label small fw-semibold">No. HP</label>
                        <input type="text" name="phone" id="inv_phone" class="form-control form-control-sm"></div>
                    <div class="mb-2"><label class="form-label small fw-semibold">Email</label>
                        <input type="email" name="email" id="inv_email" class="form-control form-control-sm"></div>
                    <div class="mb-2"><label class="form-label small fw-semibold">Perusahaan</label>
                        <input type="text" name="company" id="inv_company" class="form-control form-control-sm"></div>
                </div>
                <div class="modal-footer"><button type="submit" class="btn btn-success w-100 fw-bold btn-sm">Simpan</button></div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalInvestorLoan" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" id="formInvestorLoan" class="ajax-form" data-ajax-table="#table-investor-loan" action="{{ route('investor-loan.store') }}"
                data-confirm-title="Catat Dana Masuk?"
                data-confirm-text="Dana investor akan dicatat sebagai pinjaman baru.">
                @csrf
                <div class="modal-header"><h6 class="modal-title fw-bold">Catat Dana Masuk Investor</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Investor</label>
                        <select name="investor_id" class="form-select form-select-sm" required>
                            <option value="">-- Pilih Investor --</option>
                            @foreach($investors as $inv)
                                <option value="{{ $inv->id }}">{{ $inv->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2"><label class="form-label small fw-semibold">Nominal (Rp)</label>
                        <input type="number" name="amount" class="form-control form-control-sm" min="1" required></div>
                    <div class="mb-2"><label class="form-label small fw-semibold">Bunga (%)</label>
                        <input type="number" name="interest_percent" value="5" step="0.1" class="form-control form-control-sm" required></div>
                    <div class="mb-2"><label class="form-label small fw-semibold">Catatan</label>
                        <textarea name="notes" class="form-control form-control-sm" rows="2"></textarea></div>
                </div>
                <div class="modal-footer"><button type="submit" class="btn btn-success w-100 fw-bold btn-sm">Simpan</button></div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function resetInvestorForm() {
        document.getElementById('formInvestor').action = "{{ route('investor.store') }}";
        document.getElementById('methodFieldInvestor').innerHTML = '';
        document.getElementById('modalInvestorTitle').textContent = 'Tambah Investor';
        document.getElementById('inv_name').value = '';
        document.getElementById('inv_phone').value = '';
        document.getElementById('inv_email').value = '';
        document.getElementById('inv_company').value = '';
    }
    function fillInvestorForm(inv) {
        document.getElementById('formInvestor').action = '/investor/' + inv.id;
        document.getElementById('methodFieldInvestor').innerHTML = '<input type="hidden" name="_method" value="PUT">';
        document.getElementById('modalInvestorTitle').textContent = 'Edit Investor';
        document.getElementById('inv_name').value = inv.name || '';
        document.getElementById('inv_phone').value = inv.phone || '';
        document.getElementById('inv_email').value = inv.email || '';
        document.getElementById('inv_company').value = inv.company || '';
        new bootstrap.Modal(document.getElementById('modalInvestor')).show();
    }

    function deleteInvestor(id) {
        kopAjaxDelete(`/investor/${id}`, {
            message: 'Data investor ini akan dihapus permanen.',
            onSuccess: () => $('#table-investor').DataTable().ajax.reload(null, false),
        });
    }

    function approveInvestorLoan(id) {
        kopAjaxAction(`/investor-loan/${id}/approve`, {
            title: 'Setujui Dana Masuk?',
            message: 'Dana investor akan disetujui masuk ke kas koperasi.',
            onSuccess: () => $('#table-investor-loan').DataTable().ajax.reload(null, false),
        });
    }

    function deleteInvestorLoan(id) {
        kopAjaxDelete(`/investor-loan/${id}`, {
            message: 'Data pinjaman investor ini akan dihapus.',
            onSuccess: () => $('#table-investor-loan').DataTable().ajax.reload(null, false),
        });
    }

    $(function () {
        initKopAjaxDataTable('#table-investor', "{{ route('investor.index') }}", [
            {
                data: null,
                render: (row) => `<div class="fw-bold">${row.name}</div><div class="text-muted" style="font-size:.7rem;">${row.company || '-'}</div>`,
            },
            { data: null, render: (row) => `${row.phone || '-'}<br>${row.email || '-'}` },
            {
                data: null,
                orderable: false,
                className: 'text-end',
                render: (row) => `
                    <button class="btn btn-sm btn-outline-primary" onclick='fillInvestorForm(${JSON.stringify(row)})'><i class="fa-solid fa-pen-to-square"></i></button>
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteInvestor(${row.id})"><i class="fa-solid fa-trash"></i></button>
                `,
            },
        ]);

        initKopAjaxDataTable('#table-investor-loan', "{{ route('investor-loan.index') }}", [
            { data: 'investor_name' },
            { data: 'amount', className: 'text-end fw-bold', render: (d) => formatRupiah(d) },
            { data: 'status', render: (d) => `<span class="badge ${d === 'APPROVED' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning'}">${d}</span>` },
            {
                data: null,
                orderable: false,
                className: 'text-end',
                render: (row) => `
                    ${row.status === 'PENDING' ? `<button class="btn btn-sm btn-outline-success" onclick="approveInvestorLoan(${row.id})"><i class="fa-solid fa-check"></i></button>` : ''}
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteInvestorLoan(${row.id})"><i class="fa-solid fa-trash"></i></button>
                `,
            },
        ]);
    });
</script>
@endsection
