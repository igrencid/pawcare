@extends('layouts.app')

@section('title', 'Kelola layanan')

@section('content')
@include('admin.services._table-styles')

<div class="services-page">
    <header class="services-head">
        <div>
            <h1>Kelola layanan</h1>
            <p>Atur paket, fasilitas, tarif dan status katalog. Kapasitas paket penitipan dan batas operasional bersama berlaku saat booking.</p>
        </div>
        <a class="services-button" href="{{ route('admin.services.create') }}">＋ Tambah paket</a>
    </header>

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
                            <th>Kapasitas</th>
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
                                    {{ $service->bookings_count }} reservasi<br>
                                    <span class="services-muted">{{ $service->active_facilities_count }} fasilitas aktif</span><br>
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
