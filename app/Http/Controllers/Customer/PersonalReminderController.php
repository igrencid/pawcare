<?php
namespace App\Http\Controllers\Customer;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class PersonalReminderController extends Controller {
 public function store(Request $request) { return $this->save($request,null); }
 public function update(Request $request,int $id) { return $this->save($request,$id); }
 private function save(Request $request,?int $id) {
  $d=$request->validate(['pet_id'=>'required|integer','title'=>'required|string|max:120','date'=>'required|date_format:Y-m-d','time'=>'required|date_format:H:i','lead_minutes'=>'required|integer|in:60,120,1440','repeat_rule'=>'required|in:once,weekly,monthly']);
  $pet=$request->user()->pets()->findOrFail($d['pet_id']);
  $due=Carbon::createFromFormat('Y-m-d H:i',$d['date'].' '.$d['time'],'Asia/Jakarta')->setSecond(0);
  if($due->lte(now())||$due->gt(now()->addYear())) throw ValidationException::withMessages(['date'=>'Pilih jadwal mendatang dalam satu tahun.']);
  $notify=$due->copy()->subMinutes($d['lead_minutes']);
  DB::transaction(function()use($request,$id,$d,$pet,$due,$notify){
   $values=['user_id'=>$request->user()->id,'pet_id'=>$pet->id,'title'=>$d['title'],'due_at'=>$due,'notify_at'=>$notify,'lead_minutes'=>$d['lead_minutes'],'repeat_rule'=>$d['repeat_rule'],'revision'=>(string)\Illuminate\Support\Str::uuid(),'state'=>'pending','attempts'=>0,'available_at'=>$notify->isPast()?now():$notify,'claimed_at'=>null,'website_sent_at'=>null,'sent_at'=>null,'provider_id'=>null,'calendar_sync_state'=>'pending','updated_at'=>now()];
   if($id===null){ \App\Models\User::whereKey($request->user()->id)->lockForUpdate()->firstOrFail(); if(DB::table('personal_reminders')->where('user_id',$request->user()->id)->whereIn('state',['pending','failed','review','sending'])->count()>=30) throw ValidationException::withMessages(['title'=>'Maksimal 30 pengingat aktif. Batalkan pengingat lama terlebih dahulu.']); DB::table('personal_reminders')->insert($values+['created_at'=>now()]); return; }
   $row=DB::table('personal_reminders')->where('user_id',$request->user()->id)->lockForUpdate()->find($id); abort_unless($row,404); abort_if(in_array($row->state,['sending','review']),409,'Pengiriman sedang diproses atau perlu pemeriksaan.');
   DB::table('personal_reminders')->where('id',$id)->update($values);
  });
  return back()->with('success','Pengingat disimpan. Email dijadwalkan sebelum waktu perawatan.');
 }
 public function cancel(Request $request,int $id){
  DB::transaction(function()use($request,$id){$row=DB::table('personal_reminders')->where('user_id',$request->user()->id)->lockForUpdate()->find($id); abort_unless($row,404); abort_if($row->state==='sending',409,'Pengiriman sedang berlangsung.'); DB::table('personal_reminders')->where('id',$id)->update(['state'=>'cancelled','calendar_sync_state'=>'pending','updated_at'=>now()]);});
  return back()->with('success','Pengingat dibatalkan.');
 }
}
