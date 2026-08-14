@extends('layouts.app')
@section('title', 'Pengaturan Simpanan')

@section('content')
<div class="card-kop">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h5 class="fw-bold mb-1">Pengaturan Jenis Simpanan</h5>
            <p class="text-muted small mb-0">Konfigurasi batas minimal, status penarikan, dan produk simpanan koperasi.</p>
        </div>
        <button class="btn btn-success btn-sm fw-bold" data-bs-toggle="modal" data-bs-target="#modalSimpanan" onclick="resetSimpananForm()">
            + Tambah Simpanan
        </button>
    </div>

    <div class="row g-3" id="simpananGrid">
        <p class="text-muted"><span class="spinner-border spinner-border-sm"></span> Memuat data...</p>
    </div>
</div>

<div class="modal fade" id="modalSimpanan" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" id="formSimpanan" action="{{ route('jenis-simpanan.store') }}"
                data-confirm-title="Simpan Jenis Simpanan?"
                data-confirm-text="Pastikan pengaturan simpanan yang Anda masukkan sudah benar.">
                @csrf
                <div id="methodFieldSimpanan"></div>
                <div class="modal-header">
                    <h6 class="modal-title fw-bold" id="modalSimpananTitle">Tambah Jenis Simpanan</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Kode Simpanan</label>
                        <input type="text" name="code" id="s_code" class="form-control form-control-sm" placeholder="Otomatis jika dikosongkan">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Nama Simpanan</label>
                        <input type="text" name="name" id="s_name" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Status Penarikan</label>
                        <select name="is_withdrawable" id="s_withdrawable" class="form-select form-select-sm">
                            <option value="1">Bisa Ditarik Kapan Saja</option>
                            <option value="0">Tidak Bisa Ditarik (Terkunci)</option>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Batas Minimal Simpanan (Rp)</label>
                        <input type="number" name="min_balance" id="s_min_balance" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Keterangan</label>
                        <textarea name="description" id="s_description" class="form-control form-control-sm" rows="2"></textarea>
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
    let simpananCache = [];

    function resetSimpananForm() {
        document.getElementById('formSimpanan').action = "{{ route('jenis-simpanan.store') }}";
        document.getElementById('methodFieldSimpanan').innerHTML = '';
        document.getElementById('modalSimpananTitle').textContent = 'Tambah Jenis Simpanan';
        document.getElementById('s_code').value = '';
        document.getElementById('s_name').value = '';
        document.getElementById('s_withdrawable').value = '1';
        document.getElementById('s_min_balance').value = 0;
        document.getElementById('s_description').value = '';
    }

    function fillSimpananForm(id) {
        const st = simpananCache.find((x) => x.id === id);
        if (!st) return;
        document.getElementById('formSimpanan').action = '/jenis-simpanan/' + st.id;
        document.getElementById('methodFieldSimpanan').innerHTML = '<input type="hidden" name="_method" value="PUT">';
        document.getElementById('modalSimpananTitle').textContent = 'Edit Jenis Simpanan';
        document.getElementById('s_code').value = st.code || '';
        document.getElementById('s_name').value = st.name || '';
        document.getElementById('s_withdrawable').value = st.is_withdrawable ? '1' : '0';
        document.getElementById('s_min_balance').value = st.min_balance || 0;
        document.getElementById('s_description').value = st.description || '';
        new bootstrap.Modal(document.getElementById('modalSimpanan')).show();
    }

    function deleteSimpanan(id) {
        kopAjaxDelete(`/jenis-simpanan/${id}`, {
            message: 'Jenis simpanan ini akan dihapus dari daftar produk simpanan.',
            onSuccess: () => loadSimpananGrid(),
        });
    }

    async function loadSimpananGrid() {
        const grid = document.getElementById('simpananGrid');
        try {
            const res = await fetch("{{ route('jenis-simpanan.index') }}", { headers: kopHeaders() });
            const json = await res.json();
            simpananCache = json.data;

            if (!simpananCache.length) {
                grid.innerHTML = '<p class="text-muted">Belum ada jenis simpanan.</p>';
                return;
            }

            grid.innerHTML = simpananCache.map((st) => `
                <div class="col-md-4">
                    <div class="border rounded-4 p-3 bg-light h-100 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h6 class="fw-bold mb-0">${st.name}</h6>
                            <span class="badge ${st.is_withdrawable ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'}">
                                ${st.is_withdrawable ? 'Bisa Ditarik' : 'Terkunci'}
                            </span>
                        </div>
                        <p class="text-muted small flex-grow-1">${st.description || ''}</p>
                        <div class="d-flex justify-content-between border-top pt-2 small mb-2">
                            <span class="text-muted">Min Balance:</span>
                            <strong>${formatRupiah(st.min_balance)}</strong>
                        </div>
                        <button class="btn btn-sm btn-outline-secondary fw-bold mb-1" onclick="fillSimpananForm(${st.id})">Edit Pengaturan</button>
                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="deleteSimpanan(${st.id})">Hapus</button>
                    </div>
                </div>
            `).join('');
        } catch (e) {
            grid.innerHTML = '<p class="text-danger">Gagal memuat data jenis simpanan.</p>';
        }
    }

    document.getElementById('formSimpanan').addEventListener('submit', function (e) {
        e.preventDefault();
        kopSubmitForm(this, { onSuccess: () => { this.reset(); loadSimpananGrid(); } });
    });

    $(function () { loadSimpananGrid(); });
</script>
@endsection
