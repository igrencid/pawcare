<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
class OperationsController extends Controller {
 public function calendar(Request $request){
  $date=$request->validate(['date'=>'nullable|date_format:Y-m-d'])['date']??today()->toDateString();
  $start=Carbon::parse($date)->startOfDay();$end=$start->copy()->addDay();
  $bookings=Booking::with(['pet','service'])->whereNotIn('status',['cancelled','rejected'])->where(fn($q)=>$q->where(fn($q)=>$q->where('scheduled_at','>=',$start)->where('scheduled_at','<',$end))->orWhere(fn($q)=>$q->whereNull('scheduled_at')->where('check_in','<=',$date)->where('check_out','>=',$date)))->orderBy('scheduled_at')->orderBy('id')->paginate(30)->withQueryString();
  return view('admin.operations.calendar',compact('bookings','date'));
 }
 public function audit(){return view('admin.operations.audit',['events'=>DB::table('business_audit_events')->leftJoin('users','users.id','=','business_audit_events.actor_id')->select('business_audit_events.*','users.name as actor')->latest('business_audit_events.id')->paginate(30)]);}
}
