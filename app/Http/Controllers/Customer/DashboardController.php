<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $user = $request->user();
        return view('customer.dashboard', [
            'openAlerts' => \App\Models\MonitoringUpdate::openAlerts()->whereHas('booking', fn($q)=>$q->where('user_id',$user->id))->count(),
            'pets' => $user->pets()->withCount('bookings')->latest()->get(),
            'bookings' => $user->bookings()->with(['pet', 'service'])->latest()->take(5)->get(),
            'reminders' => $user->pets()->with(['reminders' => fn ($q) => $q->whereNull('cancelled_at')->whereNull('sent_at')->where('due_at', '>=', now())->orderBy('due_at')->limit(2)])->get()->flatMap->reminders->sortBy('due_at')->take(3),
        ]);
    }
}
