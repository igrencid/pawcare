<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\GroomingReminder;
use App\Notifications\GroomingReminderNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SendGroomingReminders extends Command
{
    protected $signature = 'pawcare:send-grooming-reminders';
    protected $description = 'Send due grooming reminders once and cancel reminders after a rebooking';
    public function handle(): int
    {
        $due = GroomingReminder::with(['pet.owner', 'history.service'])->whereNull('sent_at')->whereNull('cancelled_at')->whereDate('due_at', '<=', today())->orderBy('id')->get();
        foreach ($due as $candidate) {
            DB::transaction(function () use ($candidate) {
                $reminder = GroomingReminder::whereKey($candidate->id)->lockForUpdate()->first();
                if (! $reminder || $reminder->sent_at || $reminder->cancelled_at) return;
                $newBooking = Booking::where('pet_id', $reminder->pet_id)->where('service_id', $reminder->history->service_id)->where('created_at', '>', $reminder->history->completed_at)->where('scheduled_at', '<=', $reminder->due_at)->whereNotIn('status', ['cancelled', 'rejected'])->exists();
                if ($newBooking) { $reminder->update(['cancelled_at' => now()]); return; }
                $reminder->pet->owner->notify(new GroomingReminderNotification($reminder));
                $reminder->update(['sent_at' => now()]);
            }, 3);
        }
        $this->info('Pengingat jatuh tempo diproses: '.$due->count());
        return self::SUCCESS;
    }
}
