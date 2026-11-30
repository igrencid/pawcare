@extends('layouts.app')

@section('title', 'Dashboard pelanggan')

@section('content')
<section class="welcome-row">
    <div>
        <span class="eyebrow">Ruang pelanggan</span>
        <h1>Hai, {{ explode(' ', auth()->user()->name)[0] }} 👋</h1>
        <p>Kelola profil hewan dan pantau semua layanan PawCare dari sini.</p>
    </div>

    <a class="button" href="{{ route('customer.bookings.create') }}">
        + Buat booking
    </a>
</section>

<div class="stats-grid">
    <article class="stat-card">
        <span>Hewan terdaftar</span>
        <strong>{{ $pets->count() }}</strong>
        <a href="{{ route('customer.pets.index') }}">Kelola hewan →</a>
    </article>

    <article class="stat-card">
        <span>Booking tercatat</span>
        <strong>{{ auth()->user()->bookings()->count() }}</strong>
        <a href="{{ route('customer.bookings.index') }}">Lihat booking →</a>
    </article>

    <article class="stat-card">
        <span>Pengingat grooming</span>
        <strong>{{ $reminders->count() }}</strong>
        <a href="{{ route('customer.reminders.index') }}">Lihat pengingat →</a>
    </article>
</div>

<div class="content-grid">
    <section class="panel">
        <div class="panel-heading">
            <div>
                <span class="eyebrow">Profil hewan</span>
                <h2>Hewanmu</h2>
            </div>
            <a class="text-link" href="{{ route('customer.pets.create') }}">Tambah +</a>
        </div>

        @forelse ($pets as $pet)
            <div class="list-row">
                <div class="avatar">
                    {{ $pet->species === 'Kucing' ? '🐈' : '🐾' }}
                </div>
                <div class="grow">
                    <strong>{{ $pet->name }}</strong>
                    <span>
                        {{ $pet->species }}@if($pet->breed) · {{ $pet->breed }}@endif
                    </span>
                </div>
                <span class="muted">{{ $pet->bookings_count }} booking</span>
            </div>
        @empty
            <div class="empty-inline">
                <p>Belum ada data hewan. Tambahkan profil supaya proses booking lebih cepat.</p>
                <a class="button button-small" href="{{ route('customer.pets.create') }}">
                    Tambah hewan
                </a>
            </div>
        @endforelse
    </section>

    <section class="panel">
        <div class="panel-heading">
            <div>
                <span class="eyebrow">Perawatan berikutnya</span>
                <h2>Pengingat grooming</h2>
            </div>
            <a class="text-link" href="{{ route('customer.reminders.index') }}">Semua →</a>
        </div>

        @forelse ($reminders as $reminder)
            <div class="reminder-card">
                <div class="date-chip">
                    <strong>{{ $reminder->due_at->format('d') }}</strong>
                    <span>{{ $reminder->due_at->translatedFormat('M') }}</span>
                </div>
                <div>
                    <strong>{{ $reminder->pet->name }}</strong>
                    <span>Jadwal perawatan berikutnya</span>
                    <small>
                        Grooming terakhir
                        {{ $reminder->groomingHistory?->completed_at?->format('d M Y') ?? '—' }}
                    </small>
                </div>
            </div>
        @empty
            <div class="empty-inline">
                <p>
                    Belum ada pengingat terjadwal. Pengingat terbentuk setelah grooming
                    dicatat selesai oleh pengelola.
                </p>
            </div>
        @endforelse
    </section>
</div>

<section class="panel section-gap">
    <div class="panel-heading">
        <div>
            <span class="eyebrow">Aktivitas terbaru</span>
            <h2>Booking terakhir</h2>
        </div>
        <a class="text-link" href="{{ route('customer.bookings.index') }}">Lihat semua →</a>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Layanan</th>
                    <th>Hewan</th>
                    <th>Tanggal</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($bookings as $booking)
                    <tr>
                        <td>{{ $booking->service->name }}</td>
                        <td>{{ $booking->pet->name }}</td>
                        <td>
                            {{ $booking->service->type === 'pet_hotel'
                                ? $booking->check_in?->format('d M Y').' – '.$booking->check_out?->format('d M Y')
                                : $booking->scheduled_at?->format('d M Y H:i') }}
                        </td>
                        <td>
                            <span class="status status-{{ $booking->status }}">
                                {{ $booking->status_label }}
                            </span>
                        </td>
                        <td>
                            <a class="text-link" href="{{ route('customer.bookings.show', $booking) }}">
                                Detail
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="table-empty">
                            Belum ada booking. Pilih layanan untuk memulai.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection