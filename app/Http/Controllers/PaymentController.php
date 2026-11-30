<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\GroomingReminder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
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
        ) {
            return view('customer.bookings.payment', [
                'booking' => $booking,
                'paymentError' => null,
            ]);
        }

        if (in_array($booking->payment_status, ['failed', 'expired'], true)) {
            return view('customer.bookings.payment', [
                'booking' => $booking,
                'paymentError' => 'Pembayaran ini gagal atau kedaluwarsa. Silakan buat booking baru.',
            ]);
        }

        if ($booking->payment_method !== 'midtrans') {
            return view('customer.bookings.payment', [
                'booking' => $booking,
                'paymentError' => 'Metode pembayaran booking ini tidak valid.',
            ]);
        }

        if (! $booking->payment_snap_token) {
            try {
                $this->createSnapToken($booking);
            } catch (\Throwable $exception) {
                Log::error('Gagal membuat transaksi Midtrans.', [
                    'booking_id' => $booking->id,
                    'exception' => $exception::class,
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
            throw new \RuntimeException('Metode pembayaran online bukan Midtrans.');
        }

        $serverKey = config('midtrans.server_key');
        $clientKey = config('midtrans.client_key');

        if (! $serverKey || ! $clientKey) {
            throw new \RuntimeException('MIDTRANS_SERVER_KEY atau MIDTRANS_CLIENT_KEY belum diatur.');
        }

        $amount = (int) round((float) $booking->total_price);

        if ($amount < 1) {
            throw new \RuntimeException('Jumlah pembayaran harus lebih dari nol.');
        }

        Config::$serverKey = $serverKey;
        Config::$clientKey = $clientKey;
        Config::$isProduction = filter_var(
            config('midtrans.is_production', false),
            FILTER_VALIDATE_BOOLEAN
        );
        Config::$isSanitized = true;

        $booking->loadMissing(['service', 'pet', 'customer']);

        $orderId = 'PC-' . $booking->id . '-' . Str::upper(Str::random(8));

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

        // Tanpa enabled_payments, Snap menampilkan metode pembayaran
        // yang tersedia pada akun Midtrans.
        $token = Snap::getSnapToken($params);

        $booking->update([
            'payment_order_id' => $orderId,
            'payment_snap_token' => $token,
            'payment_status' => 'pending',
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

        $signatureSecret = config('midtrans.signature_key');

        if (! $signatureSecret) {
            Log::error('MIDTRANS_SIGNATURE_KEY belum diatur.');
            return response('Signature Secret Key is not configured', 500);
        }

        $expectedSignature = hash(
            'sha512',
            $data['order_id']
                . $data['status_code']
                . $data['gross_amount']
                . $signatureSecret
        );

        if (! hash_equals($expectedSignature, (string) $data['signature_key'])) {
            return response('Invalid signature', 403);
        }

        $booking = Booking::where('payment_order_id', $data['order_id'])->first();

        if (! $booking) {
            return response('Booking not found', 404);
        }

        $expectedAmount = (int) round((float) $booking->total_price);
        $receivedAmount = (int) round((float) $data['gross_amount']);

        if ($expectedAmount !== $receivedAmount) {
            return response('Amount mismatch', 422);
        }

        DB::transaction(function () use ($booking, $data) {
            $locked = Booking::whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            $transactionStatus = (string) ($data['transaction_status'] ?? '');
            $fraudStatus = strtolower((string) ($data['fraud_status'] ?? ''));

            if (
                in_array($transactionStatus, ['settlement', 'capture'], true)
                && $fraudStatus !== 'deny'
            ) {
                $locked->update([
                    'payment_status' => 'paid',
                    'paid_at' => $locked->paid_at ?? now(),
                    'status' => $locked->status === 'pending'
                        ? 'confirmed'
                        : $locked->status,
                ]);

                $locked->loadMissing('service');

                if ($locked->service->type === 'grooming') {
                    GroomingReminder::query()
                        ->where('pet_id', $locked->pet_id)
                        ->whereNull('sent_at')
                        ->whereNull('cancelled_at')
                        ->where('due_at', '>=', now())
                        ->get()
                        ->each(fn (GroomingReminder $reminder) =>
                            $reminder->update(['cancelled_at' => now()])
                        );
                }

                return;
            }

            if ($locked->payment_status === 'paid') {
                return;
            }

            if ($transactionStatus === 'pending') {
                $locked->update(['payment_status' => 'pending']);
                return;
            }

            if (in_array($transactionStatus, ['deny', 'cancel', 'expire', 'failure'], true)) {
                $locked->update([
                    'payment_status' => $transactionStatus === 'expire'
                        ? 'expired'
                        : 'failed',
                    'status' => $locked->status === 'pending'
                        ? 'cancelled'
                        : $locked->status,
                ]);

                return;
            }

            if (in_array($transactionStatus, ['refund', 'partial_refund'], true)) {
                $locked->update(['payment_status' => 'refunded']);
            }
        });

        return response('OK', 200);
    }
}