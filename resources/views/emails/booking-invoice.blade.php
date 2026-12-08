<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice PawCare</title>
    <link rel="stylesheet" href="{{ asset('css/v19-workflow-ui.css') }}">
</head>
<body style="margin:0;padding:10px;background:#f4f7f5;font-family:Arial,sans-serif;color:#243b32">
    @php
        $bookingCode = 'PC-' . str_pad((string) $booking->id, 5, '0', STR_PAD_LEFT);

        $paidAt = $booking->paid_at
            ? \Illuminate\Support\Carbon::parse($booking->paid_at)
                ->timezone(config('app.timezone'))
                ->translatedFormat('d F Y, H:i')
            : '—';

        $paymentMethod = match ($booking->payment_method) {
            'midtrans' => 'Midtrans',
            'pay_at_store' => 'Bayar langsung di toko',
            default => $booking->payment_method ?: '—',
        };
    @endphp

    <div style="max-width:640px;margin:0 auto;background:#fff;border:1px solid #dce7e0;border-radius:12px;overflow:hidden">
        <div style="padding:24px;background:#285f4d;color:#fff">
            <div style="font-size:22px;font-weight:bold">PawCare</div>
            <div style="margin-top:6px;font-size:14px">Pet Hotel &amp; Grooming</div>
        </div>

        <div style="padding:20px">
            <div style="display:inline-block;padding:7px 11px;background:#e7f5ed;border-radius:20px;color:#285f4d;font-size:13px;font-weight:bold">
                PEMBAYARAN BERHASIL
            </div>

            <h1 style="margin:20px 0 6px;font-size:25px">Invoice pembayaran</h1>
            <p style="margin:0 0 24px;color:#66756d">
                Terima kasih. Pembayaran booking PawCare sudah kami terima.
            </p>

            <table style="width:100%;border-collapse:collapse;font-size:14px">
                <tr>
                    <td style="padding:10px 0;color:#66756d">Nomor invoice</td>
                    <td style="padding:10px 0;text-align:right;font-weight:bold">{{ $invoiceNumber }}</td>
                </tr>
                <tr>
                    <td style="padding:10px 0;color:#66756d">Kode booking</td>
                    <td style="padding:10px 0;text-align:right">{{ $bookingCode }}</td>
                </tr>
                <tr>
                    <td style="padding:10px 0;color:#66756d">Pelanggan</td>
                    <td style="padding:10px 0;text-align:right">{{ $booking->customer->name }}</td>
                </tr>
                <tr>
                    <td style="padding:10px 0;color:#66756d">Email</td>
                    <td style="padding:10px 0;text-align:right">{{ $booking->customer->email }}</td>
                </tr>
                <tr>
                    <td style="padding:10px 0;color:#66756d">Hewan</td>
                    <td style="padding:10px 0;text-align:right">{{ $booking->pet->name }}</td>
                </tr>
                <tr>
                    <td style="padding:10px 0;color:#66756d">Layanan</td>
                    <td style="padding:10px 0;text-align:right">{{ $booking->service->name }}</td>
                </tr>
                <tr>
                    <td style="padding:10px 0;color:#66756d">Waktu pembayaran</td>
                    <td style="padding:10px 0;text-align:right">{{ $paidAt }}</td>
                </tr>
                <tr>
                    <td style="padding:10px 0;color:#66756d">Metode pembayaran</td>
                    <td style="padding:10px 0;text-align:right">{{ $paymentMethod }}</td>
                </tr>
                <tr>
                    <td style="padding:15px 0;border-top:1px solid #dce7e0;font-size:16px;font-weight:bold">Total dibayar</td>
                    <td style="padding:15px 0;border-top:1px solid #dce7e0;text-align:right;font-size:16px;font-weight:bold">
                        Rp {{ number_format((float) $booking->total_price, 0, ',', '.') }}
                    </td>
                </tr>
            </table>

            <p style="margin:24px 0 0;color:#66756d;font-size:13px;line-height:1.6">
                Invoice PDF terlampir pada email ini. Anda juga dapat mengunduh invoice melalui detail reservasi PawCare. Jika ada pertanyaan tentang booking,
                hubungi pengelola PawCare.
            </p>
        </div>
    </div>
</body>
</html>
