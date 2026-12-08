<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>{{ $invoiceNumber }}</title>

<style>
@page {
    margin: 38px 42px;
}

* {
    box-sizing: border-box;
}

body {
    font-family: "DejaVu Sans", sans-serif;
    font-size: 10px;
    color: #203b31;
    line-height: 1.65;
    margin: 0;
}

table {
    width: 100%;
    border-collapse: collapse;
}

td {
    vertical-align: top;
}

.header {
    padding-bottom: 22px;
    border-bottom: 3px solid #265f4d;
}

.brand {
    color: #265f4d;
    font-size: 27px;
    font-weight: bold;
    line-height: 1.2;
}

.muted {
    color: #68786f;
    font-size: 9px;
}

.invoice-title {
    font-size: 25px;
    font-weight: bold;
    line-height: 1.3;
}

.right {
    text-align: right;
}

.status {
    display: inline-block;
    padding: 5px 10px;
    background: #e9f3ec;
    color: #265f4d;
    font-size: 9px;
    font-weight: bold;
}

.identity {
    margin-top: 24px;
    margin-bottom: 28px;
}

.identity td {
    width: 50%;
}

.label {
    font-size: 9px;
    color: #68786f;
    margin-bottom: 4px;
}

.customer {
    font-size: 13px;
    font-weight: bold;
}

.section-title {
    font-size: 13px;
    font-weight: bold;
    margin-bottom: 12px;
}

.items th {
    padding: 12px 10px;
    background: #265f4d;
    color: white;
    font-size: 9px;
    text-align: left;
}

.items td {
    padding: 16px 10px;
    border-bottom: 1px solid #dce5df;
    font-size: 10px;
}

.items th.right,
.items td.right {
    text-align: right;
}

.totals {
    margin-top: 20px;
}

.totals td {
    padding: 7px 0;
}

.total-card {
    margin-top: 18px;
    padding: 18px;
    background: #edf5ef;
    border: 1px solid #d5e3da;
}

.total-amount {
    font-size: 23px;
    font-weight: bold;
    color: #265f4d;
}

.payment-info {
    margin-top: 25px;
    padding-top: 18px;
    border-top: 1px solid #dce5df;
}

.footer {
    margin-top: 32px;
    padding-top: 14px;
    border-top: 1px solid #dce5df;
    color: #68786f;
    text-align: center;
    font-size: 9px;
}
</style>
</head>
<body>

<table class="header">
    <tr>
        <td>
            <div class="brand">PawCare</div>
            <div>Pet Hotel &amp; Grooming</div>
            <div class="muted">www.pawcare.web.id</div>
        </td>

        <td class="right">
            <div class="invoice-title">INVOICE</div>
            <div>{{ $invoiceNumber }}</div>
            <span class="status">{{ $paymentLabel }}</span>
        </td>
    </tr>
</table>

<table class="identity">
    <tr>
        <td>
            <div class="label">Ditagihkan kepada</div>
            <div class="customer">{{ $customerName }}</div>
            <div>{{ $booking->customer?->email }}</div>
            <div>Hewan: {{ $petName }}</div>
        </td>

        <td class="right">
            <div class="label">Nomor reservasi</div>
            <strong>{{ $bookingCode }}</strong>
            <div class="label">Pembayaran tercatat</div>
            <div>
                {{ $booking->paid_at
                    ->copy()
                    ->timezone('Asia/Jakarta')
                    ->format('d/m/Y H:i') }} WIB
            </div>
        </td>
    </tr>
</table>

<div class="section-title">Rincian pembayaran</div>

<table class="items">
    <thead>
        <tr>
            <th width="46%">Layanan</th>
            <th width="14%">Jumlah</th>
            <th width="20%" class="right">Tarif</th>
            <th width="20%" class="right">Subtotal</th>
        </tr>
    </thead>

    <tbody>
        <tr>
            <td>
                <strong>{{ $serviceName }}</strong>
                <div class="muted">
                    {{ $booking->schedule_label }}
                </div>
            </td>

            <td>{{ $quantity }} {{ $unit }}</td>

            <td class="right">
                Rp{{ number_format($unitPrice, 0, ',', '.') }}
            </td>

            <td class="right">
                Rp{{ number_format($total, 0, ',', '.') }}
            </td>
        </tr>
    </tbody>
</table>

<table class="totals">
    <tr>
        <td width="54%"></td>
        <td>Total pembayaran awal</td>
        <td class="right">
            Rp{{ number_format($total, 0, ',', '.') }}
        </td>
    </tr>

    @if($refund > 0)
        <tr>
            <td></td>
            <td>Refund tercatat</td>
            <td class="right">
                Rp{{ number_format($refund, 0, ',', '.') }}
            </td>
        </tr>
    @endif

    @if($booking->payment_status !== 'paid')
        <tr>
            <td></td>
            <td>Nilai bersih tercatat</td>
            <td class="right">
                @if($refundKnown)
                    Rp{{ number_format($net, 0, ',', '.') }}
                @else
                    Perlu rekonsiliasi
                @endif
            </td>
        </tr>
    @endif
</table>

<div class="total-card">
    <div>Total pembayaran awal</div>
    <div class="total-amount">
        Rp{{ number_format($total, 0, ',', '.') }}
    </div>
</div>

<div class="payment-info">
    <div class="section-title">Informasi pembayaran</div>

    <table>
        <tr>
            <td width="38%">Metode pembayaran</td>
            <td>{{ $paymentMethod }}</td>
        </tr>

        <tr>
            <td>Status pembayaran</td>
            <td>{{ $paymentLabel }}</td>
        </tr>

        @if($booking->payment_order_id)
            <tr>
                <td>Referensi transaksi</td>
                <td>{{ $booking->payment_order_id }}</td>
            </tr>
        @endif
    </table>

    @if(!$refundKnown)
        <p>
            Informasi nominal refund belum lengkap.
            Hubungi pengelola untuk rekonsiliasi transaksi.
        </p>
    @endif

    <p class="muted">
        Dokumen ini merupakan bukti pembayaran elektronik
        berdasarkan catatan transaksi PawCare.
    </p>
</div>

<div class="footer">
    Terima kasih telah mempercayakan perawatan hewan
    Anda kepada PawCare.
    <br>
    Dokumen diterbitkan secara elektronik.
    <br>
    www.pawcare.web.id
</div>

</body>
</html>
