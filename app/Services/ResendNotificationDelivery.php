<?php
namespace App\Services;
use Illuminate\Support\Facades\{DB,Http};
class ResendNotificationDelivery {
 /** Only definite rejections are retryable; ambiguous results require review. */
 public function send(string $eventKey,string $category,int $reference,string $recipient,array $payload,string $url):array {
  $existing=DB::table('email_delivery_records')->where('event_key',$eventKey)->first();
  if($existing)return ['state'=>'sent','id'=>$existing->provider_id];
  $key=config('services.resend.key');
  if(!$key||!filter_var($recipient,FILTER_VALIDATE_EMAIL))return ['state'=>'failed','error'=>'Missing mail configuration or invalid address'];
  try{
   $response=Http::withToken($key)->withHeaders(['Idempotency-Key'=>hash('sha256',$eventKey)])->connectTimeout(3)->timeout(10)->post('https://api.resend.com/emails',[
    'from'=>config('mail.from.name').' <'.config('mail.from.address').'>','to'=>[$recipient], 'subject'=>$payload['title'],
    'text'=>$payload['message']."\n\n".$url,'html'=>view('emails.v8-notification',['payload'=>$payload,'url'=>$url])->render(),
   ]);
   if(!$response->successful())return ['state'=>$response->serverError()||in_array($response->status(),[408,409])?'review':'failed','error'=>'Resend HTTP '.$response->status()];
   $id=$response->json('id'); if(!is_string($id)||!$id)return ['state'=>'review','error'=>'Missing provider receipt'];
   DB::table('email_delivery_records')->insertOrIgnore(['event_key'=>$eventKey,'category'=>$category,'reference_id'=>$reference,'provider_id'=>$id,'created_at'=>now(),'updated_at'=>now()]);
   return ['state'=>'sent','id'=>$id];
  }catch(\Throwable $e){return ['state'=>'review','error'=>'Uncertain provider response'];}
 }
}
