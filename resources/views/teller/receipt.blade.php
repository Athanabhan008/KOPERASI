<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Struk Transaksi</title>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'JetBrains Mono', monospace; font-size: 12px; width: 300px; margin: 20px auto; }
        .center { text-align: center; }
        .line { border-top: 1px dashed #000; margin: 8px 0; }
        .row { display: flex; justify-content: space-between; }
        .btn-print { display: block; width: 100%; margin-top: 12px; padding: 8px; background: #16a34a; color: #fff; border: none; border-radius: 6px; font-weight: bold; cursor: pointer; }
        @media print { .btn-print { display: none; } }
    </style>
</head>
<body id="printable-receipt">
    <div class="center">
        <strong>KOPERASI MODERN</strong><br>
        Bukti Transaksi Kasir
    </div>
    <div class="line"></div>
    <div class="row"><span>No. Struk</span><span>{{ $transaction->receipt_code }}</span></div>
    <div class="row"><span>Tanggal</span><span>{{ $transaction->created_at->format('d/m/Y H:i') }}</span></div>
    <div class="line"></div>
    <div class="row"><span>Anggota</span><span>{{ $transaction->user->full_name ?? '-' }}</span></div>
    <div class="row"><span>Jenis Simpanan</span><span>{{ $transaction->savingsType->name ?? '-' }}</span></div>
    <div class="row"><span>Tipe Transaksi</span><span>{{ $transaction->type }}</span></div>
    <div class="line"></div>
    <div class="row"><strong>Nominal</strong><strong>{{ 'Rp' . number_format($transaction->amount, 0, ',', '.') }}</strong></div>
    <div class="line"></div>
    <div>Catatan: {{ $transaction->notes ?? '-' }}</div>
    <div>Petugas: {{ $transaction->actor->full_name ?? $transaction->actor_name ?? '-' }}</div>
    <div class="line"></div>
    <div class="center">Terima kasih atas transaksi Anda</div>

    <button class="btn-print" onclick="window.print()">Cetak Struk</button>
</body>
</html>
