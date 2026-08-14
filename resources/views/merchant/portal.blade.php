@extends('layouts.app')
@section('title', 'Portal Merchant')

@section('content')
<div class="row g-3">
    <div class="col-lg-5">
        <div class="card-kop mb-3">
            <div class="d-flex justify-content-between align-items-start">
                <div>
                    <h6 class="fw-bold mb-1"><i class="fa-solid fa-store text-success"></i> {{ $merchant->name }}</h6>
                    <div class="text-muted small">Saldo Merchant: <strong id="merchant_balance_display" data-rupiah="{{ $merchant->balance }}"></strong></div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-warning fw-bold" data-bs-toggle="modal" data-bs-target="#modalCairkanSaldo">
                    <i class="fa-solid fa-money-bill-transfer"></i> Cairkan Saldo
                </button>
            </div>
        </div>

        <div class="card-kop">
            <h6 class="fw-bold mb-3"><i class="fa-solid fa-cash-register text-success"></i> Input Transaksi Anggota</h6>
            <form method="POST" id="formMerchantPortal" action="{{ route('merchant.portal.store') }}" data-ajax-table="#table-merchant-portal"
                data-confirm-title="Proses Transaksi?"
                data-confirm-text="Pastikan jenis transaksi, anggota, dan nominal sudah benar.">
                @csrf
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Jenis Transaksi</label>
                    <select name="tx_type" id="mtx_type" class="form-select form-select-sm" onchange="toggleTxFields()">
                        <option value="DEPOSIT">Setor Saldo Anggota</option>
                        <option value="WITHDRAW">Tarik Saldo Anggota</option>
                        <option value="BAYAR_PINJAMAN">Bayar Pinjaman</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Anggota</label>
                    <select name="user_id" id="mtx_user" class="form-select form-select-sm" required onchange="onMemberChange()">
                        <option value="">-- Pilih Anggota --</option>
                        @foreach($members as $m)
                            <option value="{{ $m->id }}">{{ $m->full_name }} ({{ $m->username }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-2" id="savingsTypeWrap">
                    <label class="form-label small fw-semibold">Jenis Simpanan</label>
                    <select name="savings_type_id" class="form-select form-select-sm">
                        @foreach($savingsTypes as $st)
                            <option value="{{ $st->id }}">{{ $st->name }} {{ $st->is_withdrawable ? '' : '(Terkunci)' }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-2" id="loanWrap" style="display:none;">
                    <label class="form-label small fw-semibold">Pinjaman</label>
                    <select name="loan_id" id="mtx_loan" class="form-select form-select-sm">
                        <option value="">-- Pilih Anggota terlebih dahulu --</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Nominal (Rp)</label>
                    <input type="number" name="amount" class="form-control form-control-sm" min="1" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Catatan</label>
                    <input type="text" name="notes" class="form-control form-control-sm">
                </div>
                <button type="submit" class="btn btn-success w-100 fw-bold btn-sm mt-2">Proses Transaksi</button>
            </form>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card-kop">
            <h6 class="fw-bold mb-3">Riwayat Transaksi</h6>
            <div class="table-responsive">
                <table class="table table-kop align-middle w-100" id="table-merchant-portal">
                    <thead>
                        <tr>
                            <th>Tanggal</th><th>Anggota</th><th>Tipe</th><th class="text-end">Nominal</th><th class="text-center">Struk</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="modalCairkanSaldo" tabindex="-1">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <form method="POST" id="formCairkanSaldo" action="{{ route('merchant.payout', $merchant->id) }}"
                data-confirm-title="Cairkan Saldo Merchant?"
                data-confirm-text="Pengajuan ini akan diproses oleh Admin sebelum saldo benar-benar dicairkan.">
                @csrf
                <div class="modal-header"><h6 class="modal-title">Cairkan Saldo Merchant</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="text-muted small mb-2">Saldo tersedia: <strong data-rupiah="{{ $merchant->balance }}"></strong></div>
                    <input type="number" name="amount" id="cairkan_amount" class="form-control form-control-sm mb-2" min="1" max="{{ $merchant->balance }}" required placeholder="Nominal pencairan">
                    <select name="destination" class="form-select form-select-sm">
                        <option value="CASH">Tunai</option>
                        <option value="TRANSFER">Transfer</option>
                    </select>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-sm btn-warning w-100 fw-bold">Ajukan Pencairan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function toggleTxFields() {
        const type = document.getElementById('mtx_type').value;
        document.getElementById('savingsTypeWrap').style.display = (type === 'DEPOSIT' || type === 'WITHDRAW') ? 'block' : 'none';
        document.getElementById('loanWrap').style.display = type === 'BAYAR_PINJAMAN' ? 'block' : 'none';

        if (type === 'BAYAR_PINJAMAN') {
            loadMemberLoans();
        }
    }

    function onMemberChange() {
        if (document.getElementById('mtx_type').value === 'BAYAR_PINJAMAN') {
            loadMemberLoans();
        }
    }

    function loadMemberLoans() {
        const userId = document.getElementById('mtx_user').value;
        const loanSelect = document.getElementById('mtx_loan');

        if (!userId) {
            loanSelect.innerHTML = '<option value="">-- Pilih Anggota terlebih dahulu --</option>';
            return;
        }

        loanSelect.innerHTML = '<option value="">Memuat...</option>';

        fetch(`{{ route('merchant.portal.member-loans') }}?user_id=${userId}`, { headers: kopHeaders() })
            .then((res) => res.json())
            .then((json) => {
                const loans = json.data || [];
                if (!loans.length) {
                    loanSelect.innerHTML = '<option value="">-- Tidak ada pinjaman aktif --</option>';
                    return;
                }
                loanSelect.innerHTML = '<option value="">-- Pilih Pinjaman --</option>' +
                    loans.map((l) => `<option value="${l.id}">${l.label}</option>`).join('');
            });
    }

    document.getElementById('formMerchantPortal').addEventListener('submit', function (e) {
        e.preventDefault();
        const form = this;
        kopSubmitForm(form, {
            onSuccess: (json) => {
                form.reset();
                toggleTxFields();
                $('#table-merchant-portal').DataTable().ajax.reload(null, false);
                if (json.receipt_url) window.open(json.receipt_url, '_blank');
                if (typeof json.balance !== 'undefined') {
                    document.getElementById('merchant_balance_display').textContent = formatRupiah(json.balance);
                }
            },
        });
    });

    document.getElementById('formCairkanSaldo').addEventListener('submit', function (e) {
        e.preventDefault();
        const form = this;
        kopSubmitForm(form, {
            onSuccess: () => {
                form.reset();
                bootstrap.Modal.getInstance(document.getElementById('modalCairkanSaldo'))?.hide();
            },
        });
    });

    $(function () {
        toggleTxFields();

        initKopAjaxDataTable('#table-merchant-portal', "{{ route('merchant.portal.transactions') }}", [
            { data: 'created_at' },
            { data: 'user_name' },
            {
                data: 'type',
                render: (d) => {
                    const label = { DEPOSIT: 'Setor Saldo', WITHDRAW: 'Tarik Saldo', BAYAR_PINJAMAN: 'Bayar Pinjaman' }[d] || d;
                    return `<span class="badge bg-secondary-subtle text-dark">${label}</span>`;
                },
            },
            { data: 'amount', className: 'text-end fw-bold', render: (d) => formatRupiah(d) },
            {
                data: null,
                orderable: false,
                className: 'text-center',
                render: (row) => `<a href="${row.receipt_url}" target="_blank" class="btn btn-sm btn-outline-secondary"><i class="fa-solid fa-receipt"></i></a>`,
            },
        ], { order: [] });
    });
</script>
@endsection
