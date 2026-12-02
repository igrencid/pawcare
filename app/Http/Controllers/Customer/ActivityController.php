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
        $type = $request->validate(['type' => ['nullable', 'in:pet_hotel,grooming']])['type'] ?? null;
        $base = $request->user()->bookings()->where('status', 'completed')
            ->whereHas('service', fn ($q) => $q->whereIn('type', ['pet_hotel', 'grooming']))
            ->when(\Illuminate\Support\Facades\Schema::hasColumn('bookings', 'deleted_at'), fn ($q) => $q->whereNull('bookings.deleted_at'));
        $counts = [
            'all' => (clone $base)->count(),
            'pet_hotel' => (clone $base)->whereHas('service', fn ($q) => $q->where('type', 'pet_hotel'))->count(),
            'grooming' => (clone $base)->whereHas('service', fn ($q) => $q->where('type', 'grooming'))->count(),
        ];
        $bookings = $base->with(['pet', 'service', 'groomingHistory'])->withCount('monitoringUpdates')
            ->when($type, fn ($q) => $q->whereHas('service', fn ($s) => $s->where('type', $type)))
            ->latest('completed_at')->latest('id')->paginate(15)->withQueryString();
        return view('customer.history.index', compact('bookings', 'counts', 'type'));
    }
    public function reminders(Request $request)
    {
        $petIds = $request->user()->pets()->select('id');
        return view('customer.reminders.index', ['reminders' => GroomingReminder::with(['pet', 'history.service'])->whereIn('pet_id', $petIds)->latest('due_at')->paginate(20)]);
    }
    public function notifications(Request $request) {
        $notifications = $request->user()->notifications()->paginate(20);
        $ids = $notifications->getCollection()->map(fn($notice)=>$notice->data['booking_id'] ?? null)
            ->filter(fn($id)=>is_int($id) || (is_string($id) && ctype_digit($id)))->unique()->values();
        $visibleBookingIds = $request->user()->bookings()->whereIn('id',$ids)->pluck('id')->map(fn($id)=>(string)$id)->all();
        return view('customer.notifications.index',compact('notifications','visibleBookingIds'));
    }
    public function markRead(Request $request, string $notification)
    {
        $request->user()->notifications()->whereKey($notification)->firstOrFail()->markAsRead();
        return back()->with('success', 'Notifikasi ditandai sudah dibaca.');
    }
}
