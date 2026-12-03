<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        $upcoming = \App\Models\GroomingReminder::whereHas('pet',fn($q)=>$q->where('user_id',$user->id))
            ->whereHas('groomingHistory.booking')->whereNull('cancelled_at')->whereNull('sent_at')->where('due_at','>=',now());
        $active = $user->bookings()->whereIn('status',['confirmed','checked_in','in_progress']);
        return view('customer.dashboard', [
            'personalUpcoming'=>\Illuminate\Support\Facades\Schema::hasTable('personal_reminders')?\Illuminate\Support\Facades\DB::table('personal_reminders')->where('user_id',$user->id)->whereIn('state',['pending','failed','sending'])->where('due_at','>',now())->orderBy('due_at')->limit(3)->get():collect(),
            'activeBookings' => (clone $active)->with(['pet','service'])->latest()->limit(3)->get(),
            'latestMonitoring' => \App\Models\MonitoringUpdate::whereHas('booking', fn($q)=>$q->where('user_id',$user->id)->whereIn('status',['checked_in','in_progress']))->with('booking.pet')->latest('recorded_at')->first(),
            'paymentDue' => $user->bookings()->whereIn('status',['pending','confirmed','checked_in','in_progress'])->whereIn('payment_status',['pending','unpaid','failed','expired'])->with(['pet','service'])->latest()->limit(3)->get(),
            'latestNotice' => $user->notifications()->latest()->first(),
            'openAlerts' => \App\Models\MonitoringUpdate::openAlerts()->whereHas('booking', fn($q)=>$q->where('user_id',$user->id))->count(),
            'petCount' => $user->pets()->count(),
            'bookingCount' => $user->bookings()->count(),
            'reminderCount' => (clone $upcoming)->count(),
            'pickupBookings' => (clone $active)->whereNotNull('ready_for_pickup_at')->with(['pet','service'])->latest('ready_for_pickup_at')->limit(5)->get(),
            'pets' => $user->pets()->withCount('bookings')->latest()->limit(6)->get(),
            'bookings' => $user->bookings()->with(['pet', 'service'])->latest()->take(5)->get(),
            'reminders' => (clone $upcoming)->with(['pet','groomingHistory'])->orderBy('due_at')->limit(3)->get(),
        ]);
    }
}
