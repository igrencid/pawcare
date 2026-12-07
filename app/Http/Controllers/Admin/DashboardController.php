<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\GroomingReminder;
use App\Models\Pet;
use App\Models\User;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $actionableBookings = Booking::where('status', 'confirmed')->with(['pet', 'customer', 'service'])->orderBy('scheduled_at')->orderBy('check_in')->orderBy('id')->take(8)->get();
        $active = Booking::whereIn('status', ['checked_in','in_progress']);

        // Keep live counters, but combine related aggregates into one round trip.
        $dayStart = today();
        $dayEnd = $dayStart->copy()->addDay();
        $today = Booking::withTrashed()->where('created_at', '>=', $dayStart)
            ->where('created_at', '<', $dayEnd)
            ->selectRaw("COUNT(CASE WHEN deleted_at IS NULL THEN 1 END) AS bookings, COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN total_price ELSE 0 END), 0) AS paid_value")
            ->first();
        $operations = Booking::query()->selectRaw("COUNT(CASE WHEN status = 'pending' THEN 1 END) AS awaiting, COUNT(CASE WHEN status IN ('checked_in','in_progress') THEN 1 END) AS active_count, COUNT(CASE WHEN status IN ('checked_in','in_progress') AND ready_for_pickup_at IS NOT NULL THEN 1 END) AS pickup_count")->first();

        // Same overnight capacity definition as booking availability: checkout day is excluded.
        $overnightReserved = Booking::whereHas('service', fn($q) => $q->where('type','pet_hotel'))
            ->whereIn('status',['pending','confirmed','checked_in','in_progress'])
            ->whereNull('scheduled_at')->where('check_in','<=',$dayStart->toDateString())
            ->where('check_out','>',$dayStart->toDateString())->count();

        return view('admin.dashboard', [
            'overnightReserved'=>$overnightReserved,
            'overnightCapacity'=>(int)config('booking.hotel_capacity'),
            'todayPaidValue'=>$today->paid_value,
            'mailProblemCount'=>\Illuminate\Support\Facades\DB::table('notification_outbox')->whereIn('state',['failed','review'])->count(),
            'workerHealthy'=>\Illuminate\Support\Facades\Cache::has('pawcare:v8:worker-heartbeat'),
            'openAlerts' => \App\Models\MonitoringUpdate::openAlerts()->whereHas('booking')->count(),
            'awaitingPayment' => (int) $operations->awaiting,
            'inServiceCount' => (int) $operations->active_count,
            'pickupCount' => (int) $operations->pickup_count,
            'paymentReviewCount' => Booking::withTrashed()->where('payment_method','midtrans')->where('payment_review_required',true)->count(),
            'inService' => (clone $active)->with(['pet','customer','service'])->orderByRaw('CASE WHEN ready_for_pickup_at IS NULL THEN 1 ELSE 0 END')->orderBy('updated_at')->limit(12)->get(),
            'todayBookings' => (int) $today->bookings,
            'actionableBookings' => $actionableBookings,
            'activeCustomers' => User::where('role', 'customer')->count(),
            'petCount' => Pet::count(),
            'reminderCount' => GroomingReminder::whereNull('sent_at')->whereNull('cancelled_at')->where('due_at', '>=', now())->count(),
        ]);
    }
}
