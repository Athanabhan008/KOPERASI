/**
 * Laporan Keuangan & SHU - JavaScript murni (bukan React).
 * Mengambil data mentah via AJAX (fetch) dari endpoint Laravel, lalu
 * menghitung Neraca, Laba/Rugi, dan pembagian SHU proporsional anggota
 * persis seperti logika modul aslinya, dan me-render hasilnya ke DOM.
 */
(function () {
    'use strict';

    let REPORT = null; // hasil kalkulasi terakhir, dipakai ulang saat searching & export

    function byId(id) {
        return document.getElementById(id);
    }

    function classifySavingsType(code) {
        if (!code) return 'SR';
        if (code.includes('POKOK')) return 'SP';
        if (code.includes('WAJIB')) return 'SW';
        return 'SR';
    }

    /**
     * Hitung seluruh angka laporan dari data mentah.
     * Struktur & rumus mengikuti modul LaporanKeuanganModule asli.
     */
    function computeReport(payload) {
        const users = payload.users || [];
        const savings = payload.savings || [];
        const loans = payload.loans || [];
        const transactions = payload.transactions || [];
        const businessUnits = payload.businessUnits || [];
        const investorLoans = payload.investorLoans || [];
        const merchants = payload.merchants || [];

        // 1. NERACA / BALANCE SHEET
        //
        // Klasifikasi transaksi:
        // - Setoran   : type === 'DEPOSIT' (setor simpanan lewat Teller).
        //   Setoran HANYA dihitung sebagai Kas/Bank (neraca), TIDAK dihitung
        //   sebagai Pemasukan/pendapatan usaha di Laba/Rugi.
        // - Pengeluaran: type === 'OUT' (jurnal manual - pengeluaran)
        // - Pemasukan : SEMUA transaksi SELAIN Setoran & Pengeluaran (IN, WITHDRAW, TRANSFER, dll)
        //   -> transaksi selain setoran otomatis dihitung sebagai pemasukan.
        const isSetoran = (t) => t.type === 'DEPOSIT';
        const isPengeluaran = (t) => t.type === 'OUT';
        const isPemasukan = (t) => !isSetoran(t) && !isPengeluaran(t);

        const totalPemasukan = transactions.filter(isPemasukan).reduce((acc, t) => acc + (t.amount || 0), 0);
        const totalSetoran = transactions.filter(isSetoran).reduce((acc, t) => acc + (t.amount || 0), 0);
        const totalPengeluaran = transactions.filter(isPengeluaran).reduce((acc, t) => acc + (t.amount || 0), 0);

        // Dasar Kas/Bank (Neraca): gabungan transaksi Pemasukan + Setoran.
        // Setoran ikut menambah Kas/Bank karena uangnya benar-benar masuk kas,
        // tapi TIDAK ikut dihitung sebagai Pemasukan/pendapatan usaha (lihat bagian Laba/Rugi).
        const totalPemasukanDanSetoran = totalPemasukan + totalSetoran;

        // Piutang Pinjaman: sisa pinjaman anggota yang masih berjalan (APPROVED)
        const totalPiutangPinjaman = loans
  .filter((l) => ['PAID_OFF', 'APPROVED'].includes(l.status))
  .reduce((acc, l) => acc + (l.amount || 0), 0);

        // Kas / Bank = (Pemasukan + Setoran) dikurangi Piutang Pinjaman (jika ada data piutang)
        const totalKasBank = totalPemasukanDanSetoran - (totalPiutangPinjaman || 0);

        // Total Aktiva = Kas / Bank + Piutang Pinjaman
        const totalAktiva = totalKasBank + totalPiutangPinjaman;

        const savingsWithType = savings.map((s) => ({ ...s, group: classifySavingsType(s.savingsTypeCode) }));
        const totalSimpananPokok = savingsWithType.filter((s) => s.group === 'SP').reduce((a, s) => a + (s.balance || 0), 0);
        const totalSimpananWajib = savingsWithType.filter((s) => s.group === 'SW').reduce((a, s) => a + (s.balance || 0), 0);
        const totalSimpananSukarela = savingsWithType.filter((s) => s.group === 'SR').reduce((a, s) => a + (s.balance || 0), 0);
        const totalSimpananAnggota = totalSimpananPokok + totalSimpananWajib + totalSimpananSukarela;

        const totalSaldoMerchant = (merchants || []).reduce((a, m) => a + (m.balance || 0), 0);
        const totalPinjamanInvestor = (investorLoans || []).reduce((a, il) => a + (il.amount || 0), 0);

        const totalPasivaExclusion = totalSimpananAnggota + totalSaldoMerchant + totalPinjamanInvestor;
        const modalSHUDitahan = totalAktiva - totalPasivaExclusion;
        const totalPasiva = totalPasivaExclusion + modalSHUDitahan;
        const isBalance = Math.abs(totalAktiva - totalPasiva) < 1;

        // 2. LABA / RUGI
        //
        // Jasa / Bunga Pinjaman: dihitung HANYA dari transaksi yang dikategorikan
        // sebagai Pemasukan. Transaksi Setoran (DEPOSIT) TIDAK dihitung di sini -
        // setoran hanya berpengaruh ke Kas/Bank pada Neraca (lihat bagian atas).
        const totalJasaBungaPinjaman = totalPemasukan;

        const totalPendapatanUnitUsaha = (businessUnits || []).reduce((a, bu) => a + (bu.totalRevenue || 0), 0);

        // Rincian informatif saja (subset dari Pemasukan di atas) - tidak dijumlahkan lagi
        // ke Total Pendapatan agar tidak dobel hitung dengan Jasa / Bunga Pinjaman.
        const totalPendapatanAdminFee = transactions
            .filter((t) => isPemasukan(t) && (t.category === 'Pencairan Merchant' || (t.notes && t.notes.includes('Admin Fee'))))
            .reduce((a, t) => a + (t.amount || 0), 0);

        const totalPendapatanUsaha = totalJasaBungaPinjaman + totalPendapatanUnitUsaha;

        // Total Beban: dihitung dari (data) anggota yang meminjam / Piutang Pinjaman
        // ditambah transaksi yang dikategorikan sebagai Pengeluaran.
        const totalBebanPinjamanAnggota = totalPiutangPinjaman;
        const totalBebanPengeluaran = totalPengeluaran;
        const totalBebanOperasional = totalBebanPinjamanAnggota + totalBebanPengeluaran;

        const labaBersihSHU = totalPendapatanUsaha - totalBebanOperasional;

        // 3. RINCIAN SIMPANAN & SHU PER ANGGOTA
        const activeMembers = users.filter((u) => u.role === 'Anggota' || u.role === 'Merchant' || u.role === 'Super Admin');
        const memberSavingsList = activeMembers.map((user) => {
            const userSavings = savingsWithType.filter((s) => s.userId === user.id);
            const sp = userSavings.filter((s) => s.group === 'SP').reduce((a, s) => a + (s.balance || 0), 0);
            const sw = userSavings.filter((s) => s.group === 'SW').reduce((a, s) => a + (s.balance || 0), 0);
            const sr = userSavings.filter((s) => s.group === 'SR').reduce((a, s) => a + (s.balance || 0), 0);
            const totalSimpananUser = sp + sw + sr;

            const userLoanTotal = loans.filter((l) => l.userId === user.id).reduce((a, l) => a + (l.amount || 0), 0);
            const userTxTotal = transactions.filter((t) => t.actorId === user.id).reduce((a, t) => a + (t.amount || 0), 0);
            const userPartisipasiUsaha = userLoanTotal + userTxTotal;

            return {
                id: user.id,
                fullName: user.fullName,
                nik: user.nik || '-',
                sp, sw, sr,
                totalSimpanan: totalSimpananUser,
                partisipasiUsaha: userPartisipasiUsaha,
            };
        });

        const allMembersTotalSavings = memberSavingsList.reduce((a, m) => a + m.totalSimpanan, 0);
        const allMembersTotalParticipation = memberSavingsList.reduce((a, m) => a + m.partisipasiUsaha, 0);

        const shuJasaModalPool = Math.max(0, labaBersihSHU) * 0.5;
        const shuJasaUsahaPool = Math.max(0, labaBersihSHU) * 0.5;

        const shuCalculatedList = memberSavingsList.map((m) => {
            const shuJasaModal = allMembersTotalSavings > 0 ? (m.totalSimpanan / allMembersTotalSavings) * shuJasaModalPool : 0;
            const shuJasaUsaha = allMembersTotalParticipation > 0 ? (m.partisipasiUsaha / allMembersTotalParticipation) * shuJasaUsahaPool : 0;
            return { ...m, shuJasaModal, shuJasaUsaha, totalSHUDiterima: shuJasaModal + shuJasaUsaha };
        });

        return {
            totalPemasukan, totalSetoran, totalPengeluaran, totalPemasukanDanSetoran,
            totalKasBank, totalPiutangPinjaman, totalAktiva,
            totalSimpananPokok, totalSimpananWajib, totalSimpananSukarela, totalSimpananAnggota,
            totalSaldoMerchant, totalPinjamanInvestor, modalSHUDitahan, totalPasiva, isBalance,
            totalJasaBungaPinjaman, totalPendapatanUnitUsaha, totalPendapatanAdminFee,
            totalPendapatanUsaha, totalBebanPinjamanAnggota, totalBebanPengeluaran,
            totalBebanOperasional, labaBersihSHU,
            shuJasaModalPool, shuJasaUsahaPool, shuCalculatedList,
        };
    }

    function renderSummary(r) {
        byId('badgeBalance').textContent = r.isBalance ? 'SEIMBANG (Balanced)' : 'UNBALANCED';
        byId('badgeBalance').className = 'badge ' + (r.isBalance ? 'bg-success-subtle text-success border border-success' : 'bg-danger-subtle text-danger border border-danger');

        byId('v_kasBank').textContent = formatRupiah(r.totalKasBank);
        byId('v_piutang').textContent = formatRupiah(r.totalPiutangPinjaman);
        byId('v_totalAktiva').textContent = formatRupiah(r.totalAktiva);

        byId('v_sp').textContent = formatRupiah(r.totalSimpananPokok);
        byId('v_sw').textContent = formatRupiah(r.totalSimpananWajib);
        byId('v_sr').textContent = formatRupiah(r.totalSimpananSukarela);
        byId('v_merchant').textContent = formatRupiah(r.totalSaldoMerchant);
        byId('v_investor').textContent = formatRupiah(r.totalPinjamanInvestor);
        byId('v_modalShu').textContent = formatRupiah(r.modalSHUDitahan);
        byId('v_totalPasiva').textContent = formatRupiah(r.totalPasiva);

        byId('badgeLaba').textContent = r.labaBersihSHU >= 0 ? 'LABA BERSIH' : 'RUGI OPERASIONAL';
        byId('badgeLaba').className = 'badge ' + (r.labaBersihSHU >= 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger');

        byId('v_bunga').textContent = formatRupiah(r.totalJasaBungaPinjaman);
        byId('v_unitUsaha').textContent = formatRupiah(r.totalPendapatanUnitUsaha);
        byId('v_adminFee').textContent = formatRupiah(r.totalPendapatanAdminFee);
        byId('v_totalPendapatan').textContent = formatRupiah(r.totalPendapatanUsaha);
        byId('v_bebanPinjaman').textContent = formatRupiah(r.totalBebanPinjamanAnggota);
        byId('v_bebanPengeluaran').textContent = formatRupiah(r.totalBebanPengeluaran);
        byId('v_totalBeban').textContent = formatRupiah(r.totalBebanOperasional);
        byId('v_laba').textContent = formatRupiah(r.labaBersihSHU);

        byId('v_poolShu').textContent = formatRupiah(Math.max(0, r.labaBersihSHU));
        byId('v_poolModal').textContent = formatRupiah(r.shuJasaModalPool);
        byId('v_poolUsaha').textContent = formatRupiah(r.shuJasaUsahaPool);
    }

    function renderTable(list) {
        const tbody = document.querySelector('#table-shu tbody');
        const tfoot = document.querySelector('#table-shu tfoot');

        if (!list.length) {
            tbody.innerHTML = '<tr><td colspan="9" class="text-center text-muted py-4">Tidak ada data anggota ditemukan.</td></tr>';
            tfoot.innerHTML = '';
            return;
        }

        tbody.innerHTML = list.map((m) => `
            <tr>
                <td>
                    <div class="fw-bold">${m.fullName}</div>
                    <div class="text-muted" style="font-size:.7rem;">NIK: ${m.nik}</div>
                </td>
                <td class="text-end">${formatRupiah(m.sp)}</td>
                <td class="text-end">${formatRupiah(m.sw)}</td>
                <td class="text-end">${formatRupiah(m.sr)}</td>
                <td class="text-end fw-bold">${formatRupiah(m.totalSimpanan)}</td>
                <td class="text-end">${formatRupiah(m.partisipasiUsaha)}</td>
                <td class="text-end text-success fw-semibold">${formatRupiah(m.shuJasaModal)}</td>
                <td class="text-end text-primary fw-semibold">${formatRupiah(m.shuJasaUsaha)}</td>
                <td class="text-end fw-bold text-success">${formatRupiah(m.totalSHUDiterima)}</td>
            </tr>
        `).join('');

        const sum = (key) => list.reduce((a, m) => a + m[key], 0);
        tfoot.innerHTML = `
            <tr>
                <td>TOTAL KESELURUHAN</td>
                <td class="text-end">${formatRupiah(sum('sp'))}</td>
                <td class="text-end">${formatRupiah(sum('sw'))}</td>
                <td class="text-end">${formatRupiah(sum('sr'))}</td>
                <td class="text-end">${formatRupiah(sum('totalSimpanan'))}</td>
                <td class="text-end">${formatRupiah(sum('partisipasiUsaha'))}</td>
                <td class="text-end text-success">${formatRupiah(sum('shuJasaModal'))}</td>
                <td class="text-end text-primary">${formatRupiah(sum('shuJasaUsaha'))}</td>
                <td class="text-end text-success">${formatRupiah(sum('totalSHUDiterima'))}</td>
            </tr>
        `;
    }

    function applySearch() {
        if (!REPORT) return;
        const keyword = (byId('searchMember').value || '').toLowerCase();
        const filtered = REPORT.shuCalculatedList.filter((m) =>
            (m.fullName || '').toLowerCase().includes(keyword) || (m.nik || '').toLowerCase().includes(keyword)
        );
        renderTable(filtered);
    }

    function exportToExcel() {
        if (!REPORT || typeof XLSX === 'undefined') {
            if (typeof Swal !== 'undefined') {
                Swal.fire({ icon: 'error', title: 'Gagal Export', text: 'Library XLSX belum dimuat dengan sempurna!' });
            } else {
                alert('Library XLSX belum dimuat dengan sempurna!');
            }
            return;
        }

        const r = REPORT;
        const wb = XLSX.utils.book_new();

        const summaryData = [
            ['LAPORAN KEUANGAN KOPERASI MODERN'],
            ['Tanggal Cetak', new Date().toLocaleString('id-ID')],
            [''],
            ['1. LAPORAN NERACA (BALANCE SHEET)'],
            ['ASET / AKTIVA', 'NOMINAL (RP)'],
            ['Total Transaksi Pemasukan', r.totalPemasukan],
            ['Total Transaksi Setoran', r.totalSetoran],
            ['Kas / Bank (Pemasukan + Setoran - Piutang Pinjaman)', r.totalKasBank],
            ['Sisa Piutang Pinjaman Anggota (Aktif)', r.totalPiutangPinjaman],
            ['TOTAL AKTIVA (Kas/Bank + Piutang Pinjaman)', r.totalAktiva],
            [''],
            ['KEWAJIBAN & EKUITAS / PASIVA', 'NOMINAL (RP)'],
            ['Simpanan Pokok Anggota', r.totalSimpananPokok],
            ['Simpanan Wajib Anggota', r.totalSimpananWajib],
            ['Simpanan Sukarela / Reguler Anggota', r.totalSimpananSukarela],
            ['Total Simpanan Anggota', r.totalSimpananAnggota],
            ['Total Saldo Merchant / Mitra', r.totalSaldoMerchant],
            ['Total Pinjaman Investor', r.totalPinjamanInvestor],
            ['Modal & SHU Ditahan', r.modalSHUDitahan],
            ['TOTAL PASIVA', r.totalPasiva],
            ['KESEIMBANGAN NERACA (AKTIVA = PASIVA)', r.isBalance ? 'SEIMBANG' : 'TIDAK SEIMBANG'],
            [''],
            ['2. LAPORAN LABA / RUGI (INCOME STATEMENT)'],
            ['KOMPONEN', 'NOMINAL (RP)'],
            ['Jasa / Bunga Pinjaman (dari Pemasukan, tidak termasuk Setoran)', r.totalJasaBungaPinjaman],
            ['Pendapatan Unit Usaha', r.totalPendapatanUnitUsaha],
            ['Total Pendapatan Usaha', r.totalPendapatanUsaha],
            ['Beban dari Anggota yang Meminjam (Piutang)', r.totalBebanPinjamanAnggota],
            ['Beban Transaksi Pengeluaran', r.totalBebanPengeluaran],
            ['Total Beban Operasional', r.totalBebanOperasional],
            ['LABA BERSIH / SHU BERJALAN', r.labaBersihSHU],
        ];
        const wsSummary = XLSX.utils.aoa_to_sheet(summaryData);
        XLSX.utils.book_append_sheet(wb, wsSummary, 'Neraca & Laba Rugi');

        const shuExportHeaders = [
            ['RINCIAN SIMPANAN & PEMBAGIAN SHU PROPORSIONAL ANGGOTA'],
            ['Total SHU Operasional Koperasi', r.labaBersihSHU],
            ['Alokasi SHU Jasa Modal (50%)', r.shuJasaModalPool],
            ['Alokasi SHU Jasa Usaha (50%)', r.shuJasaUsahaPool],
            [''],
            ['No', 'Nama Anggota', 'NIK', 'Simpanan Pokok (Rp)', 'Simpanan Wajib (Rp)', 'Simpanan Sukarela (Rp)', 'Total Simpanan (Rp)', 'Partisipasi Usaha (Rp)', 'SHU Jasa Modal (Rp)', 'SHU Jasa Usaha (Rp)', 'Total SHU Diterima (Rp)'],
        ];
        const shuRows = r.shuCalculatedList.map((m, idx) => [
            idx + 1, m.fullName, m.nik, m.sp, m.sw, m.sr, m.totalSimpanan, m.partisipasiUsaha, m.shuJasaModal, m.shuJasaUsaha, m.totalSHUDiterima,
        ]);
        const wsSHU = XLSX.utils.aoa_to_sheet([...shuExportHeaders, ...shuRows]);
        XLSX.utils.book_append_sheet(wb, wsSHU, 'Simpanan & SHU Anggota');

        XLSX.writeFile(wb, `Laporan_Keuangan_Koperasi_${new Date().toISOString().slice(0, 10)}.xlsx`);
    }

    function getEndpoint() {
        const scriptTag = document.querySelector('script[data-endpoint]');
        return scriptTag ? scriptTag.getAttribute('data-endpoint') : null;
    }

    function showLoadError(message) {
        const el = byId('laporanLoading');
        if (!el) return;
        el.innerHTML = '<p class="text-danger mb-0"><i class="fa-solid fa-triangle-exclamation"></i> ' + message + '</p>';
    }

    async function loadReport() {
        const endpoint = getEndpoint();
        if (!endpoint) {
            showLoadError('Endpoint data laporan tidak ditemukan.');
            return;
        }

        try {
            const headers = typeof kopHeaders === 'function'
                ? kopHeaders()
                : { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' };

            const res = await fetch(endpoint, {
                credentials: 'same-origin',
                headers,
            });

            const contentType = res.headers.get('content-type') || '';
            if (!res.ok) {
                throw new Error('Server mengembalikan status ' + res.status + '.');
            }
            if (!contentType.includes('application/json')) {
                throw new Error('Respon server bukan JSON. Pastikan sesi login masih aktif.');
            }

            const payload = await res.json();
            REPORT = computeReport(payload);
            renderSummary(REPORT);
            renderTable(REPORT.shuCalculatedList);

            byId('laporanLoading').classList.add('d-none');
            byId('laporanContent').classList.remove('d-none');
            byId('btnExportExcel').disabled = false;
        } catch (e) {
            console.error('loadReport failed:', e);
            showLoadError('Gagal memuat data laporan. Silakan muat ulang halaman.');
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (!byId('laporanContent')) return; // bukan halaman laporan

        loadReport();
        byId('searchMember').addEventListener('keyup', applySearch);
        byId('btnExportExcel').addEventListener('click', exportToExcel);
    });
})();
