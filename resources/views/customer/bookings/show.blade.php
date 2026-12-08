@extends('layouts.app')

@section('title', 'Detail booking PC-' . str_pad($booking->id, 5, '0', STR_PAD_LEFT))

@section('content')
@include('customer.bookings.refund-intake')

@if($booking->estimated_finish_at && ($booking->service->type!=='grooming' || $booking->hasPackageCapability('grooming_estimate')) && !in_array($booking->status,['cancelled','rejected','completed']))
<div class="flash">Estimasi selesai: {{ $booking->estimated_finish_at->format('d/m/Y H:i') }} WIB. Waktu aktual dapat berubah.</div>
@endif

@php
    $statusStyles = [
        'pending' => 'booking-detail-status-pending',
        'confirmed' => 'booking-detail-status-confirmed',
        'checked_in' => 'booking-detail-status-active',
        'in_progress' => 'booking-detail-status-active',
        'completed' => 'booking-detail-status-done',
        'cancelled' => 'booking-detail-status-cancelled',
        'rejected' => 'booking-detail-status-cancelled',
    ];
    $isHotel = $booking->service->type === 'pet_hotel';
    $steps = $isHotel
        ? [
            ['key' => 'pending', 'title' => 'Menunggu konfirmasi', 'description' => 'Booking sedang menunggu pemeriksaan.'],
            ['key' => 'confirmed', 'title' => 'Dikonfirmasi', 'description' => 'Reservasi telah dikonfirmasi.'],
            ['key' => 'checked_in', 'title' => $booking->isDayCare() ? 'Sedang dititipkan' : 'Sedang menginap', 'description' => 'Hewan sudah diterima oleh petugas.'],
            ['key' => 'completed', 'title' => 'Selesai', 'description' => 'Masa penitipan sudah selesai.'],
        ]
        : [
            ['key' => 'pending', 'title' => 'Menunggu konfirmasi', 'description' => 'Booking sedang menunggu pemeriksaan.'],
            ['key' => 'confirmed', 'title' => 'Dikonfirmasi', 'description' => 'Slot tersedia dan jadwal sudah diamankan otomatis.'],
            ['key' => 'in_progress', 'title' => 'Sedang diproses', 'description' => 'Layanan grooming sedang berlangsung.'],
            ['key' => 'completed', 'title' => 'Selesai', 'description' => 'Layanan grooming sudah selesai.'],
        ];
    $currentStep = collect($steps)->search(fn ($step) => $step['key'] === $booking->status);
    $currentStep = $currentStep === false ? -1 : $currentStep;
    $nights = $isHotel && $booking->check_in && $booking->check_out
        ? max(1, $booking->check_in->diffInDays($booking->check_out))
        : 1;
    $unitLabel = $booking->isDayCare() ? '1 sesi' : ($isHotel ? $nights . ' malam' : '1 layanan');
    $totalPrice = (float) $booking->total_price;
    $scheduleLabel = $booking->schedule_label;
@endphp

<div class="booking-detail">
    <header class="booking-detail-head">
        <div>
            <span class="booking-detail-eyebrow">Detail reservasi</span>
            <div class="booking-detail-title">
                <h1>PC-{{ str_pad($booking->id, 5, '0', STR_PAD_LEFT) }}</h1>
                <span class="booking-detail-status {{ $statusStyles[$booking->status] ?? 'booking-detail-status-pending' }}">{{ $booking->status_label }}</span>
            </div>
            <p>Dibuat {{ $booking->created_at->format('d M Y, H:i') }} untuk {{ $booking->pet->name }}</p>
        </div>
        <a class="button button-quiet" href="{{ route('customer.bookings.index') }}">Kembali ke reservasi saya</a>
    </header>

    @include('invoices.actions', ['invoiceRoute' => 'customer.bookings.invoice'])


@if(in_array($booking->status, ['cancelled', 'rejected'], true))
        <div class="booking-detail-alert">Booking ini {{ $booking->status === 'cancelled' ? 'sudah dibatalkan' : 'tidak dapat diproses' }}. Jadwalnya tidak lagi berlaku.</div>

@endif


    @if($booking->ready_for_pickup_at && in_array($booking->status,['checked_in','in_progress'],true))
<section class="panel v7-next v7-pickup" role="status"><h2>Hewan siap dijemput</h2><p>Petugas menandai siap dijemput pada {{ $booking->ready_for_pickup_at->format('d M Y, H:i') }} WIB. Layanan masih aktif sampai serah terima selesai.</p>@if($booking->payment_status !== 'paid')<p><strong>Pembayaran belum lunas.</strong> Selesaikan pembayaran sesuai metode yang dipilih.</p>@endif</section>
@endif
<div class="booking-detail-grid">
        <div class="booking-detail-main">

@if($booking->status !== 'cancelled' && $booking->status !== 'rejected')
                <section class="booking-detail-card">
                    <h2>Progres reservasi</h2>
                    <ol class="booking-detail-steps">

@foreach($steps as $index => $step)
                            <li class="booking-detail-step {{ $index < $currentStep ? 'is-done' : '' }} {{ $index === $currentStep ? 'is-current' : '' }}">
                                <span class="booking-detail-dot">

@if($index < $currentStep)
                                        <span aria-hidden="true">&#10003;</span>

@else
                                        {{ $index + 1 }}

@endif

                                </span>
                                <span class="booking-detail-step-copy">
                                    <strong>{{ $step['title'] }}</strong>
                                    <small>{{ $step['description'] }}</small>
                                </span>
                            </li>

@endforeach
                    </ol>
                </section>

@endif


            <section class="booking-detail-card">
                <h2>Informasi layanan</h2>
                <dl class="booking-detail-info">
                    <div><dt>Layanan</dt><dd>{{ $booking->service->name }}</dd></div>
                    <div><dt>Hewan</dt><dd>{{ $booking->pet->name }} <span>{{ $booking->pet->species }}</span></dd></div>
                    <div><dt>Jadwal</dt><dd>{{ $scheduleLabel }}</dd></div>
                    <div><dt>Durasi</dt><dd>{{ $unitLabel }}</dd></div>

@if($booking->customer_note)
                        <div class="booking-detail-wide"><dt>Catatan untuk pengelola</dt><dd>{{ $booking->customer_note }}</dd></div>

@endif


@if($booking->admin_note)
                        <div class="booking-detail-wide"><dt>Catatan dari pengelola</dt><dd>{{ $booking->admin_note }}</dd></div>

@endif

                </dl>
            </section>

@if($booking->package_snapshot)
<section class="booking-detail-card v184-benefits-card">
    @include('partials.v184-booking-benefits', ['snapshot' => $booking->package_snapshot])
</section>
@endif
@include('partials.v17-health-summary')

            <section class="booking-detail-card">
                <h2>Pembaruan perawatan</h2>

@if(!$isHotel)
                    <div class="booking-detail-empty">Pembaruan monitoring tersedia untuk booking pet hotel.</div>

@elseif($booking->monitoringUpdates->isEmpty())
                    <div class="booking-detail-empty">Belum ada pembaruan. Kabar dari tim akan muncul di sini selama hewan menginap.</div>

@else
                    <div class="booking-detail-updates">

@foreach($booking->monitoringUpdates as $update)
                            <article class="booking-detail-update">
                                <time>{{ $update->recorded_at->format('d M, H:i') }}</time>
                                <div>
                                    <strong>{{ $update->condition }}</strong>
                                        @include('components.health-observation', ['update'=>$update])

@if($update->activity)<p>{{ $update->activity }}</p>
@endif


@if($update->meal_time)<small>Waktu makan {{ $update->meal_time->format('H:i') }}</small>
@endif


@if($update->photo_path)<a href="{{ route('monitoring.photo', $update) }}" target="_blank" rel="noopener"><img class="v9-monitor-photo" src="{{ route('monitoring.photo',$update) }}" alt="Dokumentasi monitoring" loading="lazy">Lihat foto</a>
@endif

                                </div>
                            </article>

@endforeach
                    </div>

@endif

            </section>
        </div>

        <aside class="booking-detail-aside">
            <section class="booking-detail-card booking-detail-price">
                <h2>Rincian tarif</h2>
                <div class="booking-detail-price-row"><span>{{ $booking->service->name }}</span><span>{{ $unitLabel }}</span></div>
                <div class="booking-detail-total"><span>Total booking</span><strong>Rp {{ number_format($totalPrice, 0, ',', '.') }}</strong></div>
                <p>Metode: {{ $booking->payment_method === 'pay_at_store' ? 'Bayar di toko' : 'Midtrans' }}</p>
                <p>Status pembayaran: <strong>{{ ['paid'=>'Lunas','unpaid'=>'Belum dibayar','pending'=>'Menunggu pembayaran','failed'=>'Gagal','expired'=>'Kedaluwarsa','refunded'=>'Dikembalikan','partially_refunded'=>'Dikembalikan sebagian'][$booking->payment_status] ?? $booking->payment_status }}</strong></p>

@if(!in_array($booking->status,['cancelled','rejected'],true) && $booking->payment_method === 'midtrans' && $booking->payment_status === 'pending')
                    <a class="button" href="{{ route('customer.bookings.payment',$booking) }}">Lanjutkan pembayaran</a>

@endif

            </section>


@if(!in_array($booking->payment_status,['paid','partially_refunded'],true) && $booking->canBeCancelledByCustomer())
                <section class="booking-detail-card">
                    <h2>Aksi</h2>
                    <form method="post" action="{{ route('customer.bookings.cancel', $booking) }}" onsubmit="return confirm('Batalkan booking PC-{{ str_pad($booking->id, 5, '0', STR_PAD_LEFT) }}?')">
                        @csrf
                        @method('PATCH')
                        <label>Alasan pembatalan (opsional)<textarea name="reason" maxlength="500"></textarea></label><button class="button button-danger-quiet booking-detail-cancel">Batalkan booking</button>
                    </form>
                </section>

@endif

        </aside>
    </div>
</div>
@include('components.v9-booking-timeline')
@include('customer.bookings.v9-actions')
@endsection
