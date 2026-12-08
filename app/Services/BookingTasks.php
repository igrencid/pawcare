<?php
namespace App\Services;

use App\Models\Booking;
use Illuminate\Support\Facades\DB;

class BookingTasks
{
    public function active(Booking $booking): bool
    {
        return in_array($booking->status,['checked_in','in_progress'],true);
    }

    /** Called only with booking row locked; immutable task keys make repeated generation safe. */
    public function generate(Booking $booking): void
    {
        if (!$this->active($booking)) return;
        $date=today()->toDateString();
        $hotel=$booking->service->type==='pet_hotel';
        if (!$hotel && DB::table('booking_tasks')->where('booking_id',$booking->id)->exists()) return;
        $tasks=$hotel?['basic_food_water'=>'Periksa dan catat pemberian makan/minum sesuai kebutuhan','basic_hygiene'=>'Periksa kebersihan tempat penitipan','basic_wellness'=>'Periksa kondisi dan keselamatan hewan']:['basic_grooming'=>'Pemeriksaan kondisi awal dan keamanan perawatan','basic_grooming_service'=>'Kerjakan perawatan yang dipesan','basic_grooming_final'=>'Periksa kondisi akhir sebelum serah terima'];
        foreach(PackageBenefits::TASK_FEATURES as $key) if(PackageBenefits::allowed($key,$booking->service->type)&&$booking->hasPackageCapability($key)) $tasks[$key]=PackageBenefits::LABELS[$key];
        if ($hotel && $booking->hasPackageCapability('monitoring_photo')) $tasks['monitoring_photo']='Dokumentasi foto perkembangan rutin';
        foreach($tasks as $key=>$title) DB::table('booking_tasks')->insertOrIgnore(['booking_id'=>$booking->id,'task_date'=>$date,'task_key'=>$key,'title'=>$title,'status'=>'pending','created_at'=>now(),'updated_at'=>now()]);
    }

    public function run(int $limit=20): int
    {
        $ids=Booking::where('status','checked_in')->whereHas('service',fn($q)=>$q->where('type','pet_hotel'))->whereNotIn('id',DB::table('booking_tasks')->where('task_date',today()->toDateString())->select('booking_id'))->orderBy('id')->limit(max(1,min(100,$limit)))->pluck('id');
        foreach($ids as $id) DB::transaction(function()use($id){$b=Booking::lockForUpdate()->find($id);if($b)$this->generate($b);},3);
        return $ids->count();
    }

    public function resolve(Booking $booking,int $id,int $actor,string $status,?string $note): void
    {
        DB::transaction(function()use($booking,$id,$actor,$status,$note){
            $b=Booking::lockForUpdate()->findOrFail($booking->id);abort_unless($this->active($b),422);
            $task=DB::table('booking_tasks')->where('id',$id)->where('booking_id',$b->id)->lockForUpdate()->first();abort_unless($task,404);abort_unless($task->status==='pending',409);
            // A photo task cannot be marked completed without a corresponding routine observation photo.
            if ($status==='completed' && $task->task_key==='monitoring_photo') {
                $hasPhoto=$b->monitoringUpdates()->whereDate('recorded_at',$task->task_date)->where('severity','normal')->whereNotNull('photo_path')->exists();
                abort_unless($hasPhoto,422,'Unggah dokumentasi monitoring rutin terlebih dahulu.');
            }
            DB::table('booking_tasks')->where('id',$id)->update(['status'=>$status,'note'=>$note,'completed_by'=>$actor,'resolved_at'=>now(),'updated_at'=>now()]);
            // Keep audit event names short to respect the database column limit.
            $event = $status === 'completed'
                ? 'Checklist: selesai'
                : 'Checklist: dilewati';

            $details = $task->title;

            if ($note !== null && trim($note) !== '') {
                $details .= "\nCatatan: ".$note;
            }

            BookingAudit::record($b, $event, $details);
        },3);
    }
}
