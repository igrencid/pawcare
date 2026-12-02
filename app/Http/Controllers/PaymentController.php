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
            in_array($booking->status, ['cancelled','rejected'], true)
            || $booking->payment_method === 'pay_at_store'
            || in_array($booking->payment_status, ['paid','refunded','partially_refunded'], true)
            || in_array($booking->payment_status, ['failed', 'expired'], true)
        ) {
            return view('customer.bookings.payment', [
                'booking' => $booking,
                'paymentError' => null,
            ]);
        }

        if (! $booking->payment_snap_token) {
            // Persist a single order reference before contacting the provider.
            $claimed = DB::transaction(function () use ($booking) {
                $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
                if ($locked->payment_order_id || $locked->payment_snap_token || $locked->status !== 'pending' || $locked->payment_status !== 'pending') return false;
                $locked->update(['payment_order_id'=>'PC-'.$locked->id.'-'.Str::upper(Str::random(8))]);
                return true;
            }, 3);
            if ($claimed) {
                try {
                    $this->createSnapToken($booking->fresh()->load(['service','customer']));
                } catch (\Throwable $exception) {
                    // Uncertain provider outcome: keep the reference for reconciliation.
                    Log::error('Midtrans order requires reconciliation.', ['booking_id'=>$booking->id,'exception_class'=>get_class($exception)]);
                }
            }
            $booking->refresh();
            if (!$booking->payment_snap_token && $booking->payment_status === 'pending' && $booking->status === 'pending') {
                return view('customer.bookings.payment', ['booking'=>$booking->load(['service','pet']), 'paymentError'=>'Pembayaran sedang disiapkan atau perlu pemeriksaan petugas. Muat ulang halaman atau hubungi PawCare. Jangan membuat pembayaran kedua.']);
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

        $orderId = $booking->payment_order_id;
        if (!$orderId) throw new \RuntimeException('Order reference not reserved.');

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
         * Midtrans memakai Signature Secret Key untuk memverifikasi
         * signature_key notifikasi. Server Key tetap dipakai untuk Snap.
         */
        $signatureSecret = config('midtrans.signature_key');

        if (! $signatureSecret) {
            Log::error('Signature Secret Key Midtrans belum dikonfigurasi.');

            return response(
                'Midtrans Signature Secret Key is not configured',
                500
            );
        }

        $expectedSignature = hash(
            'sha512',
            $data['order_id']
                . $data['status_code']
                . $data['gross_amount']
                . $signatureSecret
        );

        if (! hash_equals($expectedSignature, (string) $data['signature_key'])) {
            Log::warning('Signature webhook Midtrans tidak valid.', [
                'order_id' => $data['order_id'],
            ]);

            return response('Invalid signature', 403);
        }

        $booking = Booking::withTrashed()->where('payment_order_id', $data['order_id'])->first();

        if (! $booking) {
            Log::warning('Booking untuk notifikasi Midtrans tidak ditemukan.', [
                'order_id' => $data['order_id'],
            ]);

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
            $locked = Booking::withTrashed()->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            $transactionStatus = (string) ($data['transaction_status'] ?? '');
            $fraudStatus = strtolower((string) ($data['fraud_status'] ?? ''));

            $paymentSucceeded = $transactionStatus === 'settlement'
                || ($transactionStatus === 'capture' && $fraudStatus === 'accept');

            if (in_array($transactionStatus, ['refund','partial_refund'], true)) {
                if ($locked->payment_status !== 'refunded') {
                    $locked->update(['payment_status'=>$transactionStatus === 'refund' ? 'refunded' : 'partially_refunded']);
                }
                return $locked->id;
            }
            // Never regress a refund to paid on a delayed settlement notification.
            if (in_array($locked->payment_status, ['refunded','partially_refunded'], true)) return $locked->id;

            if ($locked->trashed()) {
                // Preserve the financial outcome; never reopen an archived reservation.
                if ($paymentSucceeded) {
                    $locked->update(['payment_status'=>'paid','paid_at'=>$locked->paid_at ?? now()]);
                } elseif (!in_array($locked->payment_status,['paid','refunded'],true)) {
                    if ($transactionStatus === 'pending') $locked->update(['payment_status'=>'pending']);
                    elseif (in_array($transactionStatus,['deny','cancel','expire','failure'],true) || ($transactionStatus === 'capture' && $fraudStatus === 'deny')) $locked->update(['payment_status'=>$transactionStatus === 'expire' ? 'expired' : 'failed']);
                }
                Log::warning('Payment update for archived booking; review refund/settlement manually.', ['booking_id'=>$locked->id]);
                return $locked->id;
            }

            if ($paymentSucceeded) {
                $locked->update([
                    'payment_status' => 'paid',
                    'paid_at' => $locked->paid_at ?? now(),
                    'status' => $locked->status === 'pending'
                        ? 'confirmed'
                        : $locked->status,
                ]);

                $locked->loadMissing('service');

                if ($locked->service?->type === 'grooming') {
                    GroomingReminder::where('pet_id', $locked->pet_id)
                        ->whereNull('sent_at')
                        ->whereNull('cancelled_at')
                        ->where('due_at', '>=', now())
                        ->update([
                            'cancelled_at' => now(),
                        ]);
                }

                if (! in_array($locked->invoice_email_status, ['sending', 'sent'], true)) {
                    $locked->update([
                        'invoice_email_status' => 'sending',
                    ]);

                    $shouldSendInvoice = true;
                }

                return $locked->id;
            }

            // Abaikan notifikasi lama yang datang setelah pembayaran lunas.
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

            return $locked->id;
        }, 3);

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