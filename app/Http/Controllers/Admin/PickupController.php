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
        // The after-commit callback has finished before this response. Never claim
        // email delivery if only the website notification was saved.
        $key = 'booking:'.$booking->id.':pickup';
        $row = DB::table('notification_outbox')->where('event_key',$key)->first();
        if (!$sent && $row && in_array($row->state,['pending','failed'],true) && $row->attempts < 3) {
            app(\App\Services\NotificationOutbox::class)->attemptEvent($key);
            $row = DB::table('notification_outbox')->where('event_key',$key)->first();
        }
        if ($row?->state === 'sent') {
            return back()->with('success','Hewan siap dijemput. Email pelanggan telah diterima layanan pengiriman.');
        }
        if (!$sent && !$row) {
            return back()->with('success','Status siap dijemput sudah tercatat sebelumnya. Riwayat email lama belum dapat dipastikan.');
        }
        return back()->with('error','Status siap dijemput tersimpan. Email belum terkonfirmasi; jangan mengulang pengiriman jika hasilnya belum pasti.');
    }
}
