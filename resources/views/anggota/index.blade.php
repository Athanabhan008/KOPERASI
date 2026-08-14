@extends('layouts.app')
@section('title', 'Data Anggota')

@section('content')
<div class="card-kop">
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3 mb-3">
        <div>
            <h5 class="fw-bold mb-1">Manajemen Data Anggota</h5>
            <p class="text-muted small mb-0">Kelola pendaftaran, pencarian, dan status keanggotaan koperasi.</p>
        </div>
        <button class="btn btn-success btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#modalAnggota" onclick="resetAnggotaForm()">
            <i class="fa-solid fa-user-plus"></i> Tambah Anggota Manual
        </button>
    </div>

    <div class="row g-2 mb-3">
        <div class="col-sm-8">
            <input type="text" id="filterSearch" class="form-control form-control-sm" placeholder="Cari Nama atau NIK...">
        </div>
        <div class="col-sm-4">
            <select id="filterStatus" class="form-select form-select-sm">
                <option value="ALL">Semua Status</option>
                <option value="Aktif">Aktif</option>
                <option value="Non-Aktif">Non-Aktif</option>
            </select>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table table-kop align-middle w-100" id="table-anggota">
            <thead>
                <tr>
                    <th>Anggota / NIK</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>No. Kontak</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah / Edit Anggota -->
<div class="modal fade" id="modalAnggota" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" id="formAnggota" class="ajax-form" data-ajax-table="#table-anggota" action="{{ route('anggota.store') }}"
                data-confirm-title="Simpan Data Anggota?"
                data-confirm-text="Pastikan data anggota yang Anda masukkan sudah benar.">
                @csrf
                <div id="methodFieldAnggota"></div>
                <div class="modal-header">
                    <h6 class="modal-title fw-bold" id="modalAnggotaTitle">Tambah Anggota Baru</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Nama Lengkap</label>
                        <input type="text" name="full_name" id="f_full_name" class="form-control form-control-sm" required>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-2">
                            <label class="form-label small fw-semibold">NIK (KTP)</label>
                            <input type="text" name="nik" id="f_nik" class="form-control form-control-sm">
                        </div>
                        <div class="col-6 mb-2">
                            <label class="form-label small fw-semibold">No HP</label>
                            <input type="text" name="phone" id="f_phone" class="form-control form-control-sm">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-6 mb-2">
                            <label class="form-label small fw-semibold">Username Login</label>
                            <input type="text" name="username" id="f_username" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-6 mb-2">
                            <label class="form-label small fw-semibold">Password <span id="f_password_hint" class="text-muted"></span></label>
                            <input type="password" name="password" id="f_password" class="form-control form-control-sm">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Role Akun</label>
                        <select name="role" id="f_role" class="form-select form-select-sm">
                            <option value="Anggota">Anggota Biasa</option>
                            <option value="Teller / Kasir">Teller / Kasir</option>
                            <option value="Merchant">Merchant / Mitra</option>
                            <option value="Super Admin">Super Admin</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Alamat Domisili</label>
                        <textarea name="address" id="f_address" class="form-control form-control-sm" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-success w-100 fw-bold btn-sm">Simpan Data</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script>
    const anggotaTable = '#table-anggota';

    function resetAnggotaForm() {
        document.getElementById('formAnggota').action = "{{ route('anggota.store') }}";
        document.getElementById('methodFieldAnggota').innerHTML = '';
        document.getElementById('modalAnggotaTitle').textContent = 'Tambah Anggota Baru';
        document.getElementById('f_full_name').value = '';
        document.getElementById('f_nik').value = '';
        document.getElementById('f_phone').value = '';
        document.getElementById('f_username').value = '';
        document.getElementById('f_password').value = '';
        document.getElementById('f_password').required = true;
        document.getElementById('f_password_hint').textContent = '';
        document.getElementById('f_role').value = 'Anggota';
        document.getElementById('f_address').value = '';
    }

    function fillAnggotaForm(user) {
        document.getElementById('formAnggota').action = '/anggota/' + user.id;
        document.getElementById('methodFieldAnggota').innerHTML = '<input type="hidden" name="_method" value="PUT">';
        document.getElementById('modalAnggotaTitle').textContent = 'Edit Data Anggota';
        document.getElementById('f_full_name').value = user.full_name || '';
        document.getElementById('f_nik').value = user.nik || '';
        document.getElementById('f_phone').value = user.phone || '';
        document.getElementById('f_username').value = user.username || '';
        document.getElementById('f_password').value = '';
        document.getElementById('f_password').required = false;
        document.getElementById('f_password_hint').textContent = '(kosongkan jika tidak diubah)';
        document.getElementById('f_role').value = user.role || 'Anggota';
        document.getElementById('f_address').value = user.address || '';
        new bootstrap.Modal(document.getElementById('modalAnggota')).show();
    }

    function toggleAnggotaStatus(id) {
        kopAjaxAction(`/anggota/${id}/toggle-status`, {
            title: 'Ubah Status Anggota?',
            message: 'Status keanggotaan akan diubah.',
            onSuccess: () => $(anggotaTable).DataTable().ajax.reload(null, false),
        });
    }

    function deleteAnggota(id) {
        kopAjaxDelete(`/anggota/${id}`, {
            message: 'Data anggota beserta riwayatnya akan dihapus permanen.',
            onSuccess: () => $(anggotaTable).DataTable().ajax.reload(null, false),
        });
    }

    $(function () {
        const table = initKopAjaxDataTable(anggotaTable, "{{ route('anggota.index') }}", [
            {
                data: null,
                render: (row) => `<div class="fw-bold">${row.full_name}</div><div class="text-muted" style="font-size:.7rem;">NIK: ${row.nik || '-'}</div>`,
            },
            { data: 'username', render: (d) => `<span class="receipt-font">${d}</span>` },
            { data: 'role', render: (d) => `<span class="badge badge-role">${d}</span>` },
            { data: 'phone', render: (d) => d || '-' },
            {
                data: null,
                render: (row) => `<button type="button" class="btn btn-sm ${row.status === 'Aktif' ? 'btn-success' : 'btn-secondary'}" style="font-size:.7rem;" onclick="toggleAnggotaStatus(${row.id})">${row.status}</button>`,
            },
            {
                data: null,
                orderable: false,
                className: 'text-end',
                render: (row) => `
                    <button class="btn btn-sm btn-outline-primary" onclick='fillAnggotaForm(${JSON.stringify(row)})'><i class="fa-solid fa-pen-to-square"></i></button>
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteAnggota(${row.id})"><i class="fa-solid fa-trash"></i></button>
                `,
            },
        ]);

        document.getElementById('filterSearch').addEventListener('keyup', function () {
            table.column(0).search(this.value).draw();
        });
        document.getElementById('filterStatus').addEventListener('change', function () {
            table.column(4).search(this.value === 'ALL' ? '' : this.value).draw();
        });
    });
</script>
@endsection
