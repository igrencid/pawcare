<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
class ResendWebhookController extends Controller {
 public function __invoke(Request $request){
  $secret=(string)config('services.resend.webhook_secret');
  $id=(string)$request->header('svix-id');$timestamp=(string)$request->header('svix-timestamp');$signature=(string)$request->header('svix-signature');
  abort_unless(str_starts_with($secret,'whsec_')&&$id!==''&&strlen($id)<=255&&ctype_digit($timestamp)&&abs(time()-(int)$timestamp)<=300,401);
  $key=base64_decode(substr($secret,6),true);abort_unless($key!==false&&strlen($key)>=16,401);
  $expected=base64_encode(hash_hmac('sha256',$id.'.'.$timestamp.'.'.$request->getContent(),$key,true));
  $valid=false;foreach(explode(' ',$signature) as $part){if(str_starts_with($part,'v1,')&&hash_equals($expected,substr($part,3)))$valid=true;}
  abort_unless($valid,401);
  $type=$request->input('type');$provider=$request->input('data.email_id');
  if(!in_array($type,['email.sent','email.delivered','email.delivery_delayed','email.bounced','email.complained','email.failed','email.suppressed'],true))return response()->json(['ignored'=>true]);
  abort_unless(is_string($provider)&&$provider!==''&&strlen($provider)<=255,422);
  DB::table('email_provider_events')->insertOrIgnore(['event_id'=>$id,'provider_id'=>$provider,'event_type'=>$type,'occurred_at'=>Carbon::parse($request->input('created_at'))->setTimezone(config('app.timezone')),'created_at'=>now(),'updated_at'=>now()]);
  return response()->json(['ok'=>true]);
 }
}
