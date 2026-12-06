<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Beranda') - Sistem Pengelolaan Barang</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <div class="app-shell">
        <aside class="sidebar" id="sidebar">
            <a class="brand" href="{{ route('dashboard') }}">
                <span><strong>Sistem Pengelolaan</strong><small>Barang dan transaksi</small></span>
            </a>
            <div class="nav-caption">RUANG KELOLA</div>
            <nav class="main-nav" aria-label="Navigasi utama">
                <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}">
                    <span aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg></span> Dashboard
                </a>
                <a class="nav-link {{ request()->routeIs('incoming-transactions.*') ? 'active' : '' }}" href="{{ route('incoming-transactions.index') }}">
                    <span class="nav-cube-icon" aria-hidden="true"><svg viewBox="0 0 32 32"><path d="M16 3 28 9.5 16 16 4 9.5 16 3Z" fill="#d9ebaa" stroke="currentColor" stroke-linejoin="round"/><path d="M4 9.5 16 16v13L4 22.5v-13Z" fill="#75a981" stroke="currentColor" stroke-linejoin="round"/><path d="M28 9.5 16 16v13l12-6.5v-13Z" fill="#a8d1a2" stroke="currentColor" stroke-linejoin="round"/><path d="M16 5.5v6m-2.5-2.5 2.5 2.5 2.5-2.5" fill="none" stroke="#174a3b" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"/></svg></span> Pencatatan barang masuk
                </a>
                <a class="nav-link {{ request()->routeIs('transactions.*') ? 'active' : '' }}" href="{{ route('transactions.index') }}">
                    <span class="nav-cube-icon" aria-hidden="true"><svg viewBox="0 0 32 32"><path d="M16 3 28 9.5 16 16 4 9.5 16 3Z" fill="#f3d9a7" stroke="currentColor" stroke-linejoin="round"/><path d="M4 9.5 16 16v13L4 22.5v-13Z" fill="#8bb792" stroke="currentColor" stroke-linejoin="round"/><path d="M28 9.5 16 16v13l12-6.5v-13Z" fill="#c6a674" stroke="currentColor" stroke-linejoin="round"/><path d="M16 26v-6m-2.5 2.5L16 20l2.5 2.5" fill="none" stroke="#fffefa" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"/></svg></span> Pencatatan barang keluar
                </a>
                <a class="nav-link {{ request()->routeIs('waste-types.*', 'waste-prices.*') ? 'active' : '' }}" href="{{ route('waste-types.index') }}">
                    <span aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linejoin="round" stroke-width="1.7"><path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z"/><path d="m4.5 7.7 7.5 4.2 7.5-4.2M12 12v8.5M8 5.2l8 4.5"/></svg></span> Pengelolaan data barang
                </a>
                <a class="nav-link {{ request()->routeIs('reports.*') ? 'active' : '' }}" href="{{ route('reports.index') }}">
                    <span aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"><path d="M4 20V4m0 16h17"/><path d="M8 15v-4m5 4V7m5 8v-6"/></svg></span> Laporan dan rekapitulasi
                </a>
            </nav>
            <div class="sidebar-note">
                <strong>Langkah kecil,<br> dampak besar.</strong>
                <p>Terima kasih sudah memilah.</p>
            </div>
            <nav class="sidebar-utility-nav" aria-label="Bantuan dan pengaturan">
                <a class="sidebar-utility-link {{ request()->routeIs('settings.*') ? 'active' : '' }}" href="{{ route('settings.index') }}">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"><circle cx="12" cy="12" r="3"/><path d="m19.4 15 .1.1 1.2 1-1.2 2.1-1.5-.6a7.8 7.8 0 0 1-1.7 1l-.2 1.6h-2.4l-.3-1.6a7.8 7.8 0 0 1-1.8-1l-1.4.6L7 16l1.2-1.1a7 7 0 0 1 0-2l-1.2-1.1 1.2-2.1 1.5.6a7.8 7.8 0 0 1 1.7-1l.2-1.6H14l.3 1.6a7.8 7.8 0 0 1 1.8 1l1.4-.6 1.3 2.1-1.2 1.1a7 7 0 0 1 0 2Z"/></svg>
                    <span>Pengaturan</span>
                </a>
                <a class="sidebar-utility-link {{ request()->routeIs('help.*') ? 'active' : '' }}" href="{{ route('help.index') }}">
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7"><circle cx="12" cy="12" r="9"/><path d="M9.7 9a2.4 2.4 0 1 1 4.1 1.7c-1.2 1.2-1.8 1.3-1.8 3"/><path d="M12 17.2h.01"/></svg>
                    <span>Pusat bantuan</span>
                </a>
            </nav>
            <div class="sidebar-footer" aria-label="Kredit pengembang">
                <span class="credit-mark" aria-hidden="true">MT</span>
                <span class="credit-name">MHS TUP</span>
            </div>
        </aside>

        <main class="main-area">
            @if (request()->routeIs('dashboard'))
                <header class="topbar dashboard-topbar">
                    <button class="menu-toggle" type="button" aria-label="Buka menu" aria-expanded="false">Menu</button>
                    <div class="dashboard-breadcrumb"><span>Ruang kelola</span><span aria-hidden="true">›</span><strong>Dashboard</strong></div>
                    <div class="dashboard-user"><strong>Sistem Pengelolaan</strong><small>Barang dan transaksi</small></div>
                </header>
            @elseif (request()->routeIs('incoming-transactions.*'))
                <header class="topbar dashboard-topbar">
                    <button class="menu-toggle" type="button" aria-label="Buka menu" aria-expanded="false">Menu</button>
                    <div class="dashboard-breadcrumb"><span>Ruang kelola</span><span aria-hidden="true">›</span><strong>Pencatatan Barang Masuk</strong></div>
                    <div class="dashboard-user"><strong>Sistem Pengelolaan</strong><small>Barang dan transaksi</small></div>
                </header>
            @elseif (request()->routeIs('transactions.*'))
                <header class="topbar dashboard-topbar">
                    <button class="menu-toggle" type="button" aria-label="Buka menu" aria-expanded="false">Menu</button>
                    <div class="dashboard-breadcrumb"><span>Ruang kelola</span><span aria-hidden="true">›</span><strong>Pencatatan Barang Keluar</strong></div>
                    <div class="dashboard-user"><strong>Sistem Pengelolaan</strong><small>Barang dan transaksi</small></div>
                </header>
            @elseif (request()->routeIs('waste-types.*', 'waste-prices.*'))
                <header class="topbar dashboard-topbar">
                    <button class="menu-toggle" type="button" aria-label="Buka menu" aria-expanded="false">Menu</button>
                    <div class="dashboard-breadcrumb">
                        <span>Data barang</span><span aria-hidden="true">›</span>
                        <strong>{{ request()->routeIs('waste-prices.*') ? 'Harga Barang' : 'Pengelolaan Data Barang' }}</strong>
                    </div>
                    <div class="dashboard-user"><strong>Sistem Pengelolaan</strong><small>Barang dan transaksi</small></div>
                </header>
            @elseif (request()->routeIs('reports.*'))
                <header class="topbar dashboard-topbar">
                    <button class="menu-toggle" type="button" aria-label="Buka menu" aria-expanded="false">Menu</button>
                    <div class="dashboard-breadcrumb"><span>Ruang kelola</span><span aria-hidden="true">›</span><strong>Laporan dan Rekapitulasi</strong></div>
                    <div class="dashboard-user"><strong>Sistem Pengelolaan</strong><small>Barang dan transaksi</small></div>
                </header>
            @elseif (request()->routeIs('settings.*', 'help.*'))
                <header class="topbar dashboard-topbar">
                    <button class="menu-toggle" type="button" aria-label="Buka menu" aria-expanded="false">Menu</button>
                    <div class="dashboard-breadcrumb"><span>Ruang kelola</span><span aria-hidden="true">›</span><strong>{{ request()->routeIs('settings.*') ? 'Pengaturan' : 'Pusat bantuan' }}</strong></div>
                    <div class="dashboard-user"><strong>Sistem Pengelolaan</strong><small>Barang dan transaksi</small></div>
                </header>
            @else
                <header class="topbar">
                    <button class="menu-toggle" type="button" aria-label="Buka menu" aria-expanded="false">Menu</button>
                    <div class="topbar-title">Pencatatan barang</div>
                    <div class="topbar-date">{{ now()->translatedFormat('d F Y') }}</div>
                </header>
            @endif
            <section class="page-content">
                @if (session('success'))
                    <div class="alert alert-success" role="status">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="alert alert-error" role="alert">{{ session('error') }}</div>
                @endif
                @yield('content')
            </section>
            <footer class="page-footer">Sistem Pengelolaan Barang</footer>
        </main>
    </div>
    <script src="{{ asset('js/app.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
