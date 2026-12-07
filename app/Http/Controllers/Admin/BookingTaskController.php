<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\BookingTasks;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class BookingTaskController extends Controller {
 public function generate(Booking $booking,BookingTasks $tasks){
  DB::transaction(function()use($booking,$tasks){$b=Booking::lockForUpdate()->findOrFail($booking->id);abort_unless($tasks->active($b),422);$tasks->generate($b);},3);
  return back()->with('success','Checklist disinkronkan.');
 }
 public function resolve(Request $request,Booking $booking,int $id,BookingTasks $tasks){
  $data=$request->validate(['status'=>'required|in:completed,skipped','note'=>'required_if:status,skipped|nullable|string|max:1000']);
  $tasks->resolve($booking,$id,$request->user()->id,$data['status'],$data['note']??null);
  return back()->with('success','Checklist diperbarui.');
 }
}
