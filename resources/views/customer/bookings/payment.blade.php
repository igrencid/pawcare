@extends('layouts.app')

@section('title', 'Pembayaran booking')

@section('content')
<link rel="stylesheet" href="/css/booking-v3.css?v=3.1">
<div class="pc-reservation">
<header class="pc-heading"><span class="eyebrow">Reservasi PawCare</span><h1>Pembayaran booking</h1><p>Periksa rincian reservasi dan selesaikan pembayaran.</p></header>
<div class="pc-layout"><section class="pc-panel">
    <span class="eyebrow">Pembayaran PawCare</span>

    <h2>Booking PC-{{ str_pad($booking->id, 5, '0', STR_PAD_LEFT) }}</h2>

    <p>{{ $booking->service->name }} untuk {{ $booking->pet->name }}</p>

    @if($paymentError)
        <p class="flash flash-error" role="alert">{{ $paymentError }}</p>
    @elseif(in_array($booking->status, ['cancelled','rejected'], true))
        <p>Booking tidak aktif. @if($booking->payment_status === 'paid')Hubungi pengelola untuk pengembalian dana.@endif</p>
    @elseif(in_array($booking->payment_status,['refunded','partially_refunded'],true))
        <p>Pengembalian dana tercatat. Hubungi petugas untuk rincian.</p>
    @elseif($booking->payment_status === 'paid')
        <p class="flash flash-success" role="status">Pembayaran terverifikasi. Status booking: {{ $booking->status_label }}.</p>
    @elseif($booking->payment_method === 'pay_at_store')
        <p>
            Booking tercatat. Silakan bayar langsung di toko PawCare.
            Pengelola akan menandai pembayaran setelah menerima uang.
        </p>
    @elseif(in_array($booking->payment_status, ['failed', 'expired'], true))
        <p>Pembayaran gagal atau kedaluwarsa. Hubungi petugas jika dana sudah terpotong.</p>
    @elseif(!$booking->payment_snap_token)
        <p>Pembayaran belum tersedia. Hubungi petugas.</p>
    @else
        <p>Lanjutkan pembayaran melalui Midtrans.</p>

        <button class="button" id="pay-button" type="button">
            Bayar sekarang
        </button>

        <script
            src="{{ config('midtrans.is_production')
                ? 'https://app.midtrans.com/snap/snap.js'
                : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
            data-client-key="{{ config('midtrans.client_key') }}">
        </script>

        <script>
            document.getElementById('pay-button').addEventListener('click', function () {
                if (!window.snap) { alert('Layanan pembayaran belum dapat dimuat. Muat ulang halaman.'); return; }
                snap.pay(@json($booking->payment_snap_token), {
                    onSuccess: function () {
                        window.location.reload();
                    },
                    onPending: function () {
                        window.location.reload();
                    },
                    onError: function () {
                        alert('Pembayaran gagal diproses. Coba lagi.');
                    }
                });
            });
        </script>
    @endif

    <p style="margin-top:22px">
        <a class="text-link" href="{{ route('customer.bookings.index') }}">
            Kembali ke booking saya
        </a>
    </p>
</section><aside class="pc-panel pc-summary"><span class="pc-kicker">RINGKASAN RESERVASI</span><h2>Rincian pembayaran</h2><dl><div><dt>Layanan</dt><dd>{{ $booking->service->name }}</dd></div><div><dt>Hewan</dt><dd>{{ $booking->pet->name }}</dd></div><div><dt>Jadwal</dt><dd>{{ $booking->schedule_label }}</dd></div>@if($booking->estimated_finish_at)<div><dt>Estimasi selesai</dt><dd>{{ $booking->estimated_finish_at->format('H:i') }} WIB</dd></div>@endif<div><dt>Status pembayaran</dt><dd>{{ ['paid'=>'Lunas','unpaid'=>'Belum dibayar','pending'=>'Menunggu pembayaran','failed'=>'Gagal','expired'=>'Kedaluwarsa','refunded'=>'Dikembalikan','partially_refunded'=>'Dikembalikan sebagian'][$booking->payment_status] ?? $booking->payment_status }}</dd></div></dl><div class="pc-total"><small>Total booking</small><strong>Rp{{ number_format((float)$booking->total_price,0,',','.') }}</strong></div><a class="text-link" href="{{ route('customer.bookings.show',$booking) }}">Lihat detail booking</a></aside></div></div>
@endsection
