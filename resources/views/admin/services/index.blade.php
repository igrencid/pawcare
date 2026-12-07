@extends('layouts.app')

@section('title', 'Kelola layanan')

@section('content')
<style>
    .services-page{max-width:1180px;margin:0 auto;padding:24px 0 48px;color:#1f3a30}
    .services-head{display:flex;justify-content:space-between;align-items:center;gap:16px;margin-bottom:22px}
    .services-head h1{margin:0 0 6px;font-size:30px}
    .services-head p{margin:0;color:#6b7a72}
    .services-panel{background:#fff;border:1px solid #e8ece9;border-radius:18px;padding:22px}
    .services-alert{padding:13px 16px;margin-bottom:16px;border-radius:10px}
    .services-alert.success{background:#e7f5ed;color:#1f684b}
    .services-alert.error{background:#fff0ed;color:#a43c2b}
    .services-table-wrap{overflow-x:auto}
    .services-table{width:100%;min-width:850px;border-collapse:collapse}
    .services-table th,.services-table td{padding:13px 11px;text-align:left;border-bottom:1px solid #e8ece9;vertical-align:middle}
    .services-table th{font-size:13px;color:#53645a}
    .services-muted{color:#6b7a72;font-size:13px}
    .services-status{display:inline-block;padding:5px 9px;border-radius:999px;font-size:12px;font-weight:700}
    .services-status.active{background:#e7f5ed;color:#1f684b}
    .services-status.inactive{background:#f1f2f1;color:#68736c}
    .services-actions{display:flex;align-items:center;gap:12px}
    .services-link{color:#2b7355;font-weight:700;text-decoration:none}
    .services-link:hover{text-decoration:underline}
    .services-delete{background:none;border:0;padding:0;color:#a3423a;font:inherit;font-weight:700;cursor:pointer}
    .services-delete:hover{text-decoration:underline}
    .services-button{display:inline-block;padding:10px 14px;border:0;border-radius:10px;background:#2b7355;color:#fff;font:inherit;font-weight:700;text-decoration:none;cursor:pointer}
    .services-empty{text-align:center;padding:28px;color:#6b7a72}
    @media(max-width:700px){.services-page{padding-top:12px}.services-head{align-items:flex-start;flex-direction:column}.services-panel{padding:15px}}
</style>

<div class="services-page">
    <header class="services-head">
        <div>
            <h1>Kelola layanan</h1>
            <p>Atur paket, fasilitas, tarif dan status katalog. Kapasitas paket penitipan dan batas operasional bersama berlaku saat booking.</p>
        </div>
        <a class="services-button" href="{{ route('admin.services.create') }}">＋ Tambah paket</a>
    </header>

    @can('manage-staff')<p><a class="button button-quiet" href="{{ route('admin.facilities.index') }}">Master fasilitas</a></p>@endcan
    <form method="get" class="panel v7-filter" aria-label="Filter layanan">
        <label>Cari paket<input type="search" name="q" maxlength="120" value="{{ request('q') }}" placeholder="Nama paket"></label>
        <label>Jenis<select name="type"><option value="">Semua jenis</option><option value="pet_hotel" @selected(request('type')==='pet_hotel')>Pet Hotel / Day Care</option><option value="grooming" @selected(request('type')==='grooming')>Grooming</option></select></label>
        <label>Status<select name="state"><option value="">Semua status</option><option value="active" @selected(request('state')==='active')>Aktif</option><option value="inactive" @selected(request('state')==='inactive')>Nonaktif</option></select></label>
        <button class="button" type="submit">Terapkan</button><a class="text-link" href="{{ route('admin.services.index') }}">Reset</a>
    </form>
    <section class="services-panel">
        @if ($services->isEmpty())
            <div class="services-empty">Belum ada layanan.</div>
        @else
            <div class="services-table-wrap" role="region" aria-label="Daftar paket layanan" tabindex="0">
                <table class="services-table">
                    <colgroup><col><col><col><col><col><col><col></colgroup>
                    <thead>
                        <tr>
                            <th>Layanan</th>
                            <th>Jenis</th>
                            <th>Tarif</th>
                            <th>Kapasitas bersama</th>
                            <th>Pemakaian</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($services as $service)
                            <tr>
                                <td>
                                    <strong>{{ $service->name }}</strong>
                                    @if ($service->description)
                                        <div class="services-muted">{{ $service->description }}</div>
                                    @endif
                                </td>
                                <td>{{ $service->type_label }}</td>
                                <td><span class="v12-money">Rp {{ number_format($service->price, 0, ',', '.') }}</span><br><small>{{ $service->unit_label }}</small></td>
                                <td>{{ $service->type === 'grooming' ? config('booking.groomers') : $service->capacity }}<br><small>{{ $service->allowed_species ?? 'Semua jenis' }}</small></td>
                                <td>
                                    {{ $service->bookings_count }} booking<br>
                                    <span class="services-muted">{{ $service->schedules_count }} jadwal lama</span>
                                </td>
                                <td>
                                    <span class="services-status {{ $service->is_active ? 'active' : 'inactive' }}">
                                        {{ $service->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td>
                                    <div class="services-actions">
                                        <a class="services-link" href="{{ route('admin.services.edit', $service) }}">Ubah</a>

                                        <button
                                            type="button"
                                            class="services-delete"
                                            data-delete
                                            data-name="{{ $service->name }}"
                                            data-bookings="{{ $service->bookings_count }}"
                                            data-jadwal="{{ $service->schedules_count }}"
                                            data-active="{{ $service->is_active ? '1' : '0' }}"
                                            data-delete-url="{{ route('admin.services.destroy', $service) }}"
                                            data-deactivate-url="{{ route('admin.services.deactivate', $service) }}"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="margin-top:18px">{{ $services->links() }}</div>
        @endif
    </section>
</div>

@include('admin.services._delete-modal')
@endsection
