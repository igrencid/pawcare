<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}"><title>@yield('title', 'PawCare') · PawCare</title>
    <link rel="stylesheet" href="/css/app.css?v={{ filemtime(public_path('css/app.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/v7.css') }}?v=7.0.4">
    <link rel="stylesheet" href="/css/v8.css?v={{ filemtime(public_path('css/v8.css')) }}">
    <link rel="stylesheet" href="/css/v9.css?v={{ filemtime(public_path('css/v9.css')) }}">
    <link rel="manifest" href="/manifest.webmanifest"><meta name="theme-color" content="#285F4D">
</head>
<body class="{{ auth()->check() ? (auth()->user()->isAdmin() ? 'admin-shell v7-portal' : 'customer-shell v7-portal') : '' }}">
<a class="v7-skip" href="#main-content">Lewati ke konten</a>
<header class="topbar"><div class="container nav-wrap">
    <a class="brand" href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif><img class="brand-mark" src="{{ asset('images/pawcare-mark.svg') }}" alt=""><span>PawCare<small>Pet Hotel & Grooming</small></span></a>
    <button class="menu-button" type="button" aria-controls="primary-navigation" aria-expanded="false" aria-label="Buka menu" onclick="const nav=document.getElementById('primary-navigation');const isOpen=nav.classList.toggle('open');this.setAttribute('aria-expanded',isOpen);this.setAttribute('aria-label',isOpen?'Tutup menu':'Buka menu')"><x-v7-icon name="menu"/></button>
    <nav class="nav-links" id="primary-navigation" aria-label="Navigasi utama">
        <a href="{{ route('services.index') }}" @if(request()->routeIs('services.*')) aria-current="page" @endif>Layanan</a>
        @auth
            @if(auth()->user()->isAdmin())
                <a href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>Dashboard</a>
                <a href="{{ route('admin.bookings.index') }}" @if(request()->routeIs('admin.bookings.*')) aria-current="page" @endif>Booking</a>
                <a href="{{ route('admin.services.index') }}" @if(request()->routeIs('admin.services.*')) aria-current="page" @endif>Data layanan</a>
                <a href="{{ route('admin.payments.index') }}" @if(request()->routeIs('admin.payments.*')) aria-current="page" @endif>Pembayaran</a>
                <a href="{{ route('admin.health.index') }}" @if(request()->routeIs('admin.health.*')) aria-current="page" @endif>Health Alert</a>
                <a href="{{ route('admin.customers.index') }}" @if(request()->routeIs('admin.customers.*')) aria-current="page" @endif>Pelanggan</a>
                @can('manage-staff')<a href="{{ route('admin.staff.index') }}" @if(request()->routeIs('admin.staff.*')) aria-current="page" @endif>Pengelola</a>@endcan
            @else
                <a href="{{ route('customer.dashboard') }}" @if(request()->routeIs('customer.dashboard')) aria-current="page" @endif>Dashboard</a>
                <a href="{{ route('customer.pets.index') }}" @if(request()->routeIs('customer.pets.*')) aria-current="page" @endif>Data hewan</a>
                <a href="{{ route('customer.bookings.index') }}" @if(request()->routeIs('customer.bookings.*')) aria-current="page" @endif>Booking saya</a>
                <a href="{{ route('customer.history.index') }}" @if(request()->routeIs('customer.history.*')) aria-current="page" @endif>Riwayat layanan</a>
                <a href="{{ route('customer.notifications.index') }}" @if(request()->routeIs('customer.notifications.*')) aria-current="page" @endif>Notifikasi ({{ auth()->user()->unreadNotifications()->count() }})</a>
                <a href="{{ route('customer.reminders.index') }}" @if(request()->routeIs('customer.reminders.*')) aria-current="page" @endif>Pengingat</a>
            @endif
            <form method="post" action="{{ route('logout') }}">@csrf<button class="nav-logout">Keluar</button></form>
        @else
            <a href="{{ route('login') }}" @if(request()->routeIs('login', 'password.*')) aria-current="page" @endif>Masuk</a><a class="button button-small" href="{{ route('register') }}" @if(request()->routeIs('register')) aria-current="page" @endif>Daftar</a>
        @endauth
    </nav>
</div></header>
<main id="main-content" class="container page-content" tabindex="-1">
    @php
        $breadcrumbs = match (true) {
            request()->routeIs('services.index') => [['Beranda', route('home')], ['Layanan', null]],
            request()->routeIs('login') => [['Beranda', route('home')], ['Masuk', null]],
            request()->routeIs('register') => [['Beranda', route('home')], ['Daftar', null]],
            request()->routeIs('password.request') => [['Beranda', route('home')], ['Masuk', route('login')], ['Lupa kata sandi', null]],
            request()->routeIs('password.reset') => [['Beranda', route('home')], ['Masuk', route('login')], ['Atur kata sandi', null]],
            request()->routeIs('customer.dashboard') => [['Beranda', route('home')], ['Dashboard', null]],
            request()->routeIs('customer.pets.create') => [['Dashboard', route('customer.dashboard')], ['Data hewan', route('customer.pets.index')], ['Tambah hewan', null]],
            request()->routeIs('customer.pets.edit') => [['Dashboard', route('customer.dashboard')], ['Data hewan', route('customer.pets.index')], ['Ubah data', null]],
            request()->routeIs('customer.pets.index') => [['Dashboard', route('customer.dashboard')], ['Data hewan', null]],
            request()->routeIs('customer.bookings.create') => [['Dashboard', route('customer.dashboard')], ['Booking saya', route('customer.bookings.index')], ['Buat booking', null]],
            request()->routeIs('customer.bookings.show') => [['Dashboard', route('customer.dashboard')], ['Booking saya', route('customer.bookings.index')], ['Detail booking', null]],
            request()->routeIs('customer.bookings.index') => [['Dashboard', route('customer.dashboard')], ['Booking saya', null]],
            request()->routeIs('customer.history.index') => [['Dashboard', route('customer.dashboard')], ['Riwayat layanan', null]],
            request()->routeIs('customer.reminders.index') => [['Dashboard', route('customer.dashboard')], ['Pengingat', null]],
            request()->routeIs('admin.dashboard') => [['Beranda', route('home')], ['Dashboard admin', null]],
            request()->routeIs('admin.bookings.show') => [['Dashboard admin', route('admin.dashboard')], ['Booking', route('admin.bookings.index')], ['Detail booking', null]],
            request()->routeIs('admin.bookings.index') => [['Dashboard admin', route('admin.dashboard')], ['Booking', null]],
            request()->routeIs('admin.services.create') => [['Dashboard admin', route('admin.dashboard')], ['Layanan', route('admin.services.index')], ['Tambah layanan', null]],
            request()->routeIs('admin.services.edit') => [['Dashboard admin', route('admin.dashboard')], ['Layanan', route('admin.services.index')], ['Ubah layanan', null]],
            request()->routeIs('admin.services.index') => [['Dashboard admin', route('admin.dashboard')], ['Layanan', null]],
            request()->routeIs('admin.schedules.index') => [['Dashboard admin', route('admin.dashboard')], ['Jadwal', null]],
            request()->routeIs('admin.customers.show') => [['Dashboard admin', route('admin.dashboard')], ['Pelanggan', route('admin.customers.index')], ['Detail pelanggan', null]],
            request()->routeIs('admin.customers.index') => [['Dashboard admin', route('admin.dashboard')], ['Pelanggan', null]],
            request()->routeIs('admin.staff.index') => [['Dashboard admin', route('admin.dashboard')], ['Pengelola', null]],
            request()->routeIs('admin.health.index') => [['Dashboard admin', route('admin.dashboard')], ['Health Alert', null]],
            request()->routeIs('admin.payments.index') => [['Dashboard admin', route('admin.dashboard')], ['Pembayaran', null]],
            request()->routeIs('admin.bookings.archive') => [['Dashboard admin', route('admin.dashboard')], ['Booking', route('admin.bookings.index')], ['Arsip', null]],
            request()->routeIs('customer.notifications.index') => [['Dashboard', route('customer.dashboard')], ['Notifikasi', null]],
            request()->routeIs('customer.bookings.payment') => [['Dashboard', route('customer.dashboard')], ['Booking saya', route('customer.bookings.index')], ['Pembayaran', null]],
            default => [],
        };
    @endphp
    @if($breadcrumbs)
        <nav class="breadcrumbs" aria-label="Breadcrumb">
            @foreach($breadcrumbs as [$label, $url])
                @if(!$loop->first)<span class="breadcrumb-separator" aria-hidden="true">/</span>@endif
                @if($url)<a href="{{ $url }}">{{ $label }}</a>@else<span aria-current="page">{{ $label }}</span>@endif
            @endforeach
        </nav>
    @endif
    @if(session('success'))<div class="flash flash-success" role="status">{{ session('success') }}</div>@endif
    @if(session('error'))<div class="flash flash-error" role="alert">{{ session('error') }}</div>@endif
    @if($errors->any())<div class="flash flash-error" role="alert"><strong>Periksa kembali data berikut:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @yield('content')
</main>
<footer class="footer"><div class="container footer-inner"><span>© {{ date('Y') }} PawCare</span><nav aria-label="Informasi PawCare" class="v7-footer-links"><a href="{{ route('info.show', 'faq') }}">FAQ</a><a href="{{ route('info.show', 'kontak') }}">Kontak</a><a href="{{ route('info.show', 'privasi') }}">Privasi</a><a href="{{ route('info.show', 'ketentuan') }}">Ketentuan</a></nav></div></footer>
<script src="{{ asset('js/v7-accessibility.js') }}?v=7.0.4" defer></script>
<script src="/js/v9.js?v={{ filemtime(public_path('js/v9.js')) }}" defer></script>
@stack('scripts')
</body></html>