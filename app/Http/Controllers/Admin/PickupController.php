<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Notifications\ServiceUpdate;
use Illuminate\Support\Facades\DB;

class PickupController extends Controller
{
    public function store(Booking $booking)
    {
        $sent = DB::transaction(function () use ($booking) {
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($locked->status, ['checked_in', 'in_progress'], true), 422);
            abort_if($locked->getAttribute('deleted_at'), 404);
            if (!$locked->ready_for_pickup_at) $locked->update(['ready_for_pickup_at'=>now()]);
            return ServiceUpdate::deliver($locked, 'pickup');
        }, 3);
        return back()->with('success', $sent ? 'Notifikasi siap dijemput tercatat. Periksa status email di Pengiriman email.' : 'Notifikasi siap dijemput sudah tercatat sebelumnya.');
    }
}
