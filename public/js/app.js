/**
 * Sistem Informasi Koperasi - Vanilla JS Helpers
 * Semua perhitungan & interaksi UI menggunakan JavaScript murni (tanpa Vue/React).
 */

// ===== Format Rupiah =====
function formatRupiah(number) {
    number = Number(number) || 0;
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0,
    }).format(number);
}

// ===== Format Tanggal =====
function formatDate(dateStr) {
    if (!dateStr) return '-';
    const d = new Date(dateStr);
    return d.toLocaleDateString('id-ID', {
        day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit',
    });
}

// ===== Live-format input nominal (Rp) sambil ketik =====
function bindCurrencyInput(input) {
    input.addEventListener('input', () => {
        const raw = input.value.replace(/[^0-9]/g, '');
        input.dataset.raw = raw;
        input.nextElementSibling && input.nextElementSibling.classList.contains('currency-preview')
            ? (input.nextElementSibling.textContent = formatRupiah(raw))
            : null;
    });
}

// ===== Kalkulator simulasi angsuran pinjaman (flat) =====
function hitungAngsuran(amount, tenorMonths, interestPercent) {
    amount = Number(amount) || 0;
    tenorMonths = Number(tenorMonths) || 1;
    interestPercent = Number(interestPercent) || 0;

    const totalInterest = interestPercent;
    const totalBayar = amount + totalInterest;
    const perBulan = totalBayar / tenorMonths;

    return {
        totalInterest,
        totalBayar,
        perBulan,
    };
}

function updateLoanSimulation() {
    const amountEl = document.getElementById('loan_amount');
    const tenorEl = document.getElementById('loan_tenor');
    const interestEl = document.getElementById('loan_interest');
    const resultEl = document.getElementById('loan_simulation_result');

    if (!amountEl || !tenorEl || !interestEl || !resultEl) return;

    const calc = hitungAngsuran(amountEl.value, tenorEl.value, interestEl.value);
    resultEl.innerHTML = `
        <div class="d-flex justify-content-between small mb-1"><span>Total Bunga</span><strong>${formatRupiah(calc.totalInterest)}</strong></div>
        <div class="d-flex justify-content-between small mb-1"><span>Total Pengembalian</span><strong>${formatRupiah(calc.totalBayar)}</strong></div>
        <div class="d-flex justify-content-between small"><span>Estimasi Angsuran / Bulan</span><strong>${formatRupiah(calc.perBulan)}</strong></div>
    `;
}

// ===== SweetAlert2 toast helper (notifikasi kecil pojok kanan atas) =====
const KopToast = (typeof Swal !== 'undefined') ? Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 3500,
    timerProgressBar: true,
    didOpen: (el) => {
        el.addEventListener('mouseenter', Swal.stopTimer);
        el.addEventListener('mouseleave', Swal.resumeTimer);
    },
}) : null;

document.addEventListener('DOMContentLoaded', () => {
    // Tampilkan notifikasi sukses / error dari session flash Laravel via SweetAlert2
    if (typeof Swal !== 'undefined') {
        const flashSuccess = document.body.dataset.flashSuccess;
        const flashError = document.body.dataset.flashError;

        if (flashSuccess) {
            KopToast.fire({ icon: 'success', title: flashSuccess });
        }

        if (flashError) {
            const messages = flashError.split('|').filter(Boolean);
            Swal.fire({
                icon: 'error',
                title: 'Terjadi Kesalahan',
                html: '<ul style="text-align:left;margin:0;padding-left:1.1rem;">' +
                    messages.map((m) => `<li>${m}</li>`).join('') +
                    '</ul>',
                confirmButtonColor: '#dc3545',
                confirmButtonText: 'Mengerti',
            });
        }
    }

    // Konfirmasi Keluar / Logout via SweetAlert2
    document.querySelectorAll('form.form-logout').forEach((form) => {
        form.addEventListener('submit', function (e) {
            if (typeof Swal === 'undefined' || form.dataset.confirmed === 'true') return true;
            e.preventDefault();
            Swal.fire({
                title: 'Keluar dari Sistem?',
                text: 'Anda akan diarahkan kembali ke halaman login.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#dc3545',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Keluar',
                cancelButtonText: 'Batal',
            }).then((result) => {
                if (result.isConfirmed) {
                    form.dataset.confirmed = 'true';
                    form.submit();
                }
            });
        });
    });

    // Konfirmasi Simpan untuk form Tambah / Ubah data (class="form-confirm")
    document.querySelectorAll('form.form-confirm').forEach((form) => {
        form.addEventListener('submit', function (e) {
            if (typeof Swal === 'undefined' || form.dataset.confirmed === 'true') return true;
            e.preventDefault();
            const title = form.dataset.confirmTitle || 'Simpan Data?';
            const text = form.dataset.confirmText || 'Pastikan data yang Anda masukkan sudah benar.';
            Swal.fire({
                title,
                text,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#198754',
                cancelButtonColor: '#6c757d',
                confirmButtonText: 'Ya, Simpan',
                cancelButtonText: 'Batal',
            }).then((result) => {
                if (result.isConfirmed) {
                    form.dataset.confirmed = 'true';
                    form.submit();
                }
            });
        });
    });

    // Format semua elemen dengan data-rupiah
    document.querySelectorAll('[data-rupiah]').forEach((el) => {
        el.textContent = formatRupiah(el.dataset.rupiah);
    });

    // Live search sederhana pada tabel (data-search-input + data-search-target)
    document.querySelectorAll('[data-search-input]').forEach((input) => {
        const targetSelector = input.getAttribute('data-search-input');
        input.addEventListener('keyup', () => {
            const keyword = input.value.toLowerCase();
            document.querySelectorAll(targetSelector).forEach((row) => {
                row.style.display = row.textContent.toLowerCase().includes(keyword) ? '' : 'none';
            });
        });
    });

    // Simulasi pinjaman realtime
    ['loan_amount', 'loan_tenor', 'loan_interest'].forEach((id) => {
        const el = document.getElementById(id);
        if (el) el.addEventListener('input', updateLoanSimulation);
    });
    updateLoanSimulation();

    // Print struk
    document.querySelectorAll('[data-print-receipt]').forEach((btn) => {
        btn.addEventListener('click', () => window.print());
    });
});

// ===== Konfirmasi hapus data (SweetAlert2) =====
function confirmDelete(formId, message) {
    if (typeof Swal === 'undefined') {
        if (confirm(message || 'Yakin ingin menghapus data ini? Tindakan tidak dapat dibatalkan.')) {
            document.getElementById(formId).submit();
        }
        return false;
    }

    Swal.fire({
        title: 'Hapus Data?',
        text: message || 'Yakin ingin menghapus data ini? Tindakan tidak dapat dibatalkan.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc3545',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal',
    }).then((result) => {
        if (result.isConfirmed) {
            document.getElementById(formId).submit();
        }
    });
    return false;
}

// ===== Helper: inisialisasi DataTable dengan konfigurasi default Bahasa Indonesia =====
function initKopDataTable(selector, options) {
    if (typeof $ === 'undefined' || !$.fn.DataTable) return null;
    const el = $(selector);
    if (!el.length) return null;

    return el.DataTable(Object.assign({
        language: {
            url: 'https://cdn.datatables.net/plug-ins/1.13.8/i18n/id.json',
        },
        responsive: false,
        pageLength: 10,
        lengthMenu: [5, 10, 25, 50, 100],
    }, options || {}));
}

/* =====================================================================
 * KOP AJAX ENGINE
 * Semua modul (Anggota, Pengurus, Simpanan, Teller, Pinjaman, Merchant,
 * Unit Usaha, Investor, Jurnal, Approval, Laporan) memakai helper di
 * bawah ini agar tambah / ubah / hapus data & pengisian DataTable
 * berjalan sepenuhnya lewat AJAX, tanpa reload halaman.
 * ===================================================================== */

function kopCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
}

function kopHeaders(extra) {
    return Object.assign({
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json',
        'X-CSRF-TOKEN': kopCsrfToken(),
    }, extra || {});
}

function kopToastSuccess(message) {
    if (KopToast) {
        KopToast.fire({ icon: 'success', title: message || 'Berhasil diproses.' });
    }
}

function kopShowErrors(err) {
    let messages = [];
    if (err && err.errors && typeof err.errors === 'object') {
        messages = Object.values(err.errors).flat();
    } else if (err && err.message) {
        messages = [err.message];
    } else {
        messages = ['Terjadi kesalahan. Silakan coba lagi.'];
    }

    if (typeof Swal !== 'undefined') {
        Swal.fire({
            icon: 'error',
            title: 'Terjadi Kesalahan',
            html: '<ul style="text-align:left;margin:0;padding-left:1.1rem;">' +
                messages.map((m) => `<li>${m}</li>`).join('') +
                '</ul>',
            confirmButtonColor: '#dc3545',
            confirmButtonText: 'Mengerti',
        });
    } else {
        alert(messages.join('\n'));
    }
}

/**
 * Kirim form (tambah/ubah data) melalui AJAX.
 * Form cukup diberi class="ajax-form" + atribut data-confirm-title / data-confirm-text (opsional).
 * Method PUT/DELETE dikirim lewat field hidden _method (Laravel method spoofing).
 */
async function kopSubmitForm(form, opts) {
    opts = opts || {};
    const confirmTitle = opts.confirmTitle || form.dataset.confirmTitle || 'Simpan Data?';
    const confirmText = opts.confirmText || form.dataset.confirmText || 'Pastikan data yang Anda masukkan sudah benar.';
    const skipConfirm = opts.skipConfirm === true;

    const doSubmit = async () => {
        const url = opts.url || form.action;
        const formData = new FormData(form);
        const submitBtn = form.querySelector('button[type="submit"]');
        const originalHtml = submitBtn ? submitBtn.innerHTML : null;

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Menyimpan...';
        }

        try {
            const res = await fetch(url, {
                method: 'POST', // method PUT/DELETE asli dikirim via field _method di FormData
                headers: kopHeaders(),
                body: formData,
            });
            const json = await res.json().catch(() => ({}));

            if (!res.ok) {
                kopShowErrors(json);
                return null;
            }

            kopToastSuccess(json.message || 'Data berhasil disimpan.');

            const modalEl = form.closest('.modal');
            if (modalEl && window.bootstrap) {
                const modalInstance = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                modalInstance.hide();
            }

            if (typeof opts.onSuccess === 'function') opts.onSuccess(json);
            return json;
        } catch (e) {
            kopShowErrors({ message: 'Tidak dapat terhubung ke server. Periksa koneksi Anda.' });
            return null;
        } finally {
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalHtml;
            }
        }
    };

    if (skipConfirm || typeof Swal === 'undefined') {
        return doSubmit();
    }

    const result = await Swal.fire({
        title: confirmTitle,
        text: confirmText,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#198754',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Ya, Simpan',
        cancelButtonText: 'Batal',
    });

    return result.isConfirmed ? doSubmit() : null;
}

/** Hapus data via AJAX (DELETE) dengan konfirmasi SweetAlert2. */
async function kopAjaxDelete(url, opts) {
    opts = opts || {};

    if (typeof Swal === 'undefined') {
        if (!confirm(opts.message || 'Yakin ingin menghapus data ini? Tindakan tidak dapat dibatalkan.')) return null;
    } else {
        const result = await Swal.fire({
            title: opts.title || 'Hapus Data?',
            text: opts.message || 'Yakin ingin menghapus data ini? Tindakan tidak dapat dibatalkan.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Ya, Hapus!',
            cancelButtonText: 'Batal',
        });
        if (!result.isConfirmed) return null;
    }

    try {
        const res = await fetch(url, {
            method: 'POST',
            headers: kopHeaders({ 'Content-Type': 'application/json' }),
            body: JSON.stringify({ _method: 'DELETE' }),
        });
        const json = await res.json().catch(() => ({}));

        if (!res.ok) {
            kopShowErrors(json);
            return null;
        }

        kopToastSuccess(json.message || 'Data berhasil dihapus.');
        if (typeof opts.onSuccess === 'function') opts.onSuccess(json);
        return json;
    } catch (e) {
        kopShowErrors({ message: 'Tidak dapat terhubung ke server. Periksa koneksi Anda.' });
        return null;
    }
}

/** Aksi generik tanpa form (approve/reject/toggle status/bayar angsuran/dsb) via AJAX POST. */
async function kopAjaxAction(url, opts) {
    opts = opts || {};

    if (opts.confirm !== false) {
        if (typeof Swal === 'undefined') {
            if (!confirm(opts.message || 'Lanjutkan aksi ini?')) return null;
        } else {
            const result = await Swal.fire({
                title: opts.title || 'Konfirmasi Aksi',
                text: opts.message || 'Lanjutkan aksi ini?',
                icon: opts.icon || 'question',
                showCancelButton: true,
                confirmButtonColor: opts.confirmColor || '#198754',
                cancelButtonColor: '#6c757d',
                confirmButtonText: opts.confirmButtonText || 'Ya, Lanjutkan',
                cancelButtonText: 'Batal',
            });
            if (!result.isConfirmed) return null;
        }
    }

    try {
        const res = await fetch(url, {
            method: 'POST',
            headers: kopHeaders({ 'Content-Type': 'application/json' }),
            body: JSON.stringify(opts.payload || {}),
        });
        const json = await res.json().catch(() => ({}));

        if (!res.ok) {
            kopShowErrors(json);
            return null;
        }

        kopToastSuccess(json.message || 'Aksi berhasil diproses.');
        if (typeof opts.onSuccess === 'function') opts.onSuccess(json);
        return json;
    } catch (e) {
        kopShowErrors({ message: 'Tidak dapat terhubung ke server. Periksa koneksi Anda.' });
        return null;
    }
}

/**
 * Inisialisasi DataTable dengan sumber data AJAX murni (server mengembalikan {data:[...]}).
 * Dipanggil ulang lewat table.ajax.reload() setiap kali ada tambah/ubah/hapus data,
 * jadi data di layar selalu sinkron tanpa reload halaman penuh.
 */
function initKopAjaxDataTable(selector, ajaxUrl, columns, options) {
    if (typeof $ === 'undefined' || !$.fn.DataTable) return null;
    const el = $(selector);
    if (!el.length) return null;

    if ($.fn.DataTable.isDataTable(selector)) {
        el.DataTable().destroy();
        el.empty();
    }

    return el.DataTable(Object.assign({
        language: { url: 'https://cdn.datatables.net/plug-ins/1.13.8/i18n/id.json' },
        processing: true,
        serverSide: false,
        pageLength: 10,
        lengthMenu: [5, 10, 25, 50, 100],
        ajax: {
            url: ajaxUrl,
            dataSrc: 'data',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            error: function () {
                kopShowErrors({ message: 'Gagal memuat data tabel dari server.' });
            },
        },
        columns: columns,
    }, options || {}));
}

document.addEventListener('DOMContentLoaded', () => {
    // Semua form dengan class="ajax-form" otomatis dikirim via AJAX (tanpa reload halaman)
    document.querySelectorAll('form.ajax-form').forEach((form) => {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            const table = form.dataset.ajaxTable;
            kopSubmitForm(form, {
                onSuccess: () => {
                    form.reset();
                    if (table && $.fn && $.fn.DataTable && $.fn.DataTable.isDataTable(table)) {
                        $(table).DataTable().ajax.reload(null, false);
                    }
                },
            });
        });
    });
});
