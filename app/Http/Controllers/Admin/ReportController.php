<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class ReportController extends Controller {
 public function index(Request $r){
  $d=$r->validate(['from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d','format'=>'nullable|in:csv,print,refund_csv']);
  $from=$d['from']??today()->startOfMonth()->toDateString();$to=$d['to']??today()->toDateString();
  abort_if($from>$to||\Illuminate\Support\Carbon::parse($from)->diffInDays(\Illuminate\Support\Carbon::parse($to))>366,422,'Periode maksimal 366 hari.');
  $query=Booking::withTrashed()->whereBetween('created_at',[$from.' 00:00:00',$to.' 23:59:59'])->with(['service']);

  $period=[$from.' 00:00:00',$to.' 23:59:59'];
  $ledger=DB::table('refund_transactions')->join('refund_requests','refund_requests.id','=','refund_transactions.refund_request_id')->whereBetween('refund_transactions.confirmed_at',$period);
  if(($d['format']??null)==='refund_csv') {
   abort_unless($r->user()->can('manage-refunds'),403);
   return response()->streamDownload(function()use($ledger){
    $f=fopen('php://output','w');fwrite($f,"\xEF\xBB\xBF");fputcsv($f,['Refund','Booking','Metode','Nominal','Dikonfirmasi'],',','"','');
    $ledger->select('refund_transactions.id','refund_transactions.refund_request_id','refund_requests.booking_id','refund_transactions.method','refund_transactions.amount','refund_transactions.confirmed_at')->chunkById(200,function($rows)use($f){foreach($rows as $row)fputcsv($f,['RF-'.$row->refund_request_id,'PC-'.$row->booking_id,$row->method,$row->amount,$row->confirmed_at],',','"','');},'refund_transactions.id','id');fclose($f);
   },'pawcare-refund-'.$from.'-'.$to.'.csv',['Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'private, no-store']);
  }
  if(($d['format']??null)==='csv') return response()->streamDownload(function()use($query){$f=fopen('php://output','w');fwrite($f,"\xEF\xBB\xBF");fputcsv($f,['Booking','Dibuat','Layanan','Status','Pembayaran','Nilai booking'],',','"','');$query->orderBy('id')->chunkById(200,function($rows)use($f){foreach($rows as $b){$name=$b->service?->name??'';if(preg_match('/^[\s]*[=+\-@]|^[\t\r\n]/u',$name))$name="'".$name;fputcsv($f,['PC-'.str_pad($b->id,5,'0',STR_PAD_LEFT),$b->created_at->toDateTimeString(),$name,$b->status,$b->payment_status,$b->total_price],',','"','');}});fclose($f);},'pawcare-'.$from.'-'.$to.'.csv',['Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'private, no-store']);
  // CSV does not need dashboard aggregates. For HTML, use a single summary query.
  $totals=(clone $query)->withoutEagerLoads()->selectRaw("COUNT(*) AS booking, COUNT(CASE WHEN status = 'completed' THEN 1 END) AS completed, COALESCE(SUM(CASE WHEN payment_status IN ('paid','refunded','partially_refunded') THEN total_price ELSE 0 END),0) AS paid_value, COUNT(CASE WHEN payment_status IN ('refunded','partially_refunded') THEN 1 END) AS refund_review")->first();
  $summary=['booking'=>(int)$totals->booking,'completed'=>(int)$totals->completed,'paid_value'=>$totals->paid_value,'refund_review'=>(int)$totals->refund_review];
  // Cash-flow periods use actual recorded dates, not booking creation dates.
  $received=(float)Booking::withTrashed()->whereIn('payment_status',['paid','refunded','partially_refunded'])->whereBetween('paid_at',$period)->sum('total_price');
  $returned=(float)(clone $ledger)->sum('refund_transactions.amount');
  $unmatched=Booking::withTrashed()->whereIn('payment_status',['refunded','partially_refunded'])->whereNotIn('id',DB::table('refund_requests')->join('refund_transactions','refund_transactions.refund_request_id','=','refund_requests.id')->select('refund_requests.booking_id'))->count();
  $undated=Booking::withTrashed()->whereIn('payment_status',['paid','refunded','partially_refunded'])->whereNull('paid_at')->count();
  $financial=['received'=>$received,'returned'=>$returned,'net'=>$received-$returned,'unmatched'=>$unmatched,'undated'=>$undated,'processing'=>DB::table('refund_requests')->whereIn('status',['approved','processing'])->sum('approved_amount')];
  $byStatus = (clone $query)->withoutEagerLoads()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total','status');
  $daily = (clone $query)->withoutEagerLoads()->selectRaw('DATE(created_at) as day, COUNT(*) as total')->groupByRaw('DATE(created_at)')->orderBy('day')->get();
  $popular = (clone $query)->selectRaw('service_id, COUNT(*) as total')->groupBy('service_id')->orderByDesc('total')->limit(5)->get();
  $bookings=($d['format']??null)==='print'?$query->latest('id')->limit(500)->get():$query->latest('id')->paginate(25)->withQueryString();return view('admin.reports',compact('summary','bookings','from','to','daily','popular','byStatus','financial')+['print'=>($d['format']??null)==='print']);
 }
}
