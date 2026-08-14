@extends('layouts.app')
@section('title', 'Merchant / Mitra Usaha')

@section('content')
<div class="card-kop mb-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Merchant / Mitra Usaha</h5>
        <button class="btn btn-success btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#modalMerchant" onclick="resetMerchantForm()">
            + Tambah Merchant
        </button>
    </div>

    <div class="table-responsive">
        <table class="table table-kop align-middle w-100" id="table-merchant">
            <thead>
                <tr><th>Nama Merchant</th><th>Pemilik</th><th>Kategori</th><th class="text-end">Saldo</th><th class="text-end">Aksi</th></tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<div class="card-kop">
    <h6 class="fw-bold mb-3">Riwayat Pengajuan Pencairan</h6>
    <div class="table-responsive">
        <table class="table table-kop align-middle w-100" id="table-payout-request">
            <thead><tr><th>Merchant</th><th class="text-end">Nominal</th><th>Tujuan</th><th>Status</th></tr></thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="modalMerchant" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" id="formMerchant" class="ajax-form" data-ajax-table="#table-merchant" action="{{ route('merchant.store') }}"
                data-confirm-title="Simpan Data Merchant?"
                data-confirm-text="Pastikan data merchant yang Anda masukkan sudah benar.">
                @csrf
                <div id="methodFieldMerchant"></div>
                <div class="modal-header"><h6 class="modal-title fw-bold" id="modalMerchantTitle">Tambah Merchant</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Nama Merchant</label>
                        <input type="text" name="name" id="mc_name" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Pemilik (Anggota)</label>
                        <select name="owner_user_id" id="mc_owner" class="form-select form-select-sm">
                            <option value="">-- Tidak ada --</option>
                            @foreach($users as $u)
                                <option value="{{ $u->id }}">{{ $u->full_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Kategori Usaha</label>
                        <input type="text" name="category" id="mc_category" class="form-control form-control-sm">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Alamat</label>
                        <textarea name="address" id="mc_address" class="form-control form-control-sm" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success w-100 fw-bold btn-sm">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="modalPayout" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <form method="POST" id="formPayout"
                data-confirm-title="Ajukan Pencairan Saldo?"
                data-confirm-text="Pastikan nominal pencairan sudah benar.">
                @csrf
                <div class="modal-header"><h6 class="modal-title">Ajukan Pencairan Saldo</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="number" name="amount" id="payout_amount" class="form-control form-control-sm mb-2" min="1" required placeholder="Nominal pencairan">
                    <select name="destination" class="form-select form-select-sm">
                        <option value="CASH">Tunai</option>
                        <option value="TRANSFER">Transfer</option>
                    </select>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-sm btn-success w-100">Ajukan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function resetMerchantForm() {
        document.getElementById('formMerchant').action = "{{ route('merchant.store') }}";
        document.getElementById('methodFieldMerchant').innerHTML = '';
        document.getElementById('modalMerchantTitle').textContent = 'Tambah Merchant';
        document.getElementById('mc_name').value = '';
        document.getElementById('mc_owner').value = '';
        document.getElementById('mc_category').value = '';
        document.getElementById('mc_address').value = '';
    }
    function fillMerchantForm(m) {
        document.getElementById('formMerchant').action = '/merchant/' + m.id;
        document.getElementById('methodFieldMerchant').innerHTML = '<input type="hidden" name="_method" value="PUT">';
        document.getElementById('modalMerchantTitle').textContent = 'Edit Merchant';
        document.getElementById('mc_name').value = m.name || '';
        document.getElementById('mc_owner').value = m.owner_user_id || '';
        document.getElementById('mc_category').value = m.category || '';
        document.getElementById('mc_address').value = m.address || '';
        new bootstrap.Modal(document.getElementById('modalMerchant')).show();
    }

    function deleteMerchant(id) {
        kopAjaxDelete(`/merchant/${id}`, {
            message: 'Data merchant beserta riwayatnya akan dihapus.',
            onSuccess: () => $('#table-merchant').DataTable().ajax.reload(null, false),
        });
    }

    function openPayoutModal(id, maxBalance) {
        const form = document.getElementById('formPayout');
        form.action = `/merchant/${id}/payout`;
        document.getElementById('payout_amount').max = maxBalance;
        document.getElementById('payout_amount').value = '';
        new bootstrap.Modal(document.getElementById('modalPayout')).show();
    }

    document.getElementById('formPayout').addEventListener('submit', function (e) {
        e.preventDefault();
        kopSubmitForm(this, {
            onSuccess: () => {
                this.reset();
                $('#table-payout-request').DataTable().ajax.reload(null, false);
            },
        });
    });

    $(function () {
        initKopAjaxDataTable('#table-merchant', "{{ route('merchant.index') }}", [
            { data: 'name', className: 'fw-bold' },
            { data: 'owner_name' },
            { data: 'category', render: (d) => d || '-' },
            { data: 'balance', className: 'text-end fw-bold', render: (d) => formatRupiah(d) },
            {
                data: null,
                orderable: false,
                className: 'text-end',
                render: (row) => `
                    <button class="btn btn-sm btn-outline-warning" onclick="openPayoutModal(${row.id}, ${row.balance})"><i class="fa-solid fa-money-bill-transfer"></i></button>
                    <button class="btn btn-sm btn-outline-primary" onclick='fillMerchantForm(${JSON.stringify(row)})'><i class="fa-solid fa-pen-to-square"></i></button>
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteMerchant(${row.id})"><i class="fa-solid fa-trash"></i></button>
                `,
            },
        ]);

        initKopAjaxDataTable('#table-payout-request', "{{ route('merchant.payout-requests') }}", [
            { data: 'merchant_name' },
            { data: 'amount', className: 'text-end', render: (d) => formatRupiah(d) },
            { data: 'destination' },
            { data: 'status', render: (d) => `<span class="badge bg-secondary-subtle text-dark">${d}</span>` },
        ], { order: [] });
    });
</script>
@endsection
