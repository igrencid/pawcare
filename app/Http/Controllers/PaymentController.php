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
        $serverKey = config('midtrans.server_key');

        if (! $serverKey || ! config('midtrans.client_key')) {
            throw new \RuntimeException('Key Sandbox Midtrans belum diatur.');
        }

        $channels = [
            'ewallet' => ['gopay', 'ovo', 'dana', 'shopeepay'],
            'qris' => ['other_qris', 'gopay', 'shopeepay'],
            'bank_transfer' => [
                'bca_va',
                'bni_va',
                'bri_va',
                'permata_va',
                'echannel',
            ],
        ];

        if (! isset($channels[$booking->payment_method])) {
            throw new \RuntimeException('Metode pembayaran tidak valid.');
        }

        Config::$serverKey = $serverKey;
        Config::$isProduction = (bool) config('midtrans.is_production');
        Config::$isSanitized = true;

        $orderId = 'PC-' . $booking->id . '-' . Str::upper(Str::random(8));
        $booking->update(['payment_order_id' => $orderId]);

        $amount = (int) round((float) $booking->total_price);

        $params = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => $amount,
            ],
            'enabled_payments' => $channels[$booking->payment_method],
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
        $booking->update(['payment_snap_token' => $token]);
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

        if (abs((float) $booking->total_price - (float) $data['gross_amount']) > 0.01) {
            return response('Amount mismatch', 422);
        }

        DB::transaction(function () use ($booking, $data) {
            $locked = Booking::whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            $transactionStatus = $data['transaction_status'] ?? '';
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

                if ($locked->service->type === 'grooming') {
                    GroomingReminder::where('pet_id', $locked->pet_id)
                        ->whereNull('sent_at')
                        ->whereNull('cancelled_at')
                        ->where('due_at', '>=', now())
                        ->update(['cancelled_at' => now()]);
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
