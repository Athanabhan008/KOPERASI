@extends('layouts.app')
@section('title', 'Unit Usaha Koperasi')

@section('content')
<div class="card-kop">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Unit Usaha Koperasi</h5>
        <button class="btn btn-success btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#modalUnit" onclick="resetUnitForm()">
            + Tambah Unit Usaha
        </button>
    </div>

    <div class="table-responsive">
        <table class="table table-kop align-middle w-100" id="table-unit-usaha">
            <thead><tr><th>Nama Unit</th><th>Penanggung Jawab</th><th>Kategori</th><th class="text-end">Aksi</th></tr></thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="modalUnit" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" id="formUnit" class="ajax-form" data-ajax-table="#table-unit-usaha" action="{{ route('unit-usaha.store') }}"
                data-confirm-title="Simpan Unit Usaha?"
                data-confirm-text="Pastikan data unit usaha yang Anda masukkan sudah benar.">
                @csrf
                <div id="methodFieldUnit"></div>
                <div class="modal-header"><h6 class="modal-title fw-bold" id="modalUnitTitle">Tambah Unit Usaha</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Nama Unit Usaha</label>
                        <input type="text" name="name" id="u_name" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Penanggung Jawab</label>
                        <input type="text" name="manager" id="u_manager" class="form-control form-control-sm">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Kategori</label>
                        <input type="text" name="category" id="u_category" class="form-control form-control-sm">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Catatan</label>
                        <textarea name="notes" id="u_notes" class="form-control form-control-sm" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success w-100 fw-bold btn-sm">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function resetUnitForm() {
        document.getElementById('formUnit').action = "{{ route('unit-usaha.store') }}";
        document.getElementById('methodFieldUnit').innerHTML = '';
        document.getElementById('modalUnitTitle').textContent = 'Tambah Unit Usaha';
        document.getElementById('u_name').value = '';
        document.getElementById('u_manager').value = '';
        document.getElementById('u_category').value = '';
        document.getElementById('u_notes').value = '';
    }
    function fillUnitForm(bu) {
        document.getElementById('formUnit').action = '/unit-usaha/' + bu.id;
        document.getElementById('methodFieldUnit').innerHTML = '<input type="hidden" name="_method" value="PUT">';
        document.getElementById('modalUnitTitle').textContent = 'Edit Unit Usaha';
        document.getElementById('u_name').value = bu.name || '';
        document.getElementById('u_manager').value = bu.manager || '';
        document.getElementById('u_category').value = bu.category || '';
        document.getElementById('u_notes').value = bu.notes || '';
        new bootstrap.Modal(document.getElementById('modalUnit')).show();
    }

    function deleteUnit(id) {
        kopAjaxDelete(`/unit-usaha/${id}`, {
            message: 'Unit usaha ini akan dihapus dari daftar.',
            onSuccess: () => $('#table-unit-usaha').DataTable().ajax.reload(null, false),
        });
    }

    $(function () {
        initKopAjaxDataTable('#table-unit-usaha', "{{ route('unit-usaha.index') }}", [
            { data: 'name', className: 'fw-bold' },
            { data: 'manager', render: (d) => d || '-' },
            { data: 'category', render: (d) => d || '-' },
            {
                data: null,
                orderable: false,
                className: 'text-end',
                render: (row) => `
                    <button class="btn btn-sm btn-outline-primary" onclick='fillUnitForm(${JSON.stringify(row)})'><i class="fa-solid fa-pen-to-square"></i></button>
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteUnit(${row.id})"><i class="fa-solid fa-trash"></i></button>
                `,
            },
        ]);
    });
</script>
@endsection
