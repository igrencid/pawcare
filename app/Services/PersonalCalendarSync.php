<?php
namespace App\Services;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\{DB,Http,Log,Schema};
class PersonalCalendarSync {
 public function syncForUser(User $user): void {
  if(!$user->google_calendar_refresh_token||!Schema::hasColumn('personal_reminders','calendar_sync_state'))return;
  $rows=DB::table('personal_reminders')->where('user_id',$user->id)->where(function($q){$q->whereIn('state',['pending','failed','review','sending'])->where('due_at','>',now())->orWhere(fn($q)=>$q->where('state','cancelled')->whereNotNull('calendar_event_id'));})->where(fn($q)=>$q->whereNull('calendar_sync_state')->orWhere('calendar_sync_state','!=','synced'))->orderBy('id')->limit(10)->get();
  if($rows->isEmpty())return;
  try{$token=app(GoogleCalendarSyncService::class)->getAccessToken($user);}catch(\Throwable $e){Log::warning('Personal calendar authorization failed',['user_id'=>$user->id]);return;}
  $started=microtime(true);
  foreach($rows as $r){if(microtime(true)-$started>15)break;
   // Stable event IDs; version check prevents marking an edited reminder as synced.
   $id=$r->calendar_event_id??hash('sha256','pawcare-personal-'.$r->id.'-'.$r->user_id);
   $url='https://www.googleapis.com/calendar/v3/calendars/primary/events';$state='failed';
   try{
    if($r->state==='cancelled'){$response=Http::withToken($token)->connectTimeout(2)->timeout(5)->delete($url.'/'.$id);if($response->successful()||$response->status()===404)$state='synced';}
    else{$start=Carbon::parse($r->due_at,'Asia/Jakarta');$event=['id'=>$id,'summary'=>$r->title,'description'=>'Pengingat PawCare, bukan reservasi.','start'=>['dateTime'=>$start->toRfc3339String(),'timeZone'=>'Asia/Jakarta'],'end'=>['dateTime'=>$start->copy()->addMinutes(30)->toRfc3339String(),'timeZone'=>'Asia/Jakarta'],'reminders'=>['useDefault'=>false,'overrides'=>[['method'=>'popup','minutes'=>(int)$r->lead_minutes]]]];
     $response=Http::withToken($token)->connectTimeout(2)->timeout(5)->patch($url.'/'.$id,$event);if($response->status()===404)$response=Http::withToken($token)->connectTimeout(2)->timeout(5)->post($url,$event);if($response->successful())$state='synced';
    }
   }catch(\Throwable $e){Log::warning('Personal calendar sync failed',['reminder_id'=>$r->id]);}
   // Keep stable ID even on an ambiguous result so a later cancel can delete it.
   DB::table('personal_reminders')->where('id',$r->id)->where('revision',$r->revision)->where('due_at',$r->due_at)->where('state',$r->state)->update(['calendar_event_id'=>$r->state==='cancelled'&&$state==='synced'?null:$id,'calendar_sync_state'=>$state]);
  }
 }
}
