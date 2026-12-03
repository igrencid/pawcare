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

        return view('admin.dashboard', [
            'todayPaidValue'=>Booking::withTrashed()->whereDate('created_at',today())->where('payment_status','paid')->sum('total_price'),
            'mailProblemCount'=>\Illuminate\Support\Facades\DB::table('notification_outbox')->whereIn('state',['failed','review'])->count(),
            'workerHealthy'=>\Illuminate\Support\Facades\Cache::has('pawcare:v8:worker-heartbeat'),
            'openAlerts' => \App\Models\MonitoringUpdate::openAlerts()->whereHas('booking')->count(),
            'awaitingPayment' => Booking::where('status', 'pending')->count(),
            'inServiceCount' => (clone $active)->count(),
            'pickupCount' => (clone $active)->whereNotNull('ready_for_pickup_at')->count(),
            'paymentReviewCount' => Booking::withTrashed()->where('payment_method','midtrans')->where('payment_review_required',true)->count(),
            'inService' => (clone $active)->with(['pet','customer','service'])->orderByRaw('CASE WHEN ready_for_pickup_at IS NULL THEN 1 ELSE 0 END')->orderBy('updated_at')->limit(12)->get(),
            'todayBookings' => Booking::whereDate('created_at', today())->count(),
            'actionableBookings' => $actionableBookings,
            'activeCustomers' => User::where('role', 'customer')->count(),
            'petCount' => Pet::count(),
            'reminderCount' => GroomingReminder::whereNull('sent_at')->whereNull('cancelled_at')->where('due_at', '>=', now())->count(),
        ]);
    }
}
