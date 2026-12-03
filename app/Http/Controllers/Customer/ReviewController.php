<?php
namespace App\Http\Controllers\Customer;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class ReviewController extends Controller {
 public function store(Request $r,Booking $booking){abort_unless($booking->user_id===$r->user()->id,404);$d=$r->validate(['rating'=>'required|integer|between:1,5','comment'=>'nullable|string|max:1000']);DB::transaction(function()use($r,$booking,$d){$b=Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();abort_unless($b->user_id===$r->user()->id&&$b->status==='completed',422);DB::table('service_reviews')->updateOrInsert(['booking_id'=>$b->id],['user_id'=>$b->user_id,'service_id'=>$b->service_id,'rating'=>$d['rating'],'comment'=>$d['comment']??null,'updated_at'=>now(),'created_at'=>now()]);});return back()->with('success','Ulasan disimpan.');}
}
