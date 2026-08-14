<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Struk Transaksi - {{ $transaction->receipt_code }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: 'JetBrains Mono', monospace; background: #f4f6f9; padding: 2rem; }
        .receipt-box { max-width: 380px; margin: 0 auto; background: #fff; border: 1px dashed #999; border-radius: 8px; padding: 1.5rem; }
        .receipt-box hr { border-top: 1px dashed #999; }
        @media print { .no-print { display: none; } body { background: #fff; padding: 0; } }
    </style>
</head>
<body>
    <div class="receipt-box">
        <div class="text-center mb-2">
            <h6 class="fw-bold mb-0">KOP-MODERN</h6>
            <small class="text-muted">Struk Transaksi Merchant</small>
        </div>
        <hr>
        <div class="d-flex justify-content-between small mb-1"><span>No. Struk</span><strong>{{ $transaction->receipt_code }}</strong></div>
        <div class="d-flex justify-content-between small mb-1"><span>Tanggal</span><strong>{{ $transaction->created_at->format('d/m/Y H:i') }}</strong></div>
        <div class="d-flex justify-content-between small mb-1"><span>Merchant</span><strong>{{ $transaction->merchant->name ?? '-' }}</strong></div>
        <div class="d-flex justify-content-between small mb-1"><span>Jenis</span><strong>{{ $transaction->type }}</strong></div>
        <div class="d-flex justify-content-between small mb-1"><span>Nominal</span><strong data-rupiah="{{ $transaction->amount }}"></strong></div>
        @if($transaction->notes)
            <div class="d-flex justify-content-between small mb-1"><span>Catatan</span><strong>{{ $transaction->notes }}</strong></div>
        @endif
        <div class="d-flex justify-content-between small mb-1"><span>Petugas</span><strong>{{ $transaction->actor_name ?? '-' }}</strong></div>
        <hr>
        <div class="text-center small text-muted">Terima kasih</div>
        <div class="text-center mt-3 no-print">
            <button class="btn btn-sm btn-success" data-print-receipt>Cetak Struk</button>
        </div>
    </div>

    <script>
        function formatRupiah(number) {
            number = Number(number) || 0;
            return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(number);
        }
        document.querySelectorAll('[data-rupiah]').forEach((el) => { el.textContent = formatRupiah(el.dataset.rupiah); });
        document.querySelectorAll('[data-print-receipt]').forEach((btn) => btn.addEventListener('click', () => window.print()));
    </script>
</body>
</html>
