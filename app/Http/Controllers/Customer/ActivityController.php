<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\GroomingHistory;
use App\Models\GroomingReminder;
use Illuminate\Http\Request;

class ActivityController extends Controller
{
    public function history(Request $request)
    {
        $petIds = $request->user()->pets()->select('id');
        return view('customer.history.index', ['histories' => GroomingHistory::with(['pet', 'service'])->whereIn('pet_id', $petIds)->latest('completed_at')->paginate(20)]);
    }
    public function reminders(Request $request)
    {
        $petIds = $request->user()->pets()->select('id');
        return view('customer.reminders.index', ['reminders' => GroomingReminder::with(['pet', 'history.service'])->whereIn('pet_id', $petIds)->latest('due_at')->paginate(20)]);
    }
    public function notifications(Request $request) { return view('customer.notifications.index', ['notifications' => $request->user()->notifications()->paginate(20)]); }
    public function markRead(Request $request, string $notification)
    {
        $request->user()->notifications()->whereKey($notification)->firstOrFail()->markAsRead();
        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }
}
