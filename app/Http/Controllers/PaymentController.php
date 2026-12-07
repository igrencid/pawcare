<?php

namespace App\Http\Controllers;

use App\Models\Booking;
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
                if ($locked->created_at->lte(now()->subMinutes(max(5,(int)config('booking.unclaimed_hold_minutes',30))))) return false;
                $locked->update(['payment_order_id'=>'PC-'.$locked->id.'-'.Str::upper(Str::random(8))]);
                return true;
            }, 3);
            if ($claimed) {
                try {
                    $this->createSnapToken($booking->fresh()->load(['service','customer']));
                } catch (\Throwable $exception) {
                    // Uncertain provider outcome: keep the reference for reconciliation.
                    Booking::withTrashed()->whereKey($booking->id)->update(['payment_review_required'=>true]);
                    Log::error('Midtrans order requires reconciliation.', ['booking_id'=>$booking->id,'exception_class'=>get_class($exception)]);
                }
            }
            $booking->refresh();
            if (!$booking->payment_snap_token && $booking->payment_status === 'pending' && $booking->status === 'pending') {
                return view('customer.bookings.payment', ['booking'=>$booking->load(['service','pet']), 'paymentError'=>'Pembayaran sedang disiapkan atau perlu pemeriksaan petugas. Muat ulang halaman atau hubungi PawCare. Jangan membuat pembayaran kedua.']);
            }
        }

        $booking = $booking->fresh()->load(['service', 'pet']);
        $paymentDeadline = null;
        if ($booking->payment_snap_token && $booking->payment_status === 'pending') {
            try { $paymentDeadline = app(\App\Services\PaymentStatusService::class)->deadline($booking); }
            catch (\Throwable $e) { /* Before channel selection, provider status may not exist. */ }
        }
        return view('customer.bookings.payment', compact('booking', 'paymentDeadline') + ['paymentError'=>null]);
    }

    public function authorizePayment(Request $request, Booking $booking)
    {
        abort_unless($booking->user_id === $request->user()->id, 404);
        $request->validate(['consent'=>['required','accepted']]);
        abort_unless($booking->payment_method === 'midtrans' && $booking->status === 'pending'
            && $booking->payment_status === 'pending' && $booking->payment_snap_token, 409);
        try {
            $service = app(\App\Services\PaymentStatusService::class);
            $data = $service->verifiedStatus($booking,true);
            $deadline = $service->deadline($booking,$data);
        } catch (\Throwable $e) {
            abort(503,'Status Midtrans belum dapat diverifikasi.');
        }
        abort_if($data && ($data['transaction_status']??null)!=='pending',409,'Periksa status pembayaran sebelum melanjutkan.');
        $booking->refresh();
        abort_unless($booking->status === 'pending' && $booking->payment_status === 'pending',409);
        abort_if($deadline && $deadline->lte(now()), 409, 'Batas pembayaran telah lewat. Periksa status pembayaran.');
        $booking->update(['payment_consented_at'=>now(),'payment_consent_version'=>'v19-1']);
        return response()->json(['token'=>$booking->payment_snap_token])->header('Cache-Control','no-store');
    }

    public function checkStatus(Request $request, Booking $booking)
    {
        abort_unless($booking->user_id === $request->user()->id, 404);
        abort_unless($booking->payment_method === 'midtrans' && $booking->payment_order_id, 422);
        try {
            app(\App\Services\PaymentStatusService::class)->reconcile($booking,'customer',$request->user()->id);
            return back()->with('success','Status pembayaran telah diperiksa melalui Midtrans.');
        } catch (\Throwable $e) {
            return back()->withErrors(['payment'=>'Status pembayaran belum tersedia atau belum dapat diverifikasi. Coba lagi setelah memilih metode pembayaran.']);
        }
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
            if (!isset($data[$field]) || !is_scalar($data[$field]) || (string)$data[$field] === '') {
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

        if (!is_numeric($data['gross_amount']) || abs((float) $booking->total_price - (float) $data['gross_amount']) > 0.01) {
            Log::warning('Jumlah pembayaran Midtrans tidak sesuai booking.', [
                'booking_id' => $booking->id,
                'gross_amount' => $data['gross_amount'],
            ]);

            return response('Amount mismatch', 422);
        }

        try {
            app(\App\Services\PaymentStatusService::class)->reconcile($booking,'webhook');
        } catch (\Throwable $e) {
            Log::warning('Midtrans status verification unavailable', ['booking_id'=>$booking->id,'exception_class'=>get_class($e)]);
            return response('Verification unavailable',503);
        }
        return response('OK',200);
    }
}