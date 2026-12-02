<?php
namespace App\Http\Controllers\Customer;
use App\Http\Controllers\Controller;
use App\Models\GroomingReminder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class GroomingReminderController extends Controller {
    public function index(Request $request) {
        $reminders = GroomingReminder::with(['pet','groomingHistory.service'])->whereHas('pet',fn($q)=>$q->where('user_id',$request->user()->id))->whereHas('groomingHistory.booking')->whereNull('cancelled_at')->orderBy('due_at')->paginate(10);
        $upcoming = $request->user()->bookings()->with(['pet','service'])->whereIn('status',['confirmed','checked_in','in_progress'])->orderByDesc('id')->paginate(10,['*'],'booking_page');
        $preferences = DB::table('reminder_preferences')->where('user_id',$request->user()->id)->first();
        $personal = DB::table('personal_reminders')->where('user_id',$request->user()->id)->where('state','!=','cancelled')->orderBy('due_at')->paginate(10,['*'],'personal_page');
        $pets = $request->user()->pets()->orderBy('name')->get(['id','name']);
        return view('customer.reminders.index',compact('reminders','upcoming','preferences','personal','pets'));
    }
    public function preferences(Request $request) {
        $data=$request->validate(['email_enabled'=>['required','boolean'],'website_enabled'=>['required','boolean']]);
        DB::table('reminder_preferences')->upsert([['user_id'=>$request->user()->id,'email_enabled'=>(bool)$data['email_enabled'],'website_enabled'=>(bool)$data['website_enabled'],'created_at'=>now(),'updated_at'=>now()]],['user_id'],['email_enabled','website_enabled','updated_at']);
        return back()->with('success','Preferensi pengingat disimpan.');
    }
    public function reschedule(Request $request, int $reminder) {
        $data=$request->validate(['due_at'=>['required','date_format:Y-m-d','after_or_equal:tomorrow','before_or_equal:'.today()->addDays(365)->toDateString()]]);
        DB::transaction(function() use($request,$reminder,$data) {
            $r=GroomingReminder::whereHas('pet',fn($q)=>$q->where('user_id',$request->user()->id))->whereHas('groomingHistory.booking')->lockForUpdate()->findOrFail($reminder);
            abort_if($r->cancelled_at,422);
            $r->update(['due_at'=>\Illuminate\Support\Carbon::parse($data['due_at'],config('app.timezone'))->setTime(9,0),'sent_at'=>null]);
        });
        return back()->with('success','Tanggal pengingat diperbarui.');
    }
    public function cancel(Request $request, int $reminder) {
        DB::transaction(function() use($request,$reminder) {
            $r = GroomingReminder::whereHas('pet',fn($q)=>$q->where('user_id',$request->user()->id))->lockForUpdate()->findOrFail($reminder);
            if (!$r->cancelled_at) $r->update(['cancelled_at'=>now()]);
        });
        return back()->with('success','Pengingat perawatan dinonaktifkan.');
    }
}
