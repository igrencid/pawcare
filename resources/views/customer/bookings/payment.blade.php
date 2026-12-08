@extends('layouts.app')
@section('title', 'Pembayaran booking')
@section('content')
<link rel="stylesheet" href="{{ asset('css/booking-v3.css') }}?v=3.1">
<link rel="stylesheet" href="{{ asset('css/payment-v18.css') }}?v={{ filemtime(public_path('css/payment-v18.css')) }}">
@php
    $deadline = $paymentDeadline ?? null;
    $inactive = in_array($booking->status,['cancelled','rejected'],true);
    $online = $booking->payment_method === 'midtrans';
    $canPay = !$paymentError && !$inactive && $online && $booking->status === 'pending' && $booking->payment_status === 'pending' && $booking->payment_snap_token;
    $canCheck = $online && $booking->payment_order_id && in_array($booking->payment_status,['pending','failed','expired'],true);
    $statusLabel = ['paid'=>'Lunas','unpaid'=>'Belum dibayar','pending'=>'Menunggu pembayaran','failed'=>'Gagal','expired'=>'Kedaluwarsa','refunded'=>'Dikembalikan','partially_refunded'=>'Dikembalikan sebagian'][$booking->payment_status] ?? $booking->payment_status;
@endphp
<div class="pc-reservation pp-page">
<div class="pp-grid">
<div class="pp-main">
<header class="pp-hero">
    <div class="pp-heading">
        <a class="pp-back"
           href="{{ route('customer.bookings.index') }}">
            Kembali ke reservasi
        </a>

        <h1>Selesaikan pembayaran</h1>
        <p>Periksa rincian reservasi sebelum melanjutkan.</p>
    </div>

    <nav class="pp-progress" aria-label="Tahapan reservasi">
        <span class="pp-step is-done">
            <b>1</b> Reservasi
        </span>

        <span class="pp-step-line"></span>

        <span class="pp-step {{ $booking->payment_status === 'paid' ? 'is-done' : 'is-current' }}">
            <b>2</b> Pembayaran
        </span>

        <span class="pp-step-line"></span>

        <span class="pp-step {{ $booking->payment_status === 'paid' ? 'is-done' : '' }}">
            <b>3</b> Selesai
        </span>
    </nav>
</header>
<section class="pc-panel pp-panel">
<div class="pp-booking"><span class="pp-icon"><x-v7-icon name="calendar"/></span><div><h2>Booking PC-{{ str_pad($booking->id,5,'0',STR_PAD_LEFT) }}</h2><p>{{ $booking->service->name }} untuk {{ $booking->pet->name }}</p></div><span class="pp-status" data-status="{{ $booking->payment_status }}">{{ $statusLabel }}</span></div>
@if($paymentError)
    <p class="flash flash-error" role="alert">{{ $paymentError }}</p>
@elseif($inactive)
    <p>Booking tidak aktif. @if($booking->payment_status === 'paid')Hubungi pengelola untuk pengembalian dana.@endif</p>
@elseif(in_array($booking->payment_status,['refunded','partially_refunded'],true))
    <p>Pengembalian dana tercatat. Hubungi petugas untuk rincian.</p>
@elseif($booking->payment_status === 'paid')
    <p class="flash flash-success" role="status">Pembayaran terverifikasi. Status booking: {{ $booking->status_label }}.</p>
@elseif(!$online)
    <p>Booking tercatat. Silakan bayar langsung di toko PawCare. Pengelola akan menandai pembayaran setelah menerima uang.</p>
@elseif(in_array($booking->payment_status,['failed','expired'],true))
    <p>Pembayaran gagal atau kedaluwarsa. Hubungi petugas jika dana sudah terpotong.</p>
@elseif($canPay)
    <div class="pp-deadline" id="pp-deadline"
    @if($deadline)
        data-deadline="{{ $deadline->timestamp }}"
        data-now="{{ now()->timestamp }}"
    @endif
>
    <div class="pp-amount">
        <span>Total pembayaran</span>
        <strong>
            Rp{{ number_format((float)$booking->total_price,0,',','.') }}
        </strong>
        <small>
            Reservasi PC-{{ str_pad($booking->id,5,'0',STR_PAD_LEFT) }}
        </small>
    </div>

    <div class="pp-timer">
        <div class="pp-timer-title">
            <x-v7-icon name="clock"/>
            <strong>Batas pembayaran</strong>
        </div>

        <div class="pp-time">
            <strong id="pp-countdown">{{ $deadline ? '--:--:--' : 'Belum dimulai' }}</strong>

            <small>
                {{ $deadline ? 'Jam : menit : detik' : 'Menunggu metode pembayaran' }}
            </small>
        </div>

        <p id="pp-deadline-note">
            {{ $deadline
                ? 'Selesaikan transaksi sebelum batas waktu.'
                : 'Pilih metode pembayaran melalui Midtrans untuk mengetahui batas waktu transaksi.' }}
        </p>

        @if($deadline)
            <div class="pp-date">
                Bayar sebelum
                <strong>{{ $deadline->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</strong>
            </div>
        @endif
    </div>
</div>

<div class="pp-method">
    <span class="pp-method-icon">
        <x-v7-icon name="wallet"/>
    </span>

    <div>
        <strong>Midtrans</strong>
        <p>Pilih metode pembayaran pada halaman berikutnya.</p>
    </div>
</div>
<form id="pp-consent-form" action="{{ route('customer.bookings.payment.authorize',$booking) }}" method="post">
      @csrf
      <label class="pp-consent"><input type="checkbox" name="consent" id="pp-consent" value="1" required autocomplete="off"><span>Saya telah memeriksa dan menyetujui rincian pembayaran reservasi ini.</span></label>
      <div class="pp-actions"><button type="submit" class="button" id="pay-button" disabled><x-v7-icon name="wallet"/> <span>Bayar sekarang</span></button><a class="pp-secondary" href="{{ route('customer.bookings.index') }}">Kembali ke booking saya</a></div>
      <p id="pp-feedback" class="pp-feedback" role="status" hidden></p>
      <p class="pp-help">Pembayaran diproses melalui Midtrans. Periksa status transaksi sebelum membayar kembali.</p>
    </form>
    <noscript><p>Aktifkan JavaScript untuk melanjutkan pembayaran.</p></noscript>
    <script src="{{ filter_var(config('midtrans.is_production'),FILTER_VALIDATE_BOOLEAN) ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" data-client-key="{{ config('midtrans.client_key') }}" defer></script>
    <script src="{{ asset('js/payment-v18.js') }}?v={{ filemtime(public_path('js/payment-v18.js')) }}" defer></script>
@else
    <p>Pembayaran belum tersedia. Hubungi petugas.</p>
@endif
@if(!$canPay)<a class="text-link" href="{{ route('customer.bookings.index') }}">Kembali ke booking saya</a>@endif
</section>
</div>
<aside class="pp-aside">
<section class="pc-panel pp-summary"><h2><x-v7-icon name="calendar"/> Ringkasan reservasi</h2><dl>
<div><dt>Layanan</dt><dd>{{ $booking->service->name }}</dd></div><div><dt>Hewan</dt><dd>{{ $booking->pet->name }}</dd></div><div><dt>Jadwal</dt><dd>{{ $booking->schedule_label }}</dd></div>
@if($booking->check_in && $booking->check_out && !$booking->isDayCare())<div><dt>Durasi</dt><dd>{{ (int)$booking->check_in->diffInDays($booking->check_out) }} malam</dd></div>@endif
@if($booking->estimated_finish_at && ($booking->service->type!=='grooming' || $booking->hasPackageCapability('grooming_estimate')))<div><dt>Estimasi selesai</dt><dd>{{ $booking->estimated_finish_at->format('H:i') }} WIB</dd></div>@endif
<div><dt>Metode pembayaran</dt><dd>{{ $online ? 'Midtrans' : 'Bayar di toko' }}</dd></div><div><dt>Status pembayaran</dt><dd>{{ $statusLabel }}</dd></div></dl>
<div class="pp-total"><span>Total pembayaran</span><strong>Rp{{ number_format((float)$booking->total_price,0,',','.') }}</strong></div><a class="text-link" href="{{ route('customer.bookings.show',$booking) }}">Lihat detail booking</a></section>
@if($canCheck)<section class="pc-panel pp-after"><h2><x-v7-icon name="refresh"/> Informasi pembayaran</h2><ul><li>Status diperbarui setelah pembayaran diverifikasi oleh Midtrans.</li><li>Reservasi dikonfirmasi setelah pembayaran berhasil dan booking masih aktif.</li><li>Jika status belum berubah, periksa status tanpa membayar ulang.</li></ul><form action="{{ route('customer.bookings.payment.status',$booking) }}" method="post">@csrf<button class="pp-secondary" type="submit"><x-v7-icon name="refresh"/> Cek status</button></form></section>@endif
</aside></div></div>
@endsection
