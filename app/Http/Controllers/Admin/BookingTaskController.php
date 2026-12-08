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
  try {
      $tasks->resolve($booking,$id,$request->user()->id,$data['status'],$data['note']??null);
  } catch (\Symfony\Component\HttpKernel\Exception\HttpExceptionInterface $e) {
      if (!in_array($e->getStatusCode(), [409, 422], true)) {
          throw $e;
      }

      $message = $e->getStatusCode() === 409
          ? 'Tugas ini sudah diproses. Periksa status terbaru.'
          : ($e->getMessage() ?: 'Checklist tidak dapat diperbarui pada status reservasi saat ini.');

      return back()->withErrors(['checklist' => $message]);
  }
  return back()->with('success','Checklist diperbarui.');
 }
}
