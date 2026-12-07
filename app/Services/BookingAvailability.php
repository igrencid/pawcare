<?php
namespace App\Services;
use App\Models\Booking;
use App\Models\Service;
use App\Models\Pet;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class BookingAvailability
{
    private ?int $excludedBooking = null;
    public function excluding(int $id): self { $copy = clone $this; $copy->excludedBooking = $id; return $copy; }
    public function eligible(Service $service, Pet $pet): bool
    {
        if ($service->allowed_species !== null && $service->allowed_species !== $pet->species) return false;
        if ($pet->species === 'Kucing' && $service->allowed_cat_class && $service->allowed_cat_class !== $pet->cat_class) return false;
        if ($service->max_weight_kg !== null && ($pet->weight_kg === null || (float)$pet->weight_kg > (float)$service->max_weight_kg)) return false;
        return true;
    }

    public function duration(Service $service, Pet $pet): int
    {
        return max(15, $service->duration_minutes ?: 60) + ($pet->coat_type === 'long' ? config('booking.long_coat_extra') : 0);
    }
    private function active(string $type)
    {
        return Booking::whereHas('service', fn($q) => $q->where('type',$type))
            ->whereIn('status',['pending','confirmed','checked_in','in_progress'])->when($this->excludedBooking,fn($q)=>$q->where('id','!=',$this->excludedBooking));
    }
    // All booking writers must acquire the shared service locks before validation.
    public function conflicts(Pet $pet, Carbon $start, Carbon $end, $existing = null): bool
    {
        return ($existing ?? Booking::where('pet_id', $pet->id)->when($this->excludedBooking,fn($q)=>$q->where('id','!=',$this->excludedBooking))
            ->whereIn('status', ['pending','confirmed','checked_in','in_progress'])
            ->with(['service','schedule'])->get())->contains(function ($booking) use ($start,$end) {
                if ($booking->scheduled_at) {
                    $from = $booking->scheduled_at;
                    $until = $booking->reserved_until ?? $booking->schedule?->ends_at ?? $from->copy()->addMinutes(($booking->service?->duration_minutes ?: 60) + config('booking.buffer'));
                } elseif ($booking->check_in && $booking->check_out) {
                    $from = Carbon::parse($booking->check_in->toDateString().' '.config('booking.check_in_time'));
                    $until = Carbon::parse($booking->check_out->toDateString().' '.config('booking.check_out_time'));
                } else return true; // Invalid legacy active reservation: fail closed.
                if($booking->service_started_at&&$booking->service_started_at->lt($from))$from=$booking->service_started_at;
                if(in_array($booking->status,['checked_in','in_progress'],true)&&$until->lte(now()))$until=$end;
                return $from->lt($end) && $until->gt($start);
            });
    }

    /** Peak simultaneous occupancy, not the count of every booking that touches a long window. */
    private function peak(array $intervals): int
    {
        $events=[];
        foreach($intervals as [$from,$until]) {
            if ($until<=$from) continue;
            $events[]=[$from,1];$events[]=[$until,-1];
        }
        usort($events,fn($a,$b)=>($a[0]<=>$b[0])?:($a[1]<=>$b[1]));
        $current=0;$peak=0;
        foreach($events as [, $change]) {$current+=$change;$peak=max($peak,$current);}
        return $peak;
    }

    private function hotelPeak(Carbon $start,Carbon $end,?Service $service=null): array
    {
        $rows=$this->active('pet_hotel')->where(function($q)use($start,$end){
            $q->where('status','checked_in')
              ->orWhere(fn($s)=>$s->whereNotNull('scheduled_at')->where('scheduled_at','<',$end)->where(fn($w)=>$w->whereNull('reserved_until')->orWhere('reserved_until','>',$start)))
              ->orWhere(fn($s)=>$s->whereNull('scheduled_at')->where('check_in','<',$end->copy()->addDay()->startOfDay())->where('check_out','>=',$start->copy()->startOfDay()));
        })->get(['id','service_id','status','scheduled_at','reserved_until','check_in','check_out','service_started_at']);
        $all=[];$package=[];
        foreach($rows as $b){
            if ($b->scheduled_at) {$from=$b->scheduled_at;$until=$b->reserved_until;}
            elseif($b->check_in&&$b->check_out){$from=Carbon::parse($b->check_in->toDateString().' '.config('booking.check_in_time'));$until=Carbon::parse($b->check_out->toDateString().' '.config('booking.check_out_time'));}
            else {$from=$start;$until=$end;}
            if($b->service_started_at&&$b->service_started_at->lt($from))$from=$b->service_started_at;
            if(!$until||($b->status==='checked_in'&&$until->lte(now())))$until=$end;
            $interval=[max($from->timestamp,$start->timestamp),min($until->timestamp,$end->timestamp)];
            $all[]=$interval;
            if($service&&$b->service_id===$service->id)$package[]=$interval;
        }
        return ['global'=>$this->peak($all),'package'=>$this->peak($package)];
    }

    public function dayCareAvailability(Service $service, Pet $pet, array $data): array
    {
        if (!$this->eligible($service, $pet)) return ['available'=>false,'message'=>'Jenis, kategori atau berat hewan tidak sesuai dengan layanan.'];
        $date = $data['daycare_date'];
        $start = Carbon::parse($date.' '.$data['daycare_start']);
        $end = Carbon::parse($date.' '.$data['daycare_end']);
        $valid = $start->gt(now()) && $start->lte(today()->addDays(config('booking.window_days'))->endOfDay())
            && $end->gt($start) && $start->diffInMinutes($end) <= 600
            && $start->gte(Carbon::parse($date.' '.config('booking.opening')))
            && $end->lte(Carbon::parse($date.' '.config('booking.closing')))
            && in_array($start->dayOfWeekIso, config('booking.working_days')) && !in_array($date, config('booking.closed_dates'));
        if (!$valid) return ['available'=>false,'message'=>'Pilih sesi pada jam operasional, maksimal 10 jam tanpa menginap.'];
        if ($this->conflicts($pet,$start,$end)) return ['available'=>false,'message'=>'Hewan sudah memiliki reservasi yang bertabrakan.'];
        $peak=$this->hotelPeak($start,$end,$service);
        $available=$peak['global']<(int)config('booking.hotel_capacity') && $peak['package']<$service->capacity;
        return ['available'=>$available,'message'=>$available?'Sesi tersedia.':'Kapasitas penitipan bersama atau paket Day Care penuh.'];
    }

    public function slots(Service $service, Pet $pet, string $date): array
    {
        if (!$this->eligible($service, $pet)) return [];
        $day = Carbon::parse($date)->startOfDay();
        if ($day->lt(today()) || $day->gt(today()->addDays(config('booking.window_days'))) || !in_array($day->dayOfWeekIso,config('booking.working_days')) || in_array($date,config('booking.closed_dates'))) return [];
        $start = Carbon::parse($date.' '.config('booking.opening'));
        $close = Carbon::parse($date.' '.config('booking.closing'));
        $duration = $this->duration($service,$pet);
        $buffer = config('booking.buffer');
        $busy = $this->active('grooming')->where('scheduled_at','>=',$day)->where('scheduled_at','<',$day->copy()->addDay())->with(['service','schedule'])->get();
        $existing = Booking::where('pet_id',$pet->id)->when($this->excludedBooking,fn($q)=>$q->where('id','!=',$this->excludedBooking))->whereIn('status',['pending','confirmed','checked_in','in_progress'])->with(['service','schedule'])->get();
        $slots = [];
        for ($t=$start->copy(); $t->copy()->addMinutes($duration+$buffer)->lte($close); $t->addMinutes(max(1,config('booking.interval')))) {
            if ($t->lte(now())) continue;
            $end=$t->copy()->addMinutes($duration+$buffer);
            $overlaps=$busy->filter(function($b) use($t,$end,$buffer){
                $finish=$b->reserved_until ?? $b->schedule?->ends_at ?? $b->scheduled_at->copy()->addMinutes(($b->service->duration_minutes ?: 60)+$buffer);
                return $b->scheduled_at->lt($end) && $finish->gt($t);
            });
            // Conservative capacity check across all grooming packages; one pet cannot overlap.
            if ($overlaps->count() >= config('booking.groomers') || $overlaps->where('service_id',$service->id)->count() >= max(1,(int)$service->capacity) || $this->conflicts($pet,$t,$end,$existing)) continue;
            $slots[]=['start'=>$t->format('H:i'),'finish'=>$t->copy()->addMinutes($duration)->format('H:i')];
        }
        return $slots;
    }
    public function assertAvailable(Service $service, array $data, Pet $pet): array
    {
        if (!$service->is_active) throw ValidationException::withMessages(['service_id'=>'Paket tidak tersedia.']);
        if (!$this->eligible($service, $pet)) throw ValidationException::withMessages(['pet_id'=>'Jenis, kategori atau berat hewan tidak sesuai dengan layanan.']);
        if ($service->isDayCare()) {
            $result = $this->dayCareAvailability($service,$pet,$data);
            if (!$result['available']) throw ValidationException::withMessages(['daycare_date'=>$result['message']]);
            $start = Carbon::parse($data['daycare_date'].' '.$data['daycare_start']);
            $end = Carbon::parse($data['daycare_date'].' '.$data['daycare_end']);
            return ['check_in'=>$data['daycare_date'],'check_out'=>$data['daycare_date'],'scheduled_at'=>$start,'estimated_finish_at'=>$end,'reserved_until'=>$end];
        }
        if ($service->type==='grooming') {
            $slot=collect($this->slots($service,$pet,$data['grooming_date']))->firstWhere('start',$data['grooming_time']);
            if (!$slot) throw ValidationException::withMessages(['grooming_time'=>'Slot sudah tidak tersedia. Pilih waktu lain.']);
            $start=Carbon::parse($data['grooming_date'].' '.$slot['start']);
            $finish=$start->copy()->addMinutes($this->duration($service,$pet));
            return ['scheduled_at'=>$start,'estimated_finish_at'=>$finish,'reserved_until'=>$finish->copy()->addMinutes(config('booking.buffer'))];
        }
        $result = $this->hotelAvailability($pet, $data['check_in'], $data['check_out'], $service);
        if (!$result['available']) throw ValidationException::withMessages(['check_in'=>$result['message']]);
        return [];
    }

    public function hotelAvailability(Pet $pet, string $checkIn, string $checkOut, ?Service $service = null): array
    {
        if ($service && (!$this->eligible($service, $pet) || !$service->is_active || $service->isDayCare() || $service->type !== 'pet_hotel')) return ['available'=>false,'message'=>'Paket hotel tidak sesuai atau tidak tersedia.'];
        $in = Carbon::parse($checkIn)->startOfDay();
        $out = Carbon::parse($checkOut)->startOfDay();
        if ($in->lt(today()) || $out->lte($in) || $in->gt(today()->addDays(config('booking.window_days'))) || $in->diffInDays($out)>config('booking.hotel_max_nights')) {
            return ['available'=>false,'message'=>'Tanggal di luar batas reservasi.'];
        }
        if ($this->conflicts($pet, Carbon::parse($checkIn.' '.config('booking.check_in_time')), Carbon::parse($checkOut.' '.config('booking.check_out_time')))) return ['available'=>false,'message'=>'Hewan sudah memiliki reservasi yang bertabrakan.'];
        $remaining = (int) config('booking.hotel_capacity');
        for ($d=$in->copy(); $d->lt($out); $d->addDay()) {
            $label = $d->format('d/m/Y');
            $q = $this->active('pet_hotel')->where(function ($query) use ($d) {
                $query->where(fn($scheduled) => $scheduled->overnightOn($d));
                // An animal still checked in beyond its planned checkout occupies a place.
                if ($d->gte(today())) $query->orWhere(fn($late) => $late->where('status','checked_in')->whereNull('scheduled_at')->where('check_out','<=',today()->toDateString())->where('check_in','<=',$d->toDateString()));
            });
            if (in_array($d->toDateString(),config('booking.closed_dates'))) return ['available'=>false,'message'=>'Pet Hotel tutup pada '.$label.'.'];
            // One live aggregate per night; no cached capacity or change to booking locks.
            $counts = $q->selectRaw('COUNT(*) AS occupied, COUNT(CASE WHEN pet_id = ? THEN 1 END) AS pet_count', [$pet->id]);
            if ($service) $counts->selectRaw('COUNT(CASE WHEN service_id = ? THEN 1 END) AS package_count', [$service->id]);
            $counts = $counts->first();
            if ((int) $counts->pet_count > 0) return ['available'=>false,'message'=>'Hewan ini sudah memiliki reservasi pada '.$label.'.'];
            $remaining = min($remaining, (int) config('booking.hotel_capacity') - (int) $counts->occupied);
            if ($service) $remaining = min($remaining, $service->capacity - (int) $counts->package_count);
            if ($remaining <= 0) return ['available'=>false,'message'=>'Kandang penuh pada '.$label.'. Silakan pilih tanggal lain.'];
        }
        $peak=$this->hotelPeak(Carbon::parse($checkIn.' '.config('booking.check_in_time')),Carbon::parse($checkOut.' '.config('booking.check_out_time')),$service);
        $remaining=min($remaining,(int)config('booking.hotel_capacity')-$peak['global']);
        if($service)$remaining=min($remaining,$service->capacity-$peak['package']);
        if($remaining<=0)return ['available'=>false,'message'=>'Kapasitas penitipan bersama Day Care penuh pada waktu yang bertumpang tindih.'];
        return ['available'=>true,'remaining'=>$remaining,'message'=>'Kandang tersedia untuk seluruh periode menginap.'];
    }
}
