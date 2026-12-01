@extends('layouts.app')

@section('title', 'Pembayaran booking')

@section('content')
<section class="panel" style="max-width:680px;margin:32px auto;padding:28px">
    <span class="eyebrow">Pembayaran PawCare</span>

    <h1>Booking PC-{{ str_pad($booking->id, 5, '0', STR_PAD_LEFT) }}</h1>

    <p>{{ $booking->service->name }} untuk {{ $booking->pet->name }}</p>

    <p>
        Total:
        <strong>
            Rp {{ number_format((float) $booking->total_price, 0, ',', '.') }}
        </strong>
    </p>

    @if($paymentError)
        <p role="alert">{{ $paymentError }}</p>
    @elseif(in_array($booking->status, ['cancelled','rejected'], true))
        <p>Booking tidak aktif. @if($booking->payment_status === 'paid')Hubungi pengelola untuk pengembalian dana.@endif</p>
    @elseif($booking->payment_status === 'paid')
        <p>Pembayaran berhasil. Booking sudah dikonfirmasi.</p>
    @elseif($booking->payment_method === 'pay_at_store')
        <p>
            Booking tercatat. Silakan bayar langsung di toko PawCare.
            Pengelola akan menandai pembayaran setelah menerima uang.
        </p>
    @elseif(in_array($booking->payment_status, ['failed', 'expired'], true))
        <p>Pembayaran gagal atau kedaluwarsa. Silakan buat booking baru.</p>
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
</section>
@endsection
