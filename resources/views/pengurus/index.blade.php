@extends('layouts.app')
@section('title', 'Pengurus Koperasi')

@section('content')
<div class="card-kop">
    <h6 class="fw-bold mb-1">Manajemen Pengurus Koperasi</h6>
    <p class="text-muted small mb-3">Sesuai AD/ART: Pengurus <strong>HARUS</strong> dipilih dari Anggota Aktif Koperasi.</p>

    <form method="POST" id="formPengurus" class="row g-2 align-items-end bg-light border rounded-3 p-3 mb-4 ajax-form" action="{{ route('pengurus.store') }}" data-ajax-table="#table-pengurus"
        data-confirm-title="Tetapkan Pengurus?"
        data-confirm-text="Anggota terpilih akan ditetapkan sebagai pengurus koperasi.">
        @csrf
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Pilih Anggota Aktif</label>
            <select name="user_id" id="f_pengurus_user" class="form-select form-select-sm" required>
                <option value="">-- Pilih Anggota --</option>
                @foreach($activeMembers as $m)
                    <option value="{{ $m->id }}">{{ $m->full_name }} (NIK: {{ $m->nik ?? '-' }})</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Jabatan Pengurus</label>
            <select name="board_position" class="form-select form-select-sm">
                <option>Ketua Koperasi</option>
                <option>Sekretaris</option>
                <option>Bendahara</option>
                <option>Pengawas</option>
                <option>Kepala Operasional</option>
            </select>
        </div>
        <div class="col-md-2">
            <button class="btn btn-success btn-sm w-100 fw-bold">Tetapkan</button>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-kop align-middle w-100" id="table-pengurus">
            <thead><tr><th>Nama Pengurus</th><th>Jabatan</th><th>Kontak</th><th class="text-end">Aksi</th></tr></thead>
            <tbody></tbody>
        </table>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function deletePengurus(id) {
        kopAjaxDelete(`/pengurus/${id}`, {
            title: 'Cabut Status Pengurus?',
            message: 'Anggota ini akan dikembalikan menjadi anggota biasa.',
            onSuccess: () => $('#table-pengurus').DataTable().ajax.reload(null, false),
        });
    }

    $(function () {
        initKopAjaxDataTable('#table-pengurus', "{{ route('pengurus.index') }}", [
            { data: 'full_name', className: 'fw-bold' },
            { data: 'board_position', render: (d) => `<span class="badge bg-success-subtle text-success">${d || '-'}</span>` },
            { data: 'phone', render: (d) => d || '-' },
            {
                data: null,
                orderable: false,
                className: 'text-end',
                render: (row) => `<button type="button" class="btn btn-sm btn-outline-danger" onclick="deletePengurus(${row.id})">Hapus Pengurus</button>`,
            },
        ]);

        document.getElementById('formPengurus').addEventListener('submit', function () {
            // Hilangkan anggota yang baru ditetapkan dari dropdown agar tidak dipilih dua kali
            const select = document.getElementById('f_pengurus_user');
            const chosen = select.value;
            setTimeout(() => {
                const opt = select.querySelector(`option[value="${chosen}"]`);
                if (opt) opt.remove();
                select.value = '';
            }, 300);
        });
    });
</script>
@endsection
