<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Booking, MonitoringUpdate};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class HealthAlertController extends Controller {
    public function index(Request $request) {
        $filter = $request->validate(['state'=>['nullable','in:open,resolved']])['state'] ?? 'open';
        $alerts = MonitoringUpdate::whereIn('severity',['attention','urgent'])->whereHas('booking')
            ->with(['booking.pet','booking.customer','author'])
            ->when($filter === 'open', fn($q)=>$q->whereNull('resolved_at'), fn($q)=>$q->whereNotNull('resolved_at'))
            ->orderByRaw("CASE WHEN severity = 'urgent' THEN 0 ELSE 1 END")->latest('recorded_at')->paginate(20)->withQueryString();
        return view('admin.health.index',compact('alerts','filter'));
    }
    public function resolve(Request $request, MonitoringUpdate $update) {
        $data=$request->validate(['resolution_note'=>['required','string','max:2000']]);
        DB::transaction(function() use($request,$update,$data) {
            $booking=Booking::whereKey($update->booking_id)->lockForUpdate()->firstOrFail();
            $locked=$booking->monitoringUpdates()->whereKey($update->id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($locked->severity,['attention','urgent'],true) && !$locked->resolved_at,422,'Peringatan tidak aktif.');
            $locked->update(['resolved_at'=>now(),'resolved_by'=>$request->user()->id,'resolution_note'=>$data['resolution_note']]);
            $payload=['booking_id'=>$booking->id,'monitoring_id'=>$locked->id,'event'=>'health_resolved','title'=>'Tindak lanjut kondisi hewan dicatat','message'=>'Petugas telah mencatat tindak lanjut. Buka detail booking untuk informasi terbaru.'];
            $booking->customer->notify(new \App\Notifications\HealthObservation($payload));
            app(\App\Services\NotificationOutbox::class)->enqueue($booking,'health_resolved',$payload);
        });
        return back()->with('success','Tindak lanjut tersimpan.');
    }
}
