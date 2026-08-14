<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') - Sistem Informasi Koperasi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="https://kit.fontawesome.com/90c4b6e831.js" crossorigin="anonymous"></script>
</head>
<body
    data-flash-success="{{ session('success') }}"
    data-flash-error="@if($errors->any()){!! collect($errors->all())->map(fn($e) => e($e))->implode('|') !!}@endif"
>
    <div class="d-flex">
        <aside class="sidebar-kop">
            <div class="sidebar-brand">
                <span class="brand-icon"><i class="fa-solid fa-building-columns"></i></span>
                <div>
                    <h1>KOP-MODERN</h1>
                    <small>Laravel 11 &middot; MySQL</small>
                </div>
            </div>

            @php
                $role = auth()->user()->role ?? null;

                // Anggota yang tercatat sebagai owner_user_id di tabel merchants juga berhak
                // mengakses menu Merchant / Mitra Usaha (akan diarahkan ke Portal Merchant miliknya).
                $ownsMerchant = $role === 'Anggota'
                    && \App\Models\Merchant::where('owner_user_id', auth()->id())->exists();

                $menu = [
                    ['route' => 'dashboard', 'label' => 'Dashboard Overview', 'icon' => 'fa-chart-pie', 'roles' => ['Super Admin','Teller / Kasir','Merchant','Anggota']],
                    ['route' => 'portal.index', 'label' => 'Portal Mandiri Anggota', 'icon' => 'fa-user-gear', 'roles' => ['Super Admin','Teller / Kasir','Merchant','Anggota']],
                    ['route' => 'anggota.index', 'label' => 'Data Anggota', 'icon' => 'fa-users', 'roles' => ['Super Admin','Teller / Kasir']],
                    ['route' => 'pengurus.index', 'label' => 'Pengurus Koperasi', 'icon' => 'fa-user-tie', 'roles' => ['Super Admin']],
                    ['route' => 'jenis-simpanan.index', 'label' => 'Pengaturan Simpanan', 'icon' => 'fa-piggy-bank', 'roles' => ['Super Admin']],
                    ['route' => 'teller.index', 'label' => 'Teller & Kasir Struk', 'icon' => 'fa-cash-register', 'roles' => ['Super Admin','Teller / Kasir']],
                    ['route' => 'pinjaman.index', 'label' => 'Modul Pinjaman', 'icon' => 'fa-hand-holding-dollar', 'roles' => ['Super Admin','Teller / Kasir','Anggota']],
                    ['route' => 'merchant.index', 'label' => 'Merchant / Mitra Usaha', 'icon' => 'fa-store', 'roles' => $ownsMerchant ? ['Super Admin','Merchant','Anggota'] : ['Super Admin','Merchant']],
                    ['route' => 'unit-usaha.index', 'label' => 'Unit Usaha Koperasi', 'icon' => 'fa-briefcase', 'roles' => ['Super Admin','Teller / Kasir']],
                    ['route' => 'investor.index', 'label' => 'Investor & Kreditur', 'icon' => 'fa-chart-line', 'roles' => ['Super Admin']],
                    ['route' => 'jurnal.index', 'label' => 'Jurnal & Mutasi Harian', 'icon' => 'fa-book', 'roles' => ['Super Admin','Teller / Kasir']],
                    ['route' => 'laporan.index', 'label' => 'Laporan Keuangan & SHU', 'icon' => 'fa-file-invoice-dollar', 'roles' => ['Super Admin']],
                    ['route' => 'approval.index', 'label' => 'Approval Center', 'icon' => 'fa-clipboard-check', 'roles' => ['Super Admin']],
                    ['route' => 'password.show', 'label' => 'Ganti Password', 'icon' => 'fa-key', 'roles' => ['Super Admin','Teller / Kasir','Merchant','Anggota']],
                ];
            @endphp

            <nav class="sidebar-nav">
                @foreach($menu as $item)
                    @if(in_array($role, $item['roles']) && \Illuminate\Support\Facades\Route::has($item['route']))
                        <a href="{{ route($item['route']) }}" class="nav-link-kop {{ request()->routeIs($item['route']) ? 'active' : '' }}">
                            <span><i class="fa-solid {{ $item['icon'] }}"></i> {{ $item['label'] }}</span>
                        </a>
                    @endif
                @endforeach
            </nav>

            <div class="sidebar-footer">
                <form action="{{ route('logout') }}" method="POST" class="form-logout">
                    @csrf
                    <button type="submit" class="btn-logout"><i class="fa-solid fa-right-from-bracket"></i> Keluar System</button>
                </form>
            </div>
        </aside>

        <main class="main-kop">
            <div class="topbar-kop">
                <div>
                    <h5 class="mb-0">@yield('title', 'Dashboard')</h5>
                    <small class="text-muted">{{ auth()->user()->full_name ?? '' }} &middot; {{ auth()->user()->role ?? '' }}</small>
                </div>
            </div>

            <div class="content-kop">
                @yield('content')
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="{{ asset('js/app.js') }}"></script>
    @yield('scripts')
</body>
</html>
