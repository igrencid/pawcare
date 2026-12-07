<?php
namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\{BusinessAudit,RefundManager,PaymentStatusService};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Crypt,DB};

class RefundIntakeController extends Controller
{
    public function submit(Request $request,Booking $booking)
    {
        abort_unless($booking->user_id===$request->user()->id,404);
        $data=$request->validate(['reason'=>'required|string|min:10|max:1000','consent'=>'required|accepted']);
        $this->intake($booking,$data['reason'],$request->user()->id);
        return back()->with('success','Pengajuan diterima. Dana belum dikembalikan.');
    }

    public function submitAdmin(Request $request,Booking $booking)
    {
        $data=$request->validate(['reason'=>'required|string|min:10|max:1000']);
        $this->intake($booking,$data['reason'],$booking->user_id);
        return redirect()->route('admin.refunds.index')->with('success','Pengajuan atas nama pelanggan tercatat. Tidak ada dana yang dipindahkan.');
    }

    private function intake(Booking $booking,string $reason,int $owner): void
    {
        DB::transaction(function()use($booking,$reason,$owner){
            $b=Booking::lockForUpdate()->findOrFail($booking->id);
            abort_unless($b->user_id===$owner,404);
            abort_unless($b->payment_status==='paid' && in_array($b->status,['confirmed','cancelled','rejected'],true),422,'Reservasi tidak memenuhi syarat pengajuan ini. Hubungi pengelola.');
            abort_if(DB::table('refund_requests')->where('booking_id',$b->id)->exists(),409,'Pengajuan sudah tercatat.');
            $id=DB::table('refund_requests')->insertGetId(['booking_id'=>$b->id,'user_id'=>$owner,'status'=>'requested','reason'=>$reason,'paid_amount'=>$b->total_price,'created_at'=>now(),'updated_at'=>now()]);
            BusinessAudit::record('refund.requested','booking:'.$b->id,['refund_id'=>$id]);
        },3);
    }

    public function index(Request $request)
    {
        $filters=$request->validate(['q'=>'nullable|string|max:100','status'=>'nullable|in:requested,under_review,approved,processing,completed,rejected']);
        $query=DB::table('refund_requests')->join('bookings','bookings.id','=','refund_requests.booking_id')->join('users','users.id','=','refund_requests.user_id');
        $refunds=$query->select('refund_requests.*','bookings.payment_status','bookings.payment_method','users.name as customer_name')
            ->when(!empty($filters['status']),fn($q)=>$q->where('refund_requests.status',$filters['status']))
            ->when(!empty($filters['q']),function($q)use($filters){$term=trim($filters['q']);$number=preg_replace('/^(RF|PC)-/i','',$term);$q->where(fn($search)=>$search->where('users.name','like','%'.$term.'%')->when(ctype_digit($number),fn($s)=>$s->orWhere('refund_requests.id',(int)$number)->orWhere('refund_requests.booking_id',(int)$number)));})
            ->orderByDesc('refund_requests.id')->paginate(20)->withQueryString();
        $counts=DB::table('refund_requests')->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total','status');
        return view('admin.refunds.index',compact('refunds','counts'));
    }

    public function show(int $id)
    {
        $refund=DB::table('refund_requests')->where('id',$id)->first();abort_unless($refund,404);
        $booking=Booking::withTrashed()->with(['customer','service','pet'])->findOrFail($refund->booking_id);
        $transaction=DB::table('refund_transactions')->where('refund_request_id',$id)->first();
        $destination=$refund->destination_encrypted?json_decode(Crypt::decryptString($refund->destination_encrypted),true,512,JSON_THROW_ON_ERROR):null;
        return response()->view('admin.refunds.show',compact('refund','booking','transaction','destination'))->header('Cache-Control','private, no-store');
    }

    public function review(Request $request,int $id,RefundManager $manager)
    {
        $data=$request->validate(['decision'=>'required|in:under_review,rejected,approved','note'=>'required|string|min:5|max:1000','amount'=>['required_if:decision,approved','nullable','regex:/^\d{1,12}(?:\.0{1,2})?$/D']]);
        if ($data['decision']==='approved') {
            $manager->approve($id,(string)$data['amount'],$data['note'],$request->user()->id);
            return back()->with('success','Nominal disetujui. Dana belum dipindahkan.');
        }
        $manager->locked($id,function($booking,$refund)use($data,$request){
            abort_unless(in_array($refund->status,['requested','under_review'],true),409);
            DB::table('refund_requests')->where('id',$refund->id)->update(['status'=>$data['decision'],'review_note'=>$data['note'],'reviewed_by'=>$request->user()->id,'reviewed_at'=>now(),'updated_at'=>now()]);
            BusinessAudit::record('refund.'.$data['decision'],'booking:'.$booking->id,['refund_id'=>$refund->id]);
        });
        return back()->with('success','Hasil review tersimpan. Tidak ada transfer dana.');
    }

    public function destination(Request $request,Booking $booking,RefundManager $manager)
    {
        abort_unless($booking->user_id===$request->user()->id,404);
        $data=$request->validate(['bank'=>'required|string|max:80','account'=>['required','regex:/^\d{5,30}$/D'],'holder'=>'required|string|max:120']);
        $id=DB::table('refund_requests')->where('booking_id',$booking->id)->where('user_id',$booking->user_id)->value('id');abort_unless($id,404);
        $manager->destination($id,$request->user()->id,$data);
        return back()->with('success','Rekening tujuan tersimpan secara aman.');
    }

    public function start(Request $request,int $id,RefundManager $manager)
    {
        $request->validate(['confirm'=>'required|accepted']);
        $manager->start($id);
        return back()->with('success','Proses tercatat. Periksa bukti atau rekonsiliasi sebelum menyatakan selesai.');
    }

    public function complete(Request $request,int $id,RefundManager $manager)
    {
        $data=$request->validate(['reference'=>'required|string|min:5|max:120','proof'=>'required|file|mimes:jpg,jpeg,png,pdf|max:2048','confirm'=>'required|accepted']);
        $file=$request->file('proof');$bytes=$file->get();$mime=$file->getMimeType();
        abort_unless(is_string($bytes)&&strlen($bytes)>0&&strlen($bytes)<=2097152&&in_array($mime,['image/jpeg','image/png','application/pdf'],true),422,'Bukti tidak valid.');
        $manager->completeManual($id,trim($data['reference']),$bytes,$mime,$request->user()->id);
        return back()->with('success','Pengembalian manual tercatat selesai.');
    }

    public function sync(int $id,RefundManager $manager,PaymentStatusService $payments)
    {
        $refund=DB::table('refund_requests')->where('id',$id)->first();abort_unless($refund,404);
        abort_unless(in_array($refund->execution_method,['midtrans','midtrans_dashboard'],true)&&in_array($refund->status,['processing','completed'],true),409);
        $booking=Booking::withTrashed()->findOrFail($refund->booking_id);
        try {$payments->reconcile($booking,'refund_sync',auth()->id());}
        catch (\Throwable $e) {return back()->withErrors(['refund'=>'Rekonsiliasi belum berhasil. Jangan ulangi transfer.']);}
        return back()->with('success','Status provider diperiksa. Lihat status pengembalian terbaru.');
    }

    public function proof(int $id)
    {
        $row=DB::table('refund_transactions')->where('refund_request_id',$id)->first();
        abort_unless($row && $row->proof_encrypted,404);
        $data=base64_decode(Crypt::decryptString($row->proof_encrypted),true);abort_unless($data!==false,404);
        $extension=match($row->proof_mime){'image/jpeg'=>'jpg','image/png'=>'png','application/pdf'=>'pdf',default=>abort(404)};
        return response($data,200,['Content-Type'=>'application/octet-stream','Content-Disposition'=>'attachment; filename="refund-'.$id.'.'.$extension.'"','Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
    }
}
