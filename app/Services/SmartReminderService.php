<?php
namespace App\Services;

use App\Models\Booking;
use App\Models\GroomingReminder;
use App\Notifications\ScheduledServiceReminder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class SmartReminderService
{
    public function run(): array
    {
        $today = Carbon::today('Asia/Jakarta');
        $tomorrow = $today->copy()->addDay()->toDateString();
        $stats = ['website' => 0, 'email' => 0, 'failed' => 0, 'skipped' => 0];
        // Persist event identity first; the unique key also protects concurrent cron calls.
        Booking::query()->where('status', 'confirmed')->where(function ($q) use ($tomorrow) {
            $q->where(fn ($q) => $q->whereHas('service', fn ($s) => $s->where('type', 'grooming'))->whereDate('scheduled_at', $tomorrow))
                ->orWhere(fn ($q) => $q->whereHas('service', fn ($s) => $s->where('type', 'pet_hotel'))->whereDate('check_in', $tomorrow));
        })->chunkById(100, function ($bookings) use ($tomorrow) {
            foreach ($bookings as $b) $this->register($b->id, null, 'arrival', $tomorrow);
        });
        Booking::query()->where('status', 'checked_in')->whereHas('service', fn ($q) => $q->where('type','pet_hotel'))
            ->whereDate('check_out', $tomorrow)->chunkById(100, function ($bookings) use ($tomorrow) {
                foreach ($bookings as $b) $this->register($b->id, null, 'checkout', $tomorrow);
            });
        GroomingReminder::query()->whereNull('cancelled_at')->whereNull('sent_at')->whereHas('pet')->whereHas('groomingHistory.booking')
            ->whereDate('due_at', '>=', $today->copy()->subDays(3)->toDateString())->whereDate('due_at', '<=', $today->copy()->addDays(3)->toDateString())
            ->with('groomingHistory')->chunkById(100, function ($reminders) use ($today) {
                foreach ($reminders as $r) {
                    $due = $r->due_at->toDateString();
                    $days = (int) $today->diffInDays(Carbon::parse($due, 'Asia/Jakarta'), false);
                    if (in_array($days, [3,1,0,-3], true)) $this->register($r->groomingHistory->booking_id, $r->id, 'grooming_'.$days, $due);
                }
            });
        // Bound work per invocation for serverless execution. Remaining events stay pending.
        $ids = DB::table('reminder_deliveries')->whereIn('state', ['pending','failed','website_only'])
            ->where('attempts','<',3)->where(fn ($q) => $q->whereNull('last_attempt_at')->orWhere('last_attempt_at','<=',now()->subHours(6)))
            ->orderBy('id')->limit(30)->pluck('id');
        $started = microtime(true);
        foreach ($ids as $id) {
            if (microtime(true) - $started > 35) break;
            try { $result = $this->deliver((int) $id, $today); $stats[$result]++; }
            catch (\Throwable $e) { Log::error('Smart reminder processing failed', ['delivery_id'=>$id,'exception'=>get_class($e)]); $stats['failed']++; }
        }
        return $stats;
    }

    private function register(int $booking, ?int $reminder, string $event, string $date): void
    {
        $key = ($reminder ? 'grooming:'.$reminder : 'booking:'.$booking).':'.$event.':'.$date;
        DB::table('reminder_deliveries')->insertOrIgnore(['event_key'=>$key,'booking_id'=>$booking,'reminder_id'=>$reminder,'event'=>$event,'target_date'=>$date,'created_at'=>now(),'updated_at'=>now()]);
    }

    private function deliver(int $id, Carbon $today): string
    {
        $candidate = DB::table('reminder_deliveries')->find($id);
        if (!$candidate) return 'skipped';
        // Booking lock precedes reminder/delivery locks, matching archive operations.
        return DB::transaction(function () use ($id,$candidate,$today) {
            $booking = Booking::whereKey($candidate->booking_id)->lockForUpdate()->first();
            $r = $candidate->reminder_id ? GroomingReminder::whereKey($candidate->reminder_id)->lockForUpdate()->first() : null;
            $row = DB::table('reminder_deliveries')->where('id',$id)->lockForUpdate()->first();
            if (!$row || !in_array($row->state,['pending','failed','website_only'],true) || $row->attempts >= 3 || ($row->last_attempt_at && Carbon::parse($row->last_attempt_at)->gt(now()->subHours(6)))) return 'skipped';
            $q = DB::table('reminder_deliveries')->where('id',$id);
            $skip = function () use ($q) { $q->update(['state'=>'cancelled','updated_at'=>now()]); return 'skipped'; };
            if (!$booking) return $skip();
            $booking->loadMissing(['customer','pet','service']);
            if (!$booking->customer || !$booking->pet || $booking->pet->trashed() || !$booking->service) return $skip();
            $date = Carbon::parse($row->target_date,'Asia/Jakarta')->toDateString();
            $pet = $booking->pet->name;
            $label = $booking->service->name;
            if ($row->reminder_id) {
                if (!$r || $r->cancelled_at || $r->sent_at || $booking->status !== 'completed' || $r->due_at->toDateString() !== $date || $today->gt(Carbon::parse($date,'Asia/Jakarta')->addDays(3))) return $skip();
                if (Booking::where('pet_id',$booking->pet_id)->whereHas('service',fn($s)=>$s->where('type','grooming'))->where('created_at','>',$booking->completed_at ?? $booking->created_at)->whereIn('status',['pending','confirmed','in_progress','completed'])->exists()) return $skip();
                $stage = match($row->event) {
                    'grooming_3' => 'Jadwal grooming mendekat',
                    'grooming_1' => 'Besok jadwal rekomendasi grooming',
                    'grooming_0' => 'Hari ini jadwal rekomendasi grooming',
                    'grooming_-3' => 'Pengingat lanjutan grooming',
                    default => 'Pengingat grooming',
                };
                $expected = match($row->event) {'grooming_3'=>3,'grooming_1'=>1,'grooming_0'=>0,'grooming_-3'=>-3,default=>null};
                $daysNow = (int)$today->diffInDays(Carbon::parse($date,'Asia/Jakarta'),false);
                // A missed stage is not sent as an outdated extra email.
                if ($expected === null || $daysNow > $expected || $daysNow < match($expected) {3=>2,1=>1,0=>-2,-3=>-3}) return $skip();
                if ($daysNow !== $expected) $stage = 'Pengingat grooming';
                $title = $stage.' '.$pet;
                $message = "Jadwal perawatan berikutnya untuk $pet ($label) direkomendasikan pada ".Carbon::parse($date)->format('d/m/Y').'. Silakan booking kembali jika diperlukan.';
                $url = route('customer.bookings.create',['pet'=>$booking->pet_id,'service'=>$booking->service_id]);
                $payload = ['title'=>$title,'message'=>$message,'booking_url'=>$url,'pet_id'=>$booking->pet_id,'service_id'=>$booking->service_id,'event'=>$row->event];
            } else {
                if ($today->gt(Carbon::parse($date,'Asia/Jakarta'))) return $skip();
                $hotel = $booking->service->type === 'pet_hotel';
                if ($row->event === 'checkout') {
                    if (!$hotel || $booking->isDayCare() || $booking->status !== 'checked_in' || $booking->check_out?->toDateString() !== $date) return $skip();
                    $title = 'Pengingat check-out '.$pet;
                    $message = "Jadwal check-out $pet: ".Carbon::parse($date)->format('d/m/Y').' pukul '.config('booking.check_out_time','12:00').' WIB.';
                } else {
                    $scheduled = $hotel ? $booking->check_in : $booking->scheduled_at;
                    if ($booking->status !== 'confirmed' || $scheduled?->toDateString() !== $date) return $skip();
                    $title = ($hotel ? 'Pengingat check-in ' : 'Pengingat kedatangan ').$pet;
                    $message = "Jadwal $label untuk $pet: ".$scheduled->format('d/m/Y').' pukul '.($booking->isDayCare() ? $booking->scheduled_at->format('H:i') : ($hotel ? config('booking.check_in_time','14:00') : $scheduled->format('H:i'))).' WIB.';
                }
                $url = route('customer.bookings.show',$booking);
                $payload = ['title'=>$title,'message'=>$message,'booking_id'=>$booking->id,'event'=>$row->event];
            }
            $pref = DB::table('reminder_preferences')->where('user_id',$booking->user_id)->first();
            $website = !$pref || (bool)$pref->website_enabled;
            $email = !$pref || (bool)$pref->email_enabled;
            if ($website && !$row->website_sent_at) {
                $booking->customer->notify(new ScheduledServiceReminder($payload));
                $q->update(['website_sent_at'=>now(),'state'=>'website_only','updated_at'=>now()]);
            }
            if (!$email) {
                $q->update(['state'=>$website || $row->website_sent_at?'website_done':'disabled','updated_at'=>now()]);
                if ($website && $r && $row->event === 'grooming_-3') $r->forceFill(['sent_at'=>now()])->save();
                return $website ? 'website' : 'skipped';
            }
            // Resend HTTP call has bounded timeout and provider idempotency for immediate retries.
            $key = config('services.resend.key');
            if (!config('pawcare_reminders.enabled') || !is_string($key) || !$key || !filter_var($booking->customer->email,FILTER_VALIDATE_EMAIL)) {
                $q->update(['state'=>'failed','attempts'=>$row->attempts+1,'last_attempt_at'=>now(),'updated_at'=>now()]);
                return 'failed';
            }
            try {
                $response = Http::withToken($key)->withHeaders(['Idempotency-Key'=>hash('sha256','pawcare-reminder-'.$row->event_key)])
                    ->connectTimeout(3)->timeout(8)->post('https://api.resend.com/emails',[
                        'from'=>config('mail.from.name').' <'.config('mail.from.address').'>','to'=>[$booking->customer->email], 'subject'=>$title,'text'=>$message."\n\n".$url,
                    ]);
                if (!$response->successful()) {
                    Log::warning('Smart reminder rejected by Resend',['delivery_id'=>$id,'http_status'=>$response->status()]);
                    // Explicit rejection may be retried; 5xx is uncertain and not automatically replayed.
                    $q->update(['state'=>$response->serverError()?'uncertain':'failed','attempts'=>$row->attempts+1,'last_attempt_at'=>now(),'updated_at'=>now()]);
                    return 'failed';
                }
            } catch (\Throwable $e) {
                $q->update(['state'=>'uncertain','attempts'=>$row->attempts+1,'last_attempt_at'=>now(),'updated_at'=>now()]);
                Log::warning('Smart reminder delivery uncertain',['delivery_id'=>$id]); return 'failed';
            }
            $q->update(['state'=>'sent','email_sent_at'=>now(),'attempts'=>$row->attempts+1,'last_attempt_at'=>now(),'updated_at'=>now()]);
            if ($r && $row->event === 'grooming_-3') $r->forceFill(['sent_at'=>now()])->save();
            return 'email';
        });
    }
}
