<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
class ReportController extends Controller {
 public function index(Request $r){
  $d=$r->validate(['from'=>'nullable|date_format:Y-m-d','to'=>'nullable|date_format:Y-m-d','format'=>'nullable|in:csv,print']);
  $from=$d['from']??today()->startOfMonth()->toDateString();$to=$d['to']??today()->toDateString();
  abort_if($from>$to||\Illuminate\Support\Carbon::parse($from)->diffInDays(\Illuminate\Support\Carbon::parse($to))>366,422,'Periode maksimal 366 hari.');
  $query=Booking::withTrashed()->whereBetween('created_at',[$from.' 00:00:00',$to.' 23:59:59'])->with(['service']);

  if(($d['format']??null)==='csv') return response()->streamDownload(function()use($query){$f=fopen('php://output','w');fwrite($f,"\xEF\xBB\xBF");fputcsv($f,['Booking','Dibuat','Layanan','Status','Pembayaran','Nilai booking'],',','"','');$query->orderBy('id')->chunkById(200,function($rows)use($f){foreach($rows as $b){$name=$b->service?->name??'';if(preg_match('/^[\s]*[=+\-@]|^[\t\r\n]/u',$name))$name="'".$name;fputcsv($f,['PC-'.str_pad($b->id,5,'0',STR_PAD_LEFT),$b->created_at->toDateTimeString(),$name,$b->status,$b->payment_status,$b->total_price],',','"','');}});fclose($f);},'pawcare-'.$from.'-'.$to.'.csv',['Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'private, no-store']);
  // CSV does not need dashboard aggregates. For HTML, use a single summary query.
  $totals=(clone $query)->withoutEagerLoads()->selectRaw("COUNT(*) AS booking, COUNT(CASE WHEN status = 'completed' THEN 1 END) AS completed, COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN total_price ELSE 0 END),0) AS paid_value, COUNT(CASE WHEN payment_status IN ('refunded','partially_refunded') THEN 1 END) AS refund_review")->first();
  $summary=['booking'=>(int)$totals->booking,'completed'=>(int)$totals->completed,'paid_value'=>$totals->paid_value,'refund_review'=>(int)$totals->refund_review];
  $byStatus = (clone $query)->withoutEagerLoads()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total','status');
  $daily = (clone $query)->withoutEagerLoads()->selectRaw('DATE(created_at) as day, COUNT(*) as total')->groupByRaw('DATE(created_at)')->orderBy('day')->get();
  $popular = (clone $query)->selectRaw('service_id, COUNT(*) as total')->groupBy('service_id')->orderByDesc('total')->limit(5)->get();
  $bookings=($d['format']??null)==='print'?$query->latest('id')->limit(500)->get():$query->latest('id')->paginate(25)->withQueryString();return view('admin.reports',compact('summary','bookings','from','to','daily','popular','byStatus')+['print'=>($d['format']??null)==='print']);
 }
}
