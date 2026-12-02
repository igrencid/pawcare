<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\PaymentStatusService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Log};
class PaymentOperationsController extends Controller {
 public function index(){
  $bookings=Booking::withTrashed()->with(['customer','service'])->where('payment_method','midtrans')->orderByDesc('payment_review_required')->orderByDesc('id')->paginate(20);
  $deliveries=DB::table('notification_outbox')->whereIn('state',['pending','failed','review','sending'])->orderByDesc('id')->paginate(20,['*'],'delivery_page');
  return view('admin.payments.index',compact('bookings','deliveries'));
 }
 public function reconcile(Request $request,int $id,PaymentStatusService $service){
  $b=Booking::withTrashed()->findOrFail($id);
  abort_unless($b->payment_method==='midtrans'&&$b->payment_order_id,422);
  try{$service->reconcile($b,'admin',$request->user()->id);}
  catch(\Throwable $e){Log::warning('Manual payment check failed',['booking_id'=>$id,'exception_class'=>get_class($e)]);return back()->withErrors(['payment'=>'Status Midtrans belum dapat diverifikasi. Tidak ada perubahan pembayaran.']);}
  return back()->with('success','Status transaksi diperiksa melalui Midtrans.');
 }
}
