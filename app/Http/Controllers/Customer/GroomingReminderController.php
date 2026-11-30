<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\GroomingReminder;
use Illuminate\Http\Request;

class GroomingReminderController extends Controller
{
    public function index(Request $request)
    {
        $reminders = GroomingReminder::query()
            ->with(['pet', 'groomingHistory.service'])
            ->whereHas('pet', function ($query) use ($request) {
                $query->where('user_id', $request->user()->id);
            })
            ->whereNull('cancelled_at')
            ->orderBy('due_at')
            ->paginate(10)
            ->withQueryString();

        return view('customer.reminders.index', [
            'reminders' => $reminders,
        ]);
    }
}
