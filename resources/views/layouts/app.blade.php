<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Beranda') - KSM Kedung Randu</title>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
    <div class="app-shell">
        <aside class="sidebar" id="sidebar">
            <a class="brand" href="{{ route('dashboard') }}">
                <span class="brand-mark" aria-hidden="true">KR</span>
                <span><strong>KSM Kedung Randu</strong><small>Sistem pencatatan barang</small></span>
            </a>
            <div class="nav-caption">NAVIGASI</div>
            <nav class="main-nav" aria-label="Navigasi utama">
                <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><span aria-hidden="true">B</span> Beranda</a>
                <a class="nav-link {{ request()->routeIs('transactions.*') ? 'active' : '' }}" href="{{ route('transactions.index') }}"><span aria-hidden="true">K</span> Barang keluar</a>
                <a class="nav-link {{ request()->routeIs('incoming-transactions.*') ? 'active' : '' }}" href="{{ route('incoming-transactions.index') }}"><span aria-hidden="true">M</span> Barang masuk</a>
                <a class="nav-link {{ request()->routeIs('waste-types.*') ? 'active' : '' }}" href="{{ route('waste-types.index') }}"><span aria-hidden="true">J</span> Jenis sampah</a>
            </nav>
            <div class="sidebar-note">
                <strong>Catatan penggunaan</strong>
                <p>Gunakan menu ini untuk mengelola jenis sampah dan mencatat barang masuk atau keluar.</p>
            </div>
            <div class="sidebar-footer">KSM Kedung Randu</div>
        </aside>

        <main class="main-area">
            <header class="topbar">
                <button class="menu-toggle" type="button" aria-label="Buka menu" aria-expanded="false">Menu</button>
                <div class="topbar-title">Pencatatan barang</div>
                <div class="topbar-date">{{ now()->translatedFormat('d F Y') }}</div>
            </header>
            <section class="page-content">
                @if (session('success'))
                    <div class="alert alert-success" role="status">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="alert alert-error" role="alert">{{ session('error') }}</div>
                @endif
                @yield('content')
            </section>
            <footer class="page-footer">KSM Kedung Randu - Sistem pencatatan barang</footer>
        </main>
    </div>
    <script src="{{ asset('js/app.js') }}" defer></script>
    @stack('scripts')
</body>
</html>
