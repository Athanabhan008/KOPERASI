@extends('layouts.app')
@section('title', 'Teller & Kasir Struk')

@section('content')
<div class="row g-3">
    <div class="col-lg-5">
        <div class="card-kop">
            <h6 class="fw-bold mb-3"><i class="fa-solid fa-cash-register text-success"></i> Input Transaksi Kasir</h6>
            <form method="POST" id="formTeller" action="{{ route('teller.store') }}" data-ajax-table="#table-teller"
                data-confirm-title="Proses Transaksi?"
                data-confirm-text="Pastikan jenis transaksi, anggota, dan nominal sudah benar.">
                @csrf
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Jenis Transaksi</label>
                    <select name="tx_type" id="tx_type" class="form-select form-select-sm" onchange="toggleTargetUser()">
                        <option value="DEPOSIT">Setor Simpanan</option>
                        <option value="WITHDRAW">Tarik Simpanan</option>
                        <option value="TRANSFER">Transfer Antar Anggota</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Anggota</label>
                    <select name="user_id" class="form-select form-select-sm" required>
                        <option value="">-- Pilih Anggota --</option>
                        @foreach($members as $m)
                            <option value="{{ $m->id }}">{{ $m->full_name }} ({{ $m->username }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-2" id="targetUserWrap" style="display:none;">
                    <label class="form-label small fw-semibold">Penerima Transfer</label>
                    <select name="target_user_id" class="form-select form-select-sm">
                        <option value="">-- Pilih Penerima --</option>
                        @foreach($members as $m)
                            <option value="{{ $m->id }}">{{ $m->full_name }} ({{ $m->username }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Jenis Simpanan</label>
                    <select name="savings_type_id" class="form-select form-select-sm" required>
                        @foreach($savingsTypes as $st)
                            <option value="{{ $st->id }}">{{ $st->name }} {{ $st->is_withdrawable ? '' : '(Terkunci)' }}</option>
                        @endforeach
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
            <h6 class="fw-bold mb-3">Riwayat Transaksi Terakhir</h6>
            <div class="table-responsive">
                <table class="table table-kop align-middle w-100" id="table-teller">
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
@endsection

@section('scripts')
<script>
    function toggleTargetUser() {
        const type = document.getElementById('tx_type').value;
        document.getElementById('targetUserWrap').style.display = type === 'TRANSFER' ? 'block' : 'none';
    }

    document.getElementById('formTeller').addEventListener('submit', function (e) {
        e.preventDefault();
        const form = this;
        kopSubmitForm(form, {
            onSuccess: (json) => {
                form.reset();
                toggleTargetUser();
                $('#table-teller').DataTable().ajax.reload(null, false);
                if (json.receipt_url) window.open(json.receipt_url, '_blank');
            },
        });
    });

    $(function () {
        initKopAjaxDataTable('#table-teller', "{{ route('teller.index') }}", [
            { data: 'created_at' },
            { data: 'user_name' },
            { data: 'type', render: (d) => `<span class="badge bg-secondary-subtle text-dark">${d}</span>` },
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
