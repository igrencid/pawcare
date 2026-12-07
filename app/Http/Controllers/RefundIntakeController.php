<?php
namespace App\Http\Controllers;
use App\Models\Booking;
use App\Services\BusinessAudit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class RefundIntakeController extends Controller {
 public function submit(Request $request,Booking $booking){
  abort_unless($booking->user_id===$request->user()->id,404);
  $data=$request->validate(['reason'=>'required|string|min:10|max:1000','consent'=>'required|accepted']);
  DB::transaction(function()use($booking,$data,$request){
   $b=Booking::lockForUpdate()->findOrFail($booking->id);
   abort_unless($b->user_id===$request->user()->id,404);
   abort_unless($b->payment_status==='paid'&&in_array($b->status,['confirmed','cancelled','rejected'],true),422,'Reservasi tidak memenuhi syarat pengajuan ini. Hubungi pengelola.');
   abort_if(DB::table('refund_requests')->where('booking_id',$b->id)->exists(),409,'Pengajuan sudah tercatat.');
   DB::table('refund_requests')->insert(['booking_id'=>$b->id,'user_id'=>$b->user_id,'status'=>'requested','reason'=>$data['reason'],'paid_amount'=>$b->total_price,'created_at'=>now(),'updated_at'=>now()]);
   BusinessAudit::record('refund.requested','booking:'.$b->id);
  },3);
  return back()->with('success','Pengajuan diterima. Dana belum dikembalikan.');
 }
 public function index(Request $request){
  $refunds=DB::table('refund_requests')->join('bookings','bookings.id','=','refund_requests.booking_id')->select('refund_requests.*','bookings.payment_status')->orderByDesc('refund_requests.id')->paginate(20);
  return view('admin.refunds.index',compact('refunds'));
 }
 public function review(Request $request,int $id){
  $data=$request->validate(['decision'=>'required|in:under_review,rejected','note'=>'required|string|min:5|max:1000']);
  DB::transaction(function()use($id,$data,$request){
   $r=DB::table('refund_requests')->where('id',$id)->lockForUpdate()->first();abort_unless($r,404);
   abort_unless(in_array($r->status,['requested','under_review'],true),409);
   DB::table('refund_requests')->where('id',$id)->update(['status'=>$data['decision'],'review_note'=>$data['note'],'reviewed_by'=>$request->user()->id,'reviewed_at'=>now(),'updated_at'=>now()]);
   BusinessAudit::record('refund.'.$data['decision'],'booking:'.$r->booking_id);
  },3);
  return back()->with('success','Hasil review tersimpan. Tidak ada transfer dana.');
 }
}
