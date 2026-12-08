<?php

namespace App\Services;

use App\Models\Booking;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class InvoiceService
{
    public function available(Booking $booking): bool
    {
        return $booking->paid_at !== null
            && in_array(
                $booking->payment_status,
                ['paid', 'partially_refunded', 'refunded'],
                true
            );
    }

    public function number(Booking $booking): string
    {
        return 'INV-PC-'.str_pad(
            (string) $booking->id,
            5,
            '0',
            STR_PAD_LEFT
        );
    }

    public function data(Booking $booking): array
    {
        abort_unless($this->available($booking), 404);

        $booking->loadMissing(['customer', 'pet', 'service']);

        $refund = 0;

        if (
            Schema::hasTable('refund_transactions')
            && Schema::hasTable('refund_requests')
        ) {
            $refund = DB::table('refund_transactions')
                ->join(
                    'refund_requests',
                    'refund_requests.id',
                    '=',
                    'refund_transactions.refund_request_id'
                )
                ->where('refund_requests.booking_id', $booking->id)
                ->sum('refund_transactions.amount');
        }

        $refundKnown = $booking->payment_status === 'paid'
            || (float) $refund > 0;

        $total = (float) $booking->total_price;

        $quantity = $booking->check_in
            && $booking->check_out
            && !$booking->isDayCare()
                ? max(1, (int) $booking->check_in
                    ->diffInDays($booking->check_out))
                : 1;

        $unit = $booking->isDayCare()
            ? 'sesi'
            : ($quantity > 1 || (
                $booking->check_in && $booking->check_out
            ) ? 'malam' : 'layanan');

        return [
            'booking' => $booking,
            'invoiceNumber' => $this->number($booking),
            'bookingCode' => 'PC-'.str_pad(
                (string) $booking->id,
                5,
                '0',
                STR_PAD_LEFT
            ),
            'customerName' => $booking->customer?->name
                ?? 'Pelanggan PawCare',
            'serviceName' => $booking->package_snapshot['name']
                ?? $booking->service?->name
                ?? 'Layanan PawCare',
            'petName' => $booking->pet?->name ?? '-',
            'quantity' => $quantity,
            'unit' => $unit,
            'unitPrice' => $total / $quantity,
            'total' => $total,
            'refund' => (float) $refund,
            'refundKnown' => $refundKnown,
            'net' => max(0, $total - (float) $refund),
            'paymentMethod' => match ($booking->payment_method) {
                'midtrans' => 'Midtrans',
                'pay_at_store' => 'Bayar di toko',
                default => 'Metode lainnya',
            },
            'paymentLabel' => match ($booking->payment_status) {
                'paid' => 'LUNAS',
                'refunded' => 'REFUND PENUH',
                'partially_refunded' => 'REFUND SEBAGIAN',
                default => 'PERLU PEMERIKSAAN',
            },
        ];
    }

    public function pdf(Booking $booking): string
    {
        $data = $this->data($booking);

        $options = new Options();

        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('isJavascriptEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $options->set('tempDir', sys_get_temp_dir());
        $options->set('fontCache', sys_get_temp_dir());

        $pdf = new Dompdf($options);

        $pdf->loadHtml(
            view('invoices.payment', $data)->render(),
            'UTF-8'
        );

        $pdf->setPaper('A4', 'portrait');
        $pdf->render();

        return $pdf->output();
    }
}
