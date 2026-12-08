<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\GroomingHistory;
use App\Models\GroomingReminder;
use App\Models\MonitoringUpdate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'status' => [
                'nullable',
                'in:pending,confirmed,checked_in,in_progress,completed,cancelled,rejected',
            ],
            'type' => ['nullable', 'in:pet_hotel,grooming'],
            'from'=>['nullable','date_format:Y-m-d'], 'to'=>['nullable','date_format:Y-m-d'],
        ]);

        $query = Booking::with([
            'customer',
            'pet',
            'service',
            'schedule',
        ])
            ->withCount(['monitoringUpdates', 'groomingHistory'])
            ->latest();

        if (! empty($data['status'])) {
            $query->where('status', $data['status']);
        }

        if (! empty($data['type'])) {
            $query->whereHas(
                'service',
                fn (Builder $builder) => $builder->where('type', $data['type'])
            );
        }

        if(!empty($data['from'])&&!empty($data['to'])&&$data['from']>$data['to']) throw ValidationException::withMessages(['to'=>'Tanggal akhir harus sesudah tanggal awal.']);
        if(!empty($data['from'])) $query->where('created_at','>=',$data['from'].' 00:00:00');
        if(!empty($data['to'])) $query->where('created_at','<=',$data['to'].' 23:59:59');
        $search = trim($data['q'] ?? '');

        if ($search !== '') {
            preg_match('/^PC-0*(\d+)$/i', $search, $bookingNumber);

            $bookingId = ctype_digit($search)
                ? (int) $search
                : (isset($bookingNumber[1]) ? (int) $bookingNumber[1] : null);

            $query->where(function (Builder $matches) use ($search, $bookingId) {
                $matches
                    ->whereHas('customer', function (Builder $customer) use ($search) {
                        $customer
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    })
                    ->orWhereHas('pet', function (Builder $pet) use ($search) {
                        $pet->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('service', function (Builder $service) use ($search) {
                        $service->where('name', 'like', "%{$search}%");
                    });

                if ($bookingId) {
                    $matches->orWhere('id', $bookingId);
                }
            });
        }

        return view('admin.bookings.index', [
            'bookings' => $query->paginate(20)->withQueryString(),
        ]);
    }

    public function show(Booking $booking)
    {
        return view('admin.bookings.show', [
            'auditEvents'=>\App\Services\BookingAudit::timeline($booking),
            'booking' => $booking->load([
                'customer',
                'pet',
                'service',
                'schedule',
                'monitoringUpdates' => fn ($query) => $query->latest('recorded_at'),
                'groomingHistory',
            ]),
        ]);
    }

    public function update(Request $request, Booking $booking)
    {
        $data = $request->validate([
            'status' => [
                'required',
                'in:confirmed,checked_in,in_progress,completed,cancelled,rejected',
            ],
            'admin_note' => ['nullable', 'string', 'max:2000'],
            'grooming_notes' => ['nullable', 'string', 'max:2000'],
            'interval_days' => ['nullable', 'integer', 'between:1,365'],
            'cancel_reason'=>['nullable','string','max:500'],
            'handover_confirmed'=>['sometimes','accepted'],
            'no_show'=>['sometimes','accepted'],
        ]);

        DB::transaction(function () use ($booking, $data) {
            \App\Models\Service::orderBy('id')->lockForUpdate()->get(['id']);
            app(\App\Services\BusinessSettings::class)->apply(true);
            $locked = Booking::whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $data['status'] === 'confirmed'
                && $locked->payment_method
                && $locked->payment_method !== 'pay_at_store'
                && $locked->payment_status !== 'paid'
            ) {
                throw ValidationException::withMessages([
                    'status' => 'Booking online baru bisa dikonfirmasi setelah pembayaran berhasil.',
                ]);
            }

            abort_unless(
                array_key_exists($data['status'], app(\App\Services\BookingWorkflow::class)->actions($locked)),
                422,
                'Perubahan status booking tidak valid. Muat ulang detail booking dan coba lagi.'
            );

            if ($data['status'] === 'completed' && isset($locked->package_snapshot['eligibility'])) {
                if (empty($data['handover_confirmed'])) throw ValidationException::withMessages(['handover_confirmed'=>'Konfirmasi bahwa hewan telah diserahterimakan.']);
                \App\Services\BookingAudit::record($locked,'Serah terima hewan dikonfirmasi');
            }
            if (in_array($data['status'], ['checked_in','in_progress'],true) && isset($locked->package_snapshot['eligibility'])) {
                $start = $locked->scheduled_at ?? ($locked->check_in ? \Illuminate\Support\Carbon::parse($locked->check_in->toDateString().' '.config('booking.check_in_time')) : null);
                if ($start && now()->lt($start)) {
                    if (mb_strlen(trim($data['admin_note'] ?? '')) < 5) throw ValidationException::withMessages(['admin_note'=>'Isi alasan memulai layanan sebelum jadwal.']);
                    \App\Services\BookingAudit::record($locked,'Mulai layanan sebelum jadwal',$data['admin_note']);
                }
            }
            if (!empty($data['no_show'])) {
                $start=$locked->scheduled_at??($locked->check_in?\Illuminate\Support\Carbon::parse($locked->check_in->toDateString().' '.config('booking.check_in_time')):null);
                abort_unless($data['status']==='cancelled'&&$locked->status==='confirmed'&&$start&&$start->lte(now()),422,'No-show hanya untuk reservasi terkonfirmasi setelah jadwal mulai.');
                if (mb_strlen(trim($data['cancel_reason']??''))<5) throw ValidationException::withMessages(['cancel_reason'=>'Isi alasan no-show.']);
                $locked->no_show_at=now();
                \App\Services\BookingAudit::record($locked,'Pelanggan tidak hadir',$data['cancel_reason']);
            }
            if (in_array($data['status'],['checked_in','in_progress'],true)) {
                $type=$locked->service->type;
                $active=Booking::where('id','!=',$locked->id)->whereHas('service',fn($q)=>$q->where('type',$type))->where('status',$type==='pet_hotel'?'checked_in':'in_progress');
                $global=(int)config($type==='pet_hotel'?'booking.hotel_capacity':'booking.groomers');
                abort_if((clone $active)->count()>=$global || (clone $active)->where('service_id',$locked->service_id)->count()>=$locked->service->capacity,422,'Kapasitas aktual sedang penuh. Selesaikan serah terima terlebih dahulu.');
                $locked->service_started_at=$locked->service_started_at??now();
            }
            $locked->update([
                'status' => $data['status'],
                'admin_note' => $data['admin_note'] ?? null,
                'completed_at' => $data['status'] === 'completed'
                    ? now()
                    : $locked->completed_at,
            ]);

            if (in_array($data['status'], ['cancelled','rejected'], true)
                && (in_array($locked->payment_status,['paid','partially_refunded'],true) || ($locked->payment_method==='midtrans' && $locked->payment_order_id))) {
                $locked->update(['payment_review_required'=>true]);
            }

            if(in_array($data['status'],['cancelled','rejected'],true)) \App\Services\BookingAudit::record($locked,'Alasan pembatalan / penolakan',$data['cancel_reason']??'Tidak disebutkan');
            if (in_array($data['status'],['checked_in','in_progress'],true)) app(\App\Services\BookingTasks::class)->generate($locked);
            \App\Notifications\ServiceUpdate::deliver($locked, $data['status']);

            if (
                $data['status'] === 'completed'
                && $locked->service->type === 'grooming'
                && ! $locked->groomingHistory()->exists()
            ) {
                $interval = $data['interval_days']
                    ?? $locked->pet->grooming_interval_days
                    ?? $locked->service->default_reminder_interval_days
                    ?? 14;

                $doneAt = now();
                $dueAt = $doneAt->copy()->addDays((int) $interval);

                GroomingReminder::where('pet_id', $locked->pet_id)
                    ->whereNull('sent_at')
                    ->whereNull('cancelled_at')
                    ->get()
                    ->each(function (GroomingReminder $reminder): void {
                        $reminder->update([
                            'cancelled_at' => now(),
                        ]);
                    });

                $history = GroomingHistory::create([
                    'booking_id' => $locked->id,
                    'pet_id' => $locked->pet_id,
                    'service_id' => $locked->service_id,
                    'completed_at' => $doneAt,
                    'notes' => $data['grooming_notes'] ?? null,
                    'interval_days' => $interval,
                    'reminder_at' => $dueAt,
                ]);

                if ($locked->hasPackageCapability('grooming_reminder')) GroomingReminder::create([
                    'pet_id' => $locked->pet_id,
                    'grooming_history_id' => $history->id,
                    'due_at' => $dueAt,
                ]);
            }
        }, 3);

        return redirect()
            ->route('admin.bookings.show', $booking)
            ->with('success', 'Booking diperbarui.');
    }

    public function markCashPaid(Request $request, Booking $booking)
    {
        DB::transaction(function () use ($booking) {
            $locked = Booking::whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless(
                $locked->payment_method === 'pay_at_store',
                422,
                'Metode pembayaran booking ini bukan pembayaran di toko.'
            );

            abort_unless(
                ! in_array($locked->status, ['cancelled', 'rejected'], true),
                422,
                'Booking yang dibatalkan atau ditolak tidak bisa ditandai lunas.'
            );

            abort_unless(
                $locked->payment_status === 'unpaid',
                422,
                'Booking ini sudah lunas.'
            );

            $locked->update([
                'payment_status' => 'paid',
                'paid_at' => now(),
            ]);
            \App\Notifications\ServiceUpdate::deliver($locked,'cash_paid');
            app(\App\Services\NotificationOutbox::class)
                ->enqueue($locked, 'invoice');

            if ($locked->invoice_email_status === 'not_sent') {
                $locked->update([
                    'invoice_email_status' => 'queued',
                ]);
            }

        }, 3);

        return back()->with('success', 'Pembayaran tunai ditandai lunas.');
    }

    public function destroy(Request $request, Booking $booking)
    {
        $data = $request->validate(['delete_reason'=>['required','string','max:255'], 'archive_confirm'=>['accepted']]);
        $this->archiveBookings([$booking->id], $request->user()->id, $data['delete_reason']);
        return redirect()->route('admin.bookings.index')->with('success','Booking berhasil diarsipkan. Tidak ada refund otomatis.');
    }

    public function bulkDestroy(Request $request)
    {
        $data = $request->validate([
            'booking_ids'=>['required','array','min:1','max:100'],
            'booking_ids.*'=>['required','integer','distinct','exists:bookings,id'],
            'delete_reason'=>['required','string','max:255'], 'archive_confirm'=>['accepted'],
        ]);
        $count = $this->archiveBookings(array_map('intval',$data['booking_ids']), $request->user()->id, $data['delete_reason']);
        return redirect()->route('admin.bookings.index')->with('success',"$count booking berhasil diarsipkan. Tidak ada refund otomatis.");
    }

    private function archiveBookings(array $ids, int $admin, string $reason): int
    {
        return DB::transaction(function () use ($ids,$admin,$reason) {
            $bookings = Booking::whereIn('id',$ids)->orderBy('id')->lockForUpdate()->get();
            if ($bookings->count() !== count($ids)) throw ValidationException::withMessages(['booking_ids'=>'Ada booking yang sudah diarsipkan. Muat ulang halaman.']);
            if ($bookings->contains(fn ($booking) => in_array($booking->status, ['checked_in','in_progress'], true) || $booking->monitoringUpdates()->openAlerts()->exists())) {
                throw ValidationException::withMessages(['booking_ids'=>'Selesaikan serah terima dan tindak lanjut Health Alert sebelum mengarsipkan booking.']);
            }
            if ($bookings->contains(fn($b)=>$b->payment_review_required || DB::table('refund_requests')->where('booking_id',$b->id)->whereIn('status',['requested','under_review','approved','processing'])->exists())) throw ValidationException::withMessages(['booking_ids'=>'Selesaikan review finansial sebelum mengarsipkan booking.']);
            foreach ($bookings as $booking) {
                $history = $booking->groomingHistory()->first();
                if ($history) GroomingReminder::where('grooming_history_id',$history->id)->whereNull('cancelled_at')->get()->each(fn ($r)=>$r->update(['cancelled_at'=>now()]));
                DB::table('reminder_deliveries')->where('booking_id',$booking->id)->whereIn('state',['pending','failed','website_only'])->update(['state'=>'cancelled','updated_at'=>now()]);
                $booking->forceFill(['deleted_by'=>$admin,'delete_reason'=>$reason])->save();
                \App\Services\BookingAudit::record($booking,'Booking diarsipkan');
                $booking->delete();
            }
            return $bookings->count();
        },3);
    }

    public function storeMonitoring(Request $request, Booking $booking)
    {
        $data = $request->validate([
            'condition' => ['required','string','max:180'],
            'activity' => ['nullable','string','max:2000'],
            'meal_time' => ['nullable','date_format:H:i'],
            'photo' => ['nullable','image','mimes:jpg,jpeg,png,webp','max:5120'],
            'appetite' => ['required','in:normal,reduced,none,unknown'],
            'hydration' => ['required','in:normal,reduced,none,unknown'],
            'energy' => ['required','in:normal,reduced,unknown'],
            'severity' => ['required','in:normal,attention,urgent'],
            'action_note' => ['required_if:severity,attention,urgent','nullable','string','max:2000'],
        ]);
        if ($data['severity'] === 'normal' && (in_array($data['appetite'], ['reduced','none'], true) || in_array($data['hydration'], ['reduced','none'], true) || $data['energy'] === 'reduced')) {
            throw ValidationException::withMessages(['severity'=>'Pengamatan tidak normal membutuhkan penilaian perhatian atau mendesak.']);
        }
        $path = null;
        $bytes = null;
        $disk = config('filesystems.monitoring_disk', 'local');
        try {
            if (isset($data['photo'])) {
                abort_unless(in_array($disk, ['local','monitoring_private','database'], true), 503, 'Penyimpanan monitoring belum dikonfigurasi.');
                if ($disk === 'database') {
                    if ($data['photo']->getSize() > \App\Services\MonitoringPhotoStore::MAX_BYTES) throw ValidationException::withMessages(['photo'=>'Foto maksimal 2 MB.']);
                    $bytes = file_get_contents($data['photo']->getRealPath());
                    if ($bytes === false) throw ValidationException::withMessages(['photo'=>'Foto tidak dapat dibaca.']);
                    app(\App\Services\MonitoringPhotoStore::class)->validateBytes($bytes);
                } else {
                    $path = $data['photo']->store('monitoring', $disk);
                    if (!$path) throw ValidationException::withMessages(['photo'=>'Foto gagal disimpan. Coba lagi.']);
                }
            }
            DB::transaction(function () use ($booking, $request, $data, $path, $disk, $bytes) {
                $locked = Booking::whereKey($booking->id)->lockForUpdate()->firstOrFail();
                abort_unless($locked->service->type === 'pet_hotel' && $locked->status === 'checked_in', 422, 'Monitoring hanya tersedia selama penitipan aktif.');
                if (isset($data['photo']) && $data['severity']==='normal' && !$locked->hasPackageCapability('monitoring_photo')) throw ValidationException::withMessages(['photo'=>'Foto rutin tidak termasuk paket ini. Dokumentasi keselamatan tetap diperbolehkan.']);
                $update = $locked->monitoringUpdates()->create(array_merge(collect($data)->except('photo')->all(), [
                    'user_id'=>$request->user()->id, 'photo_path'=>$path, 'photo_disk'=>$path ? $disk : null, 'recorded_at'=>now(),
                ]));
                if ($bytes !== null) app(\App\Services\MonitoringPhotoStore::class)->put($update, $bytes);
                {
                    $event = $update->severity === 'normal' ? 'monitoring' : 'health';
                    $payload = [
                        'booking_id'=>$locked->id, 'monitoring_id'=>$update->id,
                        'title'=>$event === 'monitoring' ? 'Pembaruan monitoring hewan' : 'Pembaruan kondisi hewan: '.$update->severity_label,
                        'message'=>$event === 'monitoring' ? 'Petugas telah mencatat observasi rutin. Buka detail booking untuk melihat perkembangan hewan.' : 'Petugas mencatat kondisi yang membutuhkan perhatian. Buka detail booking untuk melihat pengamatan dan tindakan petugas.',
                        'event'=>$event, 'severity'=>$update->severity,
                    ];
                    if ($event==='health' && $locked->hasPackageCapability('premium_health')) $payload['title']='Health Alert premium: '.$update->severity_label;
                    $locked->customer->notify(new \App\Notifications\HealthObservation($payload));
                    if ($event!=='monitoring' || $locked->hasPackageCapability('routine_email')) app(\App\Services\NotificationOutbox::class)->enqueue($locked,$event,$payload);
                }
            });
        } catch (\Throwable $e) {
            if ($path) Storage::disk($disk)->delete($path);
            throw $e;
        }
        return back()->with('success','Pembaruan monitoring tersimpan. Untuk kondisi mendesak, hubungi pemilik dan dokter hewan secara langsung.');
    }

    public function monitoringPhoto(Request $request, MonitoringUpdate $update)
    {
        abort_unless(
            $request->user()->isAdmin()
            || $update->booking()
                ->where('user_id', $request->user()->id)
                ->exists(),
            404
        );

        $disk = $update->photo_disk ?? 'local';
        if ($disk === 'database') return app(\App\Services\MonitoringPhotoStore::class)->response($update);
        abort_unless(in_array($disk, ['local','monitoring_private'], true), 404);
        abort_unless(
            $update->photo_path && preg_match('~^monitoring/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)$~iD', $update->photo_path)
            && Storage::disk($disk)->exists($update->photo_path),
            404
        );

        $mime = ['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','webp'=>'image/webp'][strtolower(pathinfo($update->photo_path, PATHINFO_EXTENSION))] ?? null;
        abort_unless($mime, 404);
        return Storage::disk($disk)->response(
            $update->photo_path,
            null,
            ['Cache-Control' => 'private, no-store', 'Content-Type'=>$mime, 'X-Content-Type-Options'=>'nosniff']
        );
    }
}
