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
  $summary=['booking'=>(clone $query)->count(),'completed'=>(clone $query)->where('status','completed')->count(),'paid_value'=>(clone $query)->where('payment_status','paid')->sum('total_price'),'refund_review'=>(clone $query)->whereIn('payment_status',['refunded','partially_refunded'])->count()];
  if(($d['format']??null)==='csv') return response()->streamDownload(function()use($query){$f=fopen('php://output','w');fwrite($f,"\xEF\xBB\xBF");fputcsv($f,['Booking','Dibuat','Layanan','Status','Pembayaran','Nilai booking'],',','"','');$query->orderBy('id')->chunkById(200,function($rows)use($f){foreach($rows as $b){$name=$b->service?->name??'';if(preg_match('/^[\s]*[=+\-@]|^[\t\r\n]/u',$name))$name="'".$name;fputcsv($f,['PC-'.str_pad($b->id,5,'0',STR_PAD_LEFT),$b->created_at->toDateTimeString(),$name,$b->status,$b->payment_status,$b->total_price],',','"','');}});fclose($f);},'pawcare-'.$from.'-'.$to.'.csv',['Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'private, no-store']);
  $daily = (clone $query)->selectRaw('DATE(created_at) as day, COUNT(*) as total')->groupByRaw('DATE(created_at)')->orderBy('day')->get();
  $popular = (clone $query)->selectRaw('service_id, COUNT(*) as total')->groupBy('service_id')->orderByDesc('total')->limit(5)->get();
  $bookings=($d['format']??null)==='print'?$query->latest('id')->limit(500)->get():$query->latest('id')->paginate(25)->withQueryString();return view('admin.reports',compact('summary','bookings','from','to','daily','popular')+['print'=>($d['format']??null)==='print']);
 }
}
