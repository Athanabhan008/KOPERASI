@extends('layouts.app')
@section('title', 'Jurnal & Mutasi Harian')

@section('content')
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card-kop mb-3">
            <h6 class="fw-bold mb-3">Catat Transaksi Manual</h6>
            <form method="POST" id="formJurnal" class="ajax-form" data-ajax-table="#table-jurnal" action="{{ route('jurnal.store') }}"
                data-confirm-title="Simpan Transaksi?"
                data-confirm-text="Pastikan tipe, kategori, dan nominal transaksi sudah benar.">
                @csrf
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Tipe</label>
                    <select name="type" class="form-select form-select-sm">
                        <option value="IN">Pemasukan</option>
                        <option value="OUT">Pengeluaran</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Kategori</label>
                    <select name="category" id="jurnal_category" class="form-select form-select-sm">
                        @foreach($categories as $c)
                            <option value="{{ $c->name }}">{{ $c->name }}</option>
                        @endforeach
                        <option value="Operasional">Operasional</option>
                        <option value="Investasi">Investasi</option>
                        <option value="Bagi Hasil">Bagi Hasil</option>
                        <option value="Sewa">Sewa</option>
                        <option value="Lain-lain">Lain-lain</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Judul / Deskripsi</label>
                    <input type="text" name="title" class="form-control form-control-sm" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Nominal (Rp)</label>
                    <input type="number" name="amount" class="form-control form-control-sm" min="1" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Catatan</label>
                    <textarea name="notes" class="form-control form-control-sm" rows="2"></textarea>
                </div>
                <button type="submit" class="btn btn-success w-100 fw-bold btn-sm">Simpan Transaksi</button>
            </form>
        </div>

        <div class="card-kop">
            <h6 class="fw-bold mb-2">Tambah Kategori Baru</h6>
            <form method="POST" id="formKategori" class="d-flex gap-2" action="{{ route('jurnal.kategori.store') }}"
                data-confirm-title="Tambah Kategori?"
                data-confirm-text="Kategori baru akan ditambahkan ke daftar.">
                @csrf
                <input type="text" name="name" id="kategori_name" class="form-control form-control-sm" placeholder="Nama kategori" required>
                <button class="btn btn-outline-success btn-sm">Tambah</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card-kop">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0">Jurnal / Mutasi Harian</h6>
                <select id="filterJurnalType" class="form-select form-select-sm" style="max-width:200px;">
                    <option value="ALL">Semua Tipe</option>
                    <option value="IN">Pemasukan</option>
                    <option value="OUT">Pengeluaran</option>
                    <option value="DEPOSIT">Setor Simpanan</option>
                    <option value="WITHDRAW">Tarik Simpanan</option>
                    <option value="TRANSFER">Transfer</option>
                </select>
            </div>
            <div class="table-responsive">
                <table class="table table-kop align-middle w-100" id="table-jurnal">
                    <thead>
                        <tr><th>Tanggal</th><th>Judul</th><th>Tipe</th><th class="text-end">Nominal</th><th class="text-center">Aksi</th></tr>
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
    let jurnalTable;

    function deleteJurnal(id) {
        kopAjaxDelete(`/jurnal/${id}`, {
            message: 'Transaksi jurnal ini akan dihapus permanen.',
            onSuccess: () => jurnalTable.ajax.reload(null, false),
        });
    }

    document.getElementById('formKategori').addEventListener('submit', function (e) {
        e.preventDefault();
        kopSubmitForm(this, {
            onSuccess: (json) => {
                this.reset();
                if (json.category) {
                    const select = document.getElementById('jurnal_category');
                    const opt = document.createElement('option');
                    opt.value = json.category.name;
                    opt.textContent = json.category.name;
                    select.appendChild(opt);
                    select.value = json.category.name;
                }
            },
        });
    });

    $(function () {
        jurnalTable = initKopAjaxDataTable('#table-jurnal', "{{ route('jurnal.index') }}", [
            { data: 'created_at' },
            {
                data: null,
                render: (row) => `<div class="fw-bold">${row.title}</div><div class="text-muted" style="font-size:.7rem;">${row.category}</div>`,
            },
            { data: 'type', render: (d) => `<span class="badge bg-secondary-subtle text-dark">${d}</span>` },
            { data: 'amount', className: 'text-end fw-bold', render: (d) => formatRupiah(d) },
            {
                data: null,
                orderable: false,
                className: 'text-center',
                render: (row) => `<button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteJurnal(${row.id})"><i class="fa-solid fa-trash"></i></button>`,
            },
        ], { order: [] });

        document.getElementById('filterJurnalType').addEventListener('change', function () {
            jurnalTable.ajax.url("{{ route('jurnal.index') }}?type=" + this.value).load();
        });
    });
</script>
@endsection
