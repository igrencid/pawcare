<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Pet;
use App\Models\Service;
use App\Services\BookingAvailability;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
class BookingArchiveController extends Controller {
    public function index() {
        $bookings = Booking::onlyTrashed()->with(['customer','pet','service'])->orderByDesc('deleted_at')->paginate(20);
        return view('admin.bookings.archive',compact('bookings'));
    }
    public function restore(Request $request, int $id, BookingAvailability $availability) {
        DB::transaction(function () use ($id,$availability) {
            // Same capacity lock ordering as the booking creation flow.
            Service::orderBy('id')->lockForUpdate()->get(['id']);
            app(\App\Services\BusinessSettings::class)->apply(true);
            $candidate = Booking::onlyTrashed()->findOrFail($id);
            $pet = Pet::whereKey($candidate->pet_id)->lockForUpdate()->first();
            $booking = Booking::onlyTrashed()->whereKey($id)->lockForUpdate()->firstOrFail();
            if (in_array($booking->status,['checked_in','in_progress'],true)) throw ValidationException::withMessages(['booking'=>'Booking yang diarsipkan saat layanan berlangsung tidak dapat dipulihkan otomatis. Buat reservasi baru jika diperlukan.']);
            if (in_array($booking->status,['pending','confirmed'],true)) {
                if (!$pet || !$booking->service || in_array($booking->payment_status,['refunded','partially_refunded','failed','expired'],true)) throw ValidationException::withMessages(['booking'=>'Hewan, paket atau pembayaran tidak memenuhi syarat pemulihan.']);
                if ($booking->status==='confirmed' && $booking->payment_method!=='pay_at_store' && $booking->payment_status!=='paid') throw ValidationException::withMessages(['booking'=>'Pembayaran booking online belum lunas.']);
                $service=$booking->service;
                if ($booking->isDayCare()) {
                    if (!$service->isDayCare() || !$booking->reserved_until) throw ValidationException::withMessages(['booking'=>'Paket Day Care berubah atau jadwal tidak lengkap.']);
                    $availability->assertAvailable($service,['daycare_date'=>$booking->scheduled_at->toDateString(),'daycare_start'=>$booking->scheduled_at->format('H:i'),'daycare_end'=>$booking->reserved_until->format('H:i')],$pet);
                } elseif ($service->isDayCare()) {
                    throw ValidationException::withMessages(['booking'=>'Reservasi Day Care lama menggunakan tarif menginap. Buat booking baru.']);
                } elseif ($service->type==='grooming') {
                    if (!$booking->scheduled_at || $booking->scheduled_at->isPast()) throw ValidationException::withMessages(['booking'=>'Jadwal grooming sudah lewat.']);
                    $timing=$availability->assertAvailable($service,['grooming_date'=>$booking->scheduled_at->format('Y-m-d'),'grooming_time'=>$booking->scheduled_at->format('H:i')],$pet);
                    $booking->forceFill($timing)->save();
                } elseif ($service->type==='pet_hotel') {
                    if (!$booking->check_in || !$booking->check_out || $booking->check_in->lt(today()) || $booking->check_out->lte($booking->check_in)) throw ValidationException::withMessages(['booking'=>'Tanggal penitipan sudah lewat atau tidak valid.']);
                    $availability->assertAvailable($service,['check_in'=>$booking->check_in->toDateString(),'check_out'=>$booking->check_out->toDateString()],$pet);
                } else throw ValidationException::withMessages(['booking'=>'Jenis layanan tidak didukung untuk pemulihan otomatis.']);
                if ($booking->payment_status==='paid' && $booking->status==='pending') $booking->forceFill(['status'=>'confirmed'])->save();
            } elseif (!in_array($booking->status,['completed','cancelled','rejected'],true)) throw ValidationException::withMessages(['booking'=>'Status tidak dapat dipulihkan otomatis.']);
            $booking->restore();
            \App\Services\BookingAudit::record($booking,'Booking dipulihkan');
        },3);
        return back()->with('success','Booking dipulihkan. Pengingat perawatan yang dibatalkan tidak diaktifkan kembali.');
    }
}
