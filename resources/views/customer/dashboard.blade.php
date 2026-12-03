@extends('layouts.app')

@section('title', 'Dashboard pelanggan')

@section('content')
@if(!auth()->user()->hasVerifiedEmail())<section class="v9-inline-notice v10-account-note"><div><strong>Verifikasi email akun</strong><p>Pastikan alamat email terdaftar dapat menerima pemberitahuan PawCare.</p></div><form method="post" action="{{ route('customer.verification.send') }}">@csrf<button class="button button-quiet">Kirim tautan verifikasi</button></form></section>@endif
<section class="welcome-row">
    <div>
        <span class="eyebrow">Ruang pelanggan</span>
        <h1>Hai, {{ explode(' ', auth()->user()->name)[0] }}</h1>
        <p>Kelola profil hewan dan pantau semua layanan PawCare dari sini.</p>
    </div>

    <a class="button" href="{{ route('customer.bookings.create') }}">
        + Buat booking
    </a>
</section>

@if($pets->isEmpty())
<div class="panel v7-next"><h2>Langkah pertama: tambahkan hewan</h2><p>Lengkapi profil agar layanan yang sesuai dapat dipilih.</p><a class="button" href="{{ route('customer.pets.create') }}">Tambah hewan</a></div>
@else
<div class="panel v7-next"><h2>Reservasi dan perawatan</h2><p>Periksa status pembayaran, jadwal kedatangan, dan pembaruan layanan dari detail booking.</p><a class="button button-quiet" href="{{ route('customer.bookings.index') }}">Buka booking saya</a></div>
@endif
@if($openAlerts > 0)
<section class="panel v7-next v7-alert-summary"><div><h2>Pembaruan kondisi hewan</h2><p>{{ $openAlerts }} laporan perhatian masih ditindaklanjuti petugas.</p></div><a class="button" href="{{ route('customer.notifications.index') }}">Lihat notifikasi</a></section>
@endif
@if($pickupBookings->isNotEmpty())
<section class="panel v7-next"><span class="eyebrow">Penjemputan</span><h2>Hewan siap dijemput</h2><p>Hubungi petugas untuk serah terima dan selesaikan pembayaran jika belum lunas.</p>
@foreach($pickupBookings as $booking)<a class="list-row list-link" href="{{ route('customer.bookings.show',$booking) }}"><div class="grow"><strong>{{ $booking->pet->name }} · {{ $booking->service->name }}</strong><span>{{ $booking->ready_for_pickup_at->format('d M Y H:i') }} WIB</span></div><span class="text-link">Detail</span></a>@endforeach
</section>
@endif
<section class="panel section-gap">
    <div class="panel-heading">
        <div>
            <span class="eyebrow">Aktivitas terbaru</span>
            <h2>Reservasi terbaru</h2>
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
                            {{ $booking->schedule_label }}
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
<div class="stats-grid">
    <article class="stat-card">
        <span>Hewan terdaftar</span>
        <strong>{{ $petCount }}</strong>
        <a href="{{ route('customer.pets.index') }}">Kelola hewan →</a>
    </article>

    <article class="stat-card">
        <span>Booking tercatat</span>
        <strong>{{ $bookingCount }}</strong>
        <a href="{{ route('customer.bookings.index') }}">Lihat booking →</a>
    </article>

    <article class="stat-card">
        <span>Pengingat grooming</span>
        <strong>{{ $reminderCount }}</strong>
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
                    <x-v7-icon name="paw"/>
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

<section class="panel v9-ops"><h2>Pengingat pribadi berikutnya</h2>@forelse($personalUpcoming as $r)<p><strong>{{ $r->title }}</strong> · {{ \Illuminate\Support\Carbon::parse($r->due_at)->format('d M Y H:i') }} WIB</p>@empty<p>Belum ada pengingat pribadi aktif.</p>@endforelse<a class="button button-quiet" href="{{ route('customer.reminders.index') }}#pengingat-pribadi">Kelola pengingat</a></section>
@endsection