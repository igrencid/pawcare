<?php

namespace App\Http\Controllers;

use App\Mail\BookingInvoiceMail;
use App\Models\Booking;
use App\Models\GroomingReminder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Midtrans\Config;
use Midtrans\Snap;

class PaymentController extends Controller
{
    public function checkout(Request $request, Booking $booking)
    {
        abort_unless($booking->user_id === $request->user()->id, 404);

        $booking->load(['service', 'pet', 'customer']);

        if (
            $booking->payment_method === 'pay_at_store'
            || $booking->payment_status === 'paid'
            || in_array($booking->payment_status, ['failed', 'expired'], true)
        ) {
            return view('customer.bookings.payment', [
                'booking' => $booking,
                'paymentError' => null,
            ]);
        }

        if (! $booking->payment_snap_token) {
            try {
                $this->createSnapToken($booking);
            } catch (\Throwable $exception) {
                Log::error('Gagal membuat transaksi Midtrans.', [
                    'booking_id' => $booking->id,
                    'message' => $exception->getMessage(),
                ]);

                $booking->update([
                    'payment_status' => 'failed',
                    'status' => 'cancelled',
                ]);

                return view('customer.bookings.payment', [
                    'booking' => $booking->fresh()->load(['service', 'pet']),
                    'paymentError' => 'Pembayaran gagal dibuat. Silakan buat booking baru.',
                ]);
            }
        }

        return view('customer.bookings.payment', [
            'booking' => $booking->fresh()->load(['service', 'pet']),
            'paymentError' => null,
        ]);
    }

    private function createSnapToken(Booking $booking): void
    {
        if ($booking->payment_method !== 'midtrans') {
            throw new \RuntimeException('Metode pembayaran online tidak valid.');
        }

        $serverKey = config('midtrans.server_key');

        if (! $serverKey) {
            throw new \RuntimeException('Server Key Midtrans belum diatur.');
        }

        Config::$serverKey = $serverKey;
        Config::$isProduction = filter_var(
            config('midtrans.is_production', false),
            FILTER_VALIDATE_BOOLEAN
        );
        Config::$isSanitized = true;

        $orderId = 'PC-' . $booking->id . '-' . Str::upper(Str::random(8));

        $booking->update([
            'payment_order_id' => $orderId,
        ]);

        $amount = (int) round((float) $booking->total_price);

        $params = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $amount,
            ],
            'customer_details' => [
                'first_name' => $booking->customer->name,
                'email' => $booking->customer->email,
                'phone' => $booking->customer->phone ?: '',
            ],
            'item_details' => [[
                'id' => (string) $booking->service_id,
                'price' => $amount,
                'quantity' => 1,
                'name' => substr($booking->service->name, 0, 50),
            ]],
        ];

        $token = Snap::getSnapToken($params);

        $booking->update([
            'payment_snap_token' => $token,
        ]);
    }

    public function notification(Request $request)
    {
        $data = $request->all();

        foreach (['order_id', 'status_code', 'gross_amount', 'signature_key'] as $field) {
            if (empty($data[$field])) {
                return response('Invalid notification', 400);
            }
        }

        /*
         * Signature Midtrans dibuat memakai Server Key.
         */
        $serverKey = config('midtrans.server_key');

        if (! $serverKey) {
            Log::error('Server Key Midtrans belum dikonfigurasi.');
            return response('Midtrans Server Key is not configured', 500);
        }

        $expectedSignature = hash(
            'sha512',
            $data['order_id']
                . $data['status_code']
                . $data['gross_amount']
                . $serverKey
        );

        if (! hash_equals($expectedSignature, (string) $data['signature_key'])) {
            Log::warning('Signature webhook Midtrans tidak valid.', [
                'order_id' => $data['order_id'],
            ]);

            return response('Invalid signature', 403);
        }

        $booking = Booking::where('payment_order_id', $data['order_id'])->first();

        if (! $booking) {
            return response('Booking not found', 404);
        }

        if (abs((float) $booking->total_price - (float) $data['gross_amount']) > 0.01) {
            Log::warning('Jumlah pembayaran Midtrans tidak sesuai booking.', [
                'booking_id' => $booking->id,
                'gross_amount' => $data['gross_amount'],
            ]);

            return response('Amount mismatch', 422);
        }

        $shouldSendInvoice = false;

        $bookingId = DB::transaction(function () use (
            $booking,
            $data,
            &$shouldSendInvoice
        ) {
            $locked = Booking::whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            $transactionStatus = (string) ($data['transaction_status'] ?? '');
            $fraudStatus = strtolower((string) ($data['fraud_status'] ?? ''));

            $paymentSucceeded = $transactionStatus === 'settlement'
                || ($transactionStatus === 'capture' && $fraudStatus === 'accept');

            if ($paymentSucceeded) {
                $locked->update([
                    'payment_status' => 'paid',
                    'paid_at' => $locked->paid_at ?? now(),
                    'status' => $locked->status === 'pending'
                        ? 'confirmed'
                        : $locked->status,
                ]);

                $locked->loadMissing('service');

                if ($locked->service->type === 'grooming') {
                    GroomingReminder::where('pet_id', $locked->pet_id)
                        ->whereNull('sent_at')
                        ->whereNull('cancelled_at')
                        ->where('due_at', '>=', now())
                        ->update(['cancelled_at' => now()]);
                }

                /*
                 * Tandai "sending" sebelum menghubungi Resend.
                 * Webhook duplikat tidak akan mengirim invoice kedua kali
                 * saat statusnya sudah "sending" atau "sent".
                 */
                if (! in_array($locked->invoice_email_status, ['sending', 'sent'], true)) {
                    $locked->update([
                        'invoice_email_status' => 'sending',
                    ]);

                    $shouldSendInvoice = true;
                }

                return $locked->id;
            }

            /*
             * Jangan biarkan notifikasi lama menurunkan status pembayaran
             * yang sudah lunas.
             */
            if ($locked->payment_status === 'paid') {
                return $locked->id;
            }

            if ($transactionStatus === 'pending') {
                $locked->update([
                    'payment_status' => 'pending',
                ]);

                return $locked->id;
            }

            if (
                in_array($transactionStatus, ['deny', 'cancel', 'expire', 'failure'], true)
                || ($transactionStatus === 'capture' && $fraudStatus === 'deny')
            ) {
                $locked->update([
                    'payment_status' => $transactionStatus === 'expire'
                        ? 'expired'
                        : 'failed',
                    'status' => $locked->status === 'pending'
                        ? 'cancelled'
                        : $locked->status,
                ]);
            }

            if (in_array($transactionStatus, ['refund', 'partial_refund'], true)) {
                $locked->update([
                    'payment_status' => 'refunded',
                ]);
            }

            return $locked->id;
        }, 3);

        /*
         * Kirim email setelah transaksi pembayaran tersimpan.
         * Jika Resend gagal, pembayaran tetap lunas dan booking tetap
         * terkonfirmasi. Status email dicatat sebagai "failed".
         */
        if ($shouldSendInvoice) {
            try {
                $invoiceBooking = Booking::with([
                    'customer',
                    'pet',
                    'service',
                ])->findOrFail($bookingId);

                Mail::to($invoiceBooking->customer->email)
                    ->send(new BookingInvoiceMail($invoiceBooking));

                Booking::whereKey($bookingId)->update([
                    'invoice_email_status' => 'sent',
                    'invoice_email_sent_at' => now(),
                ]);
            } catch (\Throwable $exception) {
                Booking::whereKey($bookingId)->update([
                    'invoice_email_status' => 'failed',
                ]);

                Log::error('Pembayaran berhasil, tetapi email invoice gagal dikirim.', [
                    'booking_id' => $bookingId,
                    'message' => $exception->getMessage(),
                ]);
            }
        }

        return response('OK', 200);
    }
}