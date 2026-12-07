<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class OperationsController extends Controller
{
    public function calendar(Request $request)
    {
        $filters = $request->validate(['date'=>'nullable|date_format:Y-m-d','type'=>'nullable|in:pet_hotel,grooming','status'=>'nullable|in:pending,confirmed,checked_in,in_progress,completed']);
        $date = $filters['date'] ?? today()->toDateString();
        $start = Carbon::parse($date)->startOfDay();
        $end = $start->copy()->addDay();
        $month = $start->copy()->startOfMonth();
        $nextMonth = $month->copy()->addMonth();
        $base = Booking::query()->whereNotIn('status',['cancelled','rejected'])
            ->when(!empty($filters['type']),fn($q)=>$q->whereHas('service',fn($s)=>$s->where('type',$filters['type'])))
            ->when(!empty($filters['status']),fn($q)=>$q->where('status',$filters['status']));
        $bookings = (clone $base)->with(['pet','service','customer'])
            ->where(fn($q)=>$q->where(fn($q)=>$q->where('scheduled_at','>=',$start)->where('scheduled_at','<',$end))
                ->orWhere(fn($q)=>$q->whereNull('scheduled_at')->where('check_in','<',$end->toDateString())->where('check_out','>=',$date)))
            ->orderBy('scheduled_at')->orderBy('id')->paginate(30)->withQueryString();
        // Count dated actions, not occupancy. Three grouped queries, never one query per day.
        $events = [];
        foreach (['scheduled_at','check_in','check_out'] as $column) {
            $query = (clone $base)->where($column,'>=',$month->toDateString())->where($column,'<',$nextMonth->toDateString());
            if ($column !== 'scheduled_at') $query->whereNull('scheduled_at');
            foreach ($query->selectRaw("DATE($column) AS event_date, COUNT(*) AS total")->groupByRaw("DATE($column)")->get() as $row) {
                $events[$row->event_date] = ($events[$row->event_date] ?? 0) + (int)$row->total;
            }
        }
        return view('admin.operations.calendar',compact('bookings','date','start','month','events','filters'));
    }

    public function audit(Request $request)
    {
        $filters = $request->validate(['q'=>'nullable|string|max:120','action'=>'nullable|in:service,facility,business','from'=>'nullable|date_format:Y-m-d','to'=>['nullable','date_format:Y-m-d',...($request->filled('from')?['after_or_equal:from']:[])]]);
        $search = trim($filters['q'] ?? '');
        $events = DB::table('business_audit_events')->leftJoin('users','users.id','=','business_audit_events.actor_id')
            ->select('business_audit_events.*','users.name as actor')
            ->when($search!=='',fn($q)=>$q->where(fn($x)=>$x->where('users.name','like','%'.$search.'%')->orWhere('business_audit_events.subject','like','%'.$search.'%')))
            ->when(!empty($filters['action']),fn($q)=>$q->where('business_audit_events.action','like',$filters['action'].'.%'))
            ->when(!empty($filters['from']),fn($q)=>$q->where('business_audit_events.created_at','>=',$filters['from'].' 00:00:00'))
            ->when(!empty($filters['to']),fn($q)=>$q->where('business_audit_events.created_at','<',Carbon::parse($filters['to'])->addDay()->startOfDay()))
            ->latest('business_audit_events.id')->paginate(30)->withQueryString();
        return view('admin.operations.audit',compact('events'));
    }
}
