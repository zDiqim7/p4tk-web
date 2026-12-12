<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#fffdf7">
    <title>@yield('title', 'Admin') - Panel Petugas</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/img/logo/madoka.png') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}">
</head>
<body class="@yield('body-class', 'admin-page')">
    @auth
        <header class="admin-header">
            <a class="admin-brand" href="{{ route('admin.dashboard') }}">
                <strong>Panel Petugas</strong>
                <small>Pengelolaan Operasional Bisnis</small>
            </a>
            <nav aria-label="Navigasi admin">
                <a href="{{ route('admin.dashboard') }}">Ringkasan</a>
                <a href="{{ route('admin.orders.index') }}">
                    Pesanan
                    <span class="admin-nav-badge" aria-label="{{ $pendingOrderCount }} pesanan menunggu">
                        {{ $pendingOrderCount }}
                    </span>
                </a>
                <a href="{{ route('admin.products.index') }}">Katalog</a>
                <a href="{{ route('admin.categories.index') }}">Kategori</a>
                <a href="{{ route('admin.customers.index') }}">Pelanggan</a>
                <a href="{{ route('admin.settings.edit') }}">Pengaturan Bisnis</a>
            </nav>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button class="admin-button admin-button-secondary" type="submit">Keluar</button>
            </form>
        </header>
    @endauth

    <div class="admin-content">
        @if (session('status'))
            <p class="admin-flash admin-flash-success" role="status">{{ session('status') }}</p>
        @endif
        @if (session('error'))
            <p class="admin-flash admin-flash-error" role="alert">{{ session('error') }}</p>
        @endif
        @yield('content')
    </div>
    @stack('scripts')
</body>
</html>
