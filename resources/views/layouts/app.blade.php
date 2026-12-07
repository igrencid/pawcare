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
    <link rel="stylesheet" href="/css/v10.css?v={{ filemtime(public_path('css/v10.css')) }}">
    <link rel="stylesheet" href="/css/v11.css?v={{ filemtime(public_path('css/v11.css')) }}">
    <link rel="stylesheet" href="/css/v12.css?v={{ filemtime(public_path('css/v12.css')) }}">
    <link rel="stylesheet" href="/css/v13.css?v={{ filemtime(public_path('css/v13.css')) }}">
    <link rel="stylesheet" href="/css/v14.css?v={{ filemtime(public_path('css/v14.css')) }}">
    <link rel="stylesheet" href="/css/v15.css?v={{ filemtime(public_path('css/v15.css')) }}">
    <noscript><style>.v10-shell .v10-navigation{display:flex!important;position:static!important;flex-direction:column!important;width:100%!important;max-height:none!important}.v10-shell.v7-portal .nav-wrap{flex-wrap:wrap!important}.v10-shell.v7-portal .page-content{margin:0 auto!important;width:calc(100% - 32px)!important}.v10-shell.v7-portal .footer{margin:0!important}.v10-menu-toggle,.v11-desktop-toggle{display:none!important}</style></noscript>
</head>
@php
    $v11SignedIn = auth()->check();
    $v10Portal = $v11SignedIn && (request()->routeIs('admin.*', 'customer.*') || (request()->routeIs('home') && auth()->user()->role === 'customer'));
    $v10Admin = $v10Portal && auth()->user()->isAdmin();
    $v10Unread = $v10Portal && !$v10Admin ? auth()->user()->unreadNotifications()->count() : 0;
    $v10Groups = $v10Admin ? [
        'Operasional' => [['admin.dashboard','admin.dashboard','grid','Dashboard'],['admin.bookings.index','admin.bookings.*','calendar','Reservasi'],['admin.health.index','admin.health.*','eye','Kondisi hewan'],['admin.payments.index','admin.payments.*','wallet','Pembayaran']],
        'Manajemen' => [['admin.services.index','admin.services.*','layers','Layanan'],['admin.operations.calendar','admin.operations.calendar','calendar','Agenda'],['admin.customers.index','admin.customers.*','user','Pelanggan'],['admin.reports','admin.reports','chart','Laporan']],
    ] : [
        'Akun pelanggan' => [['customer.dashboard','customer.dashboard','grid','Dashboard'],['customer.bookings.index','customer.bookings.*','calendar','Reservasi saya'],['customer.pets.index','customer.pets.*','paw','Hewan saya'],['customer.reminders.index','customer.reminders.*','clock','Pengingat'],['customer.notifications.index','customer.notifications.*','bell','Notifikasi'],['customer.history.index','customer.history.*','refresh','Riwayat layanan']],
    ];
@endphp
<body class="{{ $v10Portal ? ($v10Admin ? 'admin-shell v7-portal' : 'customer-shell v7-portal') : '' }} v10-shell v11-shell v12-shell v14-shell" data-workspace="{{ $v10Admin ? 'admin' : 'customer' }}">
<a class="v7-skip" href="#main-content">Lewati ke konten</a>
<header class="topbar v10-topbar"><div class="container nav-wrap">
    @if($v10Portal)
        <button class="v11-desktop-toggle" type="button" aria-controls="primary-navigation" aria-expanded="true" aria-label="Ubah tampilan sidebar" title="Ubah tampilan sidebar"><x-v7-icon name="menu"/><span class="v11-toggle-label">Sidebar</span></button>
    @endif
    <a class="brand" href="{{ route('home') }}"><img class="brand-mark" src="{{ asset('images/pawcare-mark.svg') }}" alt=""><span>PawCare<small>Pet Hotel & Grooming</small></span></a>
    <button class="menu-button v10-menu-toggle" type="button" aria-controls="primary-navigation" aria-expanded="false" aria-label="Buka menu"><x-v7-icon name="menu"/><span>Menu</span></button>
    @if($v10Portal)
        <div class="v10-top-actions v11-top-actions">
            @if(!$v10Admin)
                <a class="v11-top-link" href="{{ route('customer.dashboard') }}">Ringkasan</a>
                <a class="v11-top-link" href="{{ route('customer.bookings.index') }}">Reservasi</a>
                <a class="v11-bell" href="{{ route('customer.notifications.index') }}" aria-label="Notifikasi: {{ $v10Unread }} belum dibaca"><x-v7-icon name="bell"/>@if($v10Unread)<span>{{ $v10Unread }}</span>@endif</a>
            @endif
            <a class="v11-top-link" href="{{ route('services.index') }}">Layanan</a>
            <span class="v10-user"><x-v7-icon name="user"/><span>{{ auth()->user()->name }}</span></span>
        </div>
    @endif
    <nav class="nav-links v10-navigation {{ $v10Portal ? 'v10-sidebar' : 'v10-public-nav' }}" id="primary-navigation" aria-label="Navigasi utama">
        @if($v10Portal)
            @foreach($v10Groups as $group => $items)
                <div class="v10-nav-group"><p class="v10-nav-label">{{ $group }}</p>
                @foreach($items as [$name,$pattern,$icon,$label])
                    <a href="{{ route($name) }}" aria-label="{{ $label }}" title="{{ $label }}" @if(request()->routeIs($pattern) || ($name === 'customer.dashboard' && request()->routeIs('home'))) aria-current="page" @endif><x-v7-icon :name="$icon"/><span>{{ $label }}</span>@if($name === 'customer.notifications.index' && $v10Unread)<span class="v10-unread">{{ $v10Unread }}</span>@endif</a>
                @endforeach</div>
            @endforeach
            @if($v10Admin) @can('manage-staff')
                <div class="v10-nav-group"><p class="v10-nav-label">Pengaturan</p><a href="{{ route('admin.staff.index') }}" aria-label="Pengelola" title="Pengelola" @if(request()->routeIs('admin.staff.*')) aria-current="page" @endif><x-v7-icon name="staff"/><span>Pengelola</span></a><a href="{{ route('admin.business.index') }}" aria-label="Pengaturan bisnis" title="Pengaturan bisnis" @if(request()->routeIs('admin.business.*')) aria-current="page" @endif><x-v7-icon name="settings"/><span>Bisnis</span></a><a href="{{ route('admin.facilities.index') }}" title="Fasilitas" aria-label="Fasilitas" @if(request()->routeIs('admin.facilities.*')) aria-current="page" @endif><x-v7-icon name="layers"/><span>Fasilitas</span></a><a href="{{ route('admin.operations.audit') }}" title="Audit bisnis" aria-label="Audit bisnis" @if(request()->routeIs('admin.operations.audit')) aria-current="page" @endif><x-v7-icon name="settings"/><span>Audit bisnis</span></a></div>
            @endcan @endif
            <div class="v10-nav-group v10-nav-bottom"><a href="{{ route('services.index') }}" aria-label="Katalog layanan" title="Katalog layanan" @if(request()->routeIs('services.*')) aria-current="page" @endif><x-v7-icon name="layers"/><span>Katalog layanan</span></a><form method="post" action="{{ route('logout') }}">@csrf<button class="nav-logout" type="submit" aria-label="Keluar" title="Keluar"><x-v7-icon name="logout"/><span>Keluar</span></button></form></div>
        @else
            <a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif>Beranda</a><a href="{{ route('services.index') }}" aria-label="Katalog layanan" title="Katalog layanan" @if(request()->routeIs('services.*')) aria-current="page" @endif>Layanan</a>@if($v11SignedIn)
                <a class="button button-small" href="{{ auth()->user()->isAdmin() ? route('admin.dashboard') : route('customer.dashboard') }}">Buka dashboard</a>
                <form method="post" action="{{ route('logout') }}">@csrf<button class="nav-logout" type="submit">Keluar</button></form>
            @else
                <a href="{{ route('login') }}" @if(request()->routeIs('login','password.*')) aria-current="page" @endif>Masuk</a><a class="button button-small" href="{{ route('register') }}">Daftar</a>
            @endif
        @endif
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
            request()->routeIs('customer.bookings.create') => [['Dashboard', route('customer.dashboard')], ['Reservasi saya', route('customer.bookings.index')], ['Buat reservasi', null]],
            request()->routeIs('customer.bookings.show') => [['Dashboard', route('customer.dashboard')], ['Reservasi saya', route('customer.bookings.index')], ['Detail reservasi', null]],
            request()->routeIs('customer.bookings.index') => [['Dashboard', route('customer.dashboard')], ['Reservasi saya', null]],
            request()->routeIs('customer.history.index') => [['Dashboard', route('customer.dashboard')], ['Riwayat layanan', null]],
            request()->routeIs('customer.reminders.index') => [['Dashboard', route('customer.dashboard')], ['Pengingat', null]],
            request()->routeIs('admin.facilities.*') => [['Dashboard admin', route('admin.dashboard')], ['Layanan',route('admin.services.index')], ['Master fasilitas',null]],
            request()->routeIs('admin.operations.calendar') => [['Dashboard admin', route('admin.dashboard')], ['Agenda',null]],
            request()->routeIs('admin.operations.audit') => [['Dashboard admin', route('admin.dashboard')], ['Audit bisnis',null]],
            request()->routeIs('admin.reports') => [['Dashboard admin', route('admin.dashboard')], ['Laporan', null]],
            request()->routeIs('admin.business.*') => [['Dashboard admin', route('admin.dashboard')], ['Pengaturan bisnis', null]],
            request()->routeIs('admin.dashboard') => [['Beranda', route('home')], ['Dashboard admin', null]],
            request()->routeIs('admin.bookings.show') => [['Dashboard admin', route('admin.dashboard')], ['Booking', route('admin.bookings.index')], ['Detail reservasi', null]],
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
            request()->routeIs('customer.bookings.payment') => [['Dashboard', route('customer.dashboard')], ['Reservasi saya', route('customer.bookings.index')], ['Pembayaran', null]],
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
    @if($errors->any())<div id="v10-validation-summary" class="flash flash-error" role="alert" tabindex="-1"><strong>Periksa kembali data berikut:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @yield('content')
</main>
<footer class="footer"><div class="container footer-inner"><span>© {{ date('Y') }} PawCare</span><nav aria-label="Informasi PawCare" class="v7-footer-links"><a href="{{ route('info.show', 'faq') }}">FAQ</a><a href="{{ route('info.show', 'kontak') }}">Kontak</a><a href="{{ route('info.show', 'privasi') }}">Privasi</a><a href="{{ route('info.show', 'ketentuan') }}">Ketentuan</a></nav></div></footer>
<script src="{{ asset('js/v7-accessibility.js') }}?v=7.0.4" defer></script>
<script src="/js/v10.js?v={{ filemtime(public_path('js/v10.js')) }}" defer></script>
<script src="/js/v11.js?v={{ filemtime(public_path('js/v11.js')) }}" defer></script>
<script src="/js/v9.js?v={{ filemtime(public_path('js/v9.js')) }}" defer></script>
<script src="/js/v14.js?v={{ filemtime(public_path('js/v14.js')) }}" defer></script>
@stack('scripts')
</body></html>