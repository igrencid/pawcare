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
        $actionableBookings = Booking::where('status', 'confirmed')->with(['pet', 'customer', 'service'])->oldest()->take(8)->get();

        return view('admin.dashboard', [
            'todayBookings' => Booking::whereDate('created_at', today())->count(),
            'stayingPets' => Booking::where('status', 'checked_in')->with(['pet', 'customer', 'service'])->latest()->get(),
            'pendingBookings' => $actionableBookings,
            'actionableBookings' => $actionableBookings,
            'activeCustomers' => User::where('role', 'customer')->count(),
            'petCount' => Pet::count(),
            'reminderCount' => GroomingReminder::whereNull('sent_at')->whereNull('cancelled_at')->where('due_at', '>=', now())->count(),
        ]);
    }
}
