<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\InvoiceService;
use Illuminate\Http\Request;

class BookingInvoiceController extends Controller
{
    public function customer(
        Request $request,
        Booking $booking,
        InvoiceService $invoice
    ) {
        abort_unless(
            $booking->user_id === $request->user()->id,
            404
        );

        return $this->respond($request, $booking, $invoice);
    }

    public function admin(
        Request $request,
        Booking $booking,
        InvoiceService $invoice
    ) {
        abort_unless(
            $request->user()->role === 'admin',
            403
        );

        return $this->respond($request, $booking, $invoice);
    }

    private function respond(
        Request $request,
        Booking $booking,
        InvoiceService $invoice
    ) {
        abort_unless($invoice->available($booking), 404);

        $filename = $invoice->number($booking).'.pdf';

        $disposition = $request->boolean('download')
            ? 'attachment'
            : 'inline';

        return response($invoice->pdf($booking), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' =>
                $disposition.'; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
