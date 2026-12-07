@php
    $moduleLinks = [];
    if (request()->routeIs('admin.bookings.*', 'admin.operations.calendar')) {
        $moduleLinks = [['admin.bookings.index', ['admin.bookings.index','admin.bookings.show'], 'Daftar reservasi'], ['admin.operations.calendar', ['admin.operations.calendar'], 'Agenda'], ['admin.bookings.archive', ['admin.bookings.archive'], 'Arsip']];
    } elseif (request()->routeIs('admin.services.*','admin.facilities.*')) {
        $moduleLinks = [['admin.services.index', ['admin.services.*'], 'Paket layanan']];
        if (auth()->user()->can('manage-staff')) $moduleLinks[] = ['admin.facilities.index', ['admin.facilities.*'], 'Master fasilitas'];
    } elseif (request()->routeIs('admin.business.*','admin.operations.audit') && auth()->user()->can('manage-staff')) {
        $moduleLinks = [['admin.business.index', ['admin.business.*'], 'Pengaturan bisnis'], ['admin.operations.audit', ['admin.operations.audit'], 'Riwayat perubahan']];
    }
@endphp
@if(count($moduleLinks) > 1)
<nav class="v17-module-nav" aria-label="Navigasi modul">
    @foreach($moduleLinks as [$routeName,$patterns,$label])
        <a href="{{ route($routeName) }}" @if(request()->routeIs(...$patterns)) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
@endif
