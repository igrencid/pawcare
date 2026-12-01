<?php
namespace App\Services;
use App\Models\Booking;
use App\Models\Service;
use App\Models\Pet;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class BookingAvailability
{
    public function duration(Service $service, Pet $pet): int
    {
        return max(15, $service->duration_minutes ?: 60) + ($pet->coat_type === 'long' ? config('booking.long_coat_extra') : 0);
    }
    private function active(string $type)
    {
        return Booking::whereHas('service', fn($q) => $q->where('type',$type))
            ->whereIn('status',['pending','confirmed','checked_in','in_progress'])
            ->when(\Illuminate\Support\Facades\Schema::hasColumn('bookings', 'deleted_at'), fn($q) => $q->whereNull('bookings.deleted_at'));
    }
    public function slots(Service $service, Pet $pet, string $date): array
    {
        $day = Carbon::parse($date)->startOfDay();
        if ($day->lt(today()) || $day->gt(today()->addDays(config('booking.window_days'))) || !in_array($day->dayOfWeekIso,config('booking.working_days')) || in_array($date,config('booking.closed_dates'))) return [];
        $start = Carbon::parse($date.' '.config('booking.opening'));
        $close = Carbon::parse($date.' '.config('booking.closing'));
        $duration = $this->duration($service,$pet);
        $buffer = config('booking.buffer');
        $busy = $this->active('grooming')->whereDate('scheduled_at',$date)->with(['service','schedule','pet'])->get();
        $slots = [];
        for ($t=$start->copy(); $t->copy()->addMinutes($duration+$buffer)->lte($close); $t->addMinutes(max(1,config('booking.interval')))) {
            if ($t->lte(now())) continue;
            $end=$t->copy()->addMinutes($duration+$buffer);
            $overlaps=$busy->filter(function($b) use($t,$end,$buffer){
                $finish=$b->reserved_until ?? $b->schedule?->ends_at ?? $b->scheduled_at->copy()->addMinutes(($b->service->duration_minutes ?: 60)+$buffer);
                return $b->scheduled_at->lt($end) && $finish->gt($t);
            });
            // Conservative capacity check across all grooming packages; one pet cannot overlap.
            if ($overlaps->count() >= config('booking.groomers') || $overlaps->contains('pet_id',$pet->id)) continue;
            $slots[]=['start'=>$t->format('H:i'),'finish'=>$t->copy()->addMinutes($duration)->format('H:i')];
        }
        return $slots;
    }
    public function assertAvailable(Service $service, array $data, Pet $pet): array
    {
        if (!$service->is_active) throw ValidationException::withMessages(['service_id'=>'Paket tidak tersedia.']);
        if ($service->type==='grooming') {
            $slot=collect($this->slots($service,$pet,$data['grooming_date']))->firstWhere('start',$data['grooming_time']);
            if (!$slot) throw ValidationException::withMessages(['grooming_time'=>'Slot sudah tidak tersedia. Pilih waktu lain.']);
            $start=Carbon::parse($data['grooming_date'].' '.$slot['start']);
            $finish=$start->copy()->addMinutes($this->duration($service,$pet));
            return ['scheduled_at'=>$start,'estimated_finish_at'=>$finish,'reserved_until'=>$finish->copy()->addMinutes(config('booking.buffer'))];
        }
        $result = $this->hotelAvailability($pet, $data['check_in'], $data['check_out']);
        if (!$result['available']) throw ValidationException::withMessages(['check_in'=>$result['message']]);
        return [];
    }

    public function hotelAvailability(Pet $pet, string $checkIn, string $checkOut): array
    {
        $in = Carbon::parse($checkIn)->startOfDay();
        $out = Carbon::parse($checkOut)->startOfDay();
        if ($in->lt(today()) || $out->lte($in) || $in->gt(today()->addDays(config('booking.window_days'))) || $in->diffInDays($out)>config('booking.hotel_max_nights')) {
            return ['available'=>false,'message'=>'Tanggal di luar batas reservasi.'];
        }
        $remaining = (int) config('booking.hotel_capacity');
        for ($d=$in->copy(); $d->lt($out); $d->addDay()) {
            $label = $d->format('d/m/Y');
            $q = $this->active('pet_hotel')->where('check_in','<=',$d->toDateString())->where('check_out','>',$d->toDateString());
            if (in_array($d->toDateString(),config('booking.closed_dates'))) return ['available'=>false,'message'=>'Pet Hotel tutup pada '.$label.'.'];
            if ((clone $q)->where('pet_id',$pet->id)->exists()) return ['available'=>false,'message'=>'Hewan ini sudah memiliki reservasi pada '.$label.'.'];
            $remaining = min($remaining, (int) config('booking.hotel_capacity') - $q->count());
            if ($remaining <= 0) return ['available'=>false,'message'=>'Kandang penuh pada '.$label.'. Silakan pilih tanggal lain.'];
        }
        return ['available'=>true,'remaining'=>$remaining,'message'=>'Kandang tersedia untuk seluruh periode menginap.'];
    }
}
