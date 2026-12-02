@extends('layouts.app')

@section('title', 'Kelola booking PC-' . str_pad($booking->id, 5, '0', STR_PAD_LEFT))

@section('content')
@include('admin.bookings.action-styles')
@php
    $statusStyles = [
        'pending' => 'admin-booking-status-pending',
        'confirmed' => 'admin-booking-status-confirmed',
        'checked_in' => 'admin-booking-status-active',
        'in_progress' => 'admin-booking-status-active',
        'completed' => 'admin-booking-status-done',
        'cancelled' => 'admin-booking-status-cancelled',
        'rejected' => 'admin-booking-status-cancelled',
    ];
    $isHotel = $booking->service->type === 'pet_hotel';
    $availableActions = app(\App\Services\BookingWorkflow::class)->actions($booking);
    $steps = $isHotel
        ? [
            ['key' => 'pending', 'title' => 'Menunggu konfirmasi'],
            ['key' => 'confirmed', 'title' => 'Terkonfirmasi'],
            ['key' => 'checked_in', 'title' => $booking->isDayCare() ? 'Sedang dititipkan' : 'Sedang menginap'],
            ['key' => 'completed', 'title' => 'Selesai'],
        ]
        : [
            ['key' => 'pending', 'title' => 'Menunggu konfirmasi'],
            ['key' => 'confirmed', 'title' => 'Terkonfirmasi'],
            ['key' => 'in_progress', 'title' => 'Sedang diproses'],
            ['key' => 'completed', 'title' => 'Selesai'],
        ];
    $currentStep = collect($steps)->search(fn ($step) => $step['key'] === $booking->status);
    $currentStep = $currentStep === false ? -1 : $currentStep;
    $nights = $isHotel && $booking->check_in && $booking->check_out
        ? max(1, $booking->check_in->diffInDays($booking->check_out))
        : 1;
    $unitLabel = $booking->isDayCare() ? '1 sesi' : ($isHotel ? $nights . ' malam' : '1 layanan');
    $scheduleLabel = $booking->isDayCare() ? ($booking->scheduled_at->format('d M Y, H:i').' – '.$booking->reserved_until?->format('H:i').' WIB') : ($isHotel
        ? ($booking->check_in?->format('d M Y') ?? '—') . ' sampai ' . ($booking->check_out?->format('d M Y') ?? '—')
        : ($booking->scheduled_at?->format('d M Y, H:i') ?? '—'));
    $phone = preg_replace('/\D/', '', $booking->customer->phone ?? '');
    if (str_starts_with($phone, '0')) {
        $phone = '62' . substr($phone, 1);
    }
@endphp

<div class="admin-booking-detail">
    <header class="admin-booking-head">
        <div>
            <span class="admin-booking-eyebrow">Operasional · {{ $booking->service->type_label }}</span>
            <div class="admin-booking-title">
                <h1>PC-{{ str_pad($booking->id, 5, '0', STR_PAD_LEFT) }}</h1>
                <span class="admin-booking-status {{ $statusStyles[$booking->status] ?? 'admin-booking-status-pending' }}">{{ $booking->status_label }}</span>
            </div>
            <p>{{ $booking->service->name }} untuk {{ $booking->pet->name }} · dibuat {{ $booking->created_at->format('d M Y, H:i') }}</p>
        </div>
        <a class="button button-quiet" href="{{ route('admin.bookings.index') }}">Kembali ke daftar booking</a>
    </header>

    @if(in_array($booking->status, ['cancelled', 'rejected'], true))
        <div class="admin-booking-alert">Booking ini {{ $booking->status === 'cancelled' ? 'sudah dibatalkan' : 'ditolak' }} dan tidak lagi memakai slot.</div>
    @endif

    <div class="admin-booking-grid">
        <div class="admin-booking-main">
            @if(!in_array($booking->status, ['cancelled', 'rejected'], true))
                <section class="admin-booking-card">
                    <h2>Progres booking</h2>
                    <ol class="admin-booking-steps">
                        @foreach($steps as $index => $step)
                            <li class="admin-booking-step {{ $index < $currentStep ? 'is-done' : '' }} {{ $index === $currentStep ? 'is-current' : '' }}">
                                <span class="admin-booking-dot">@if($index < $currentStep)&#10003;@else{{ $index + 1 }}@endif</span>
                                <strong>{{ $step['title'] }}</strong>
                            </li>
                        @endforeach
                    </ol>
                </section>
            @endif

            @if(in_array($booking->status, ['checked_in', 'in_progress'], true))
                <section class="admin-booking-card">
                    <h2>Penjemputan hewan</h2>
                    <p>Kirim pemberitahuan saat hewan benar-benar siap dijemput. Booking tetap aktif sampai serah terima selesai.</p>
                    @if($booking->ready_for_pickup_at)<p>Siap dijemput sejak {{ $booking->ready_for_pickup_at->format('d/m/Y H:i') }} WIB.</p>@else
                    <form method="post" action="{{ route('admin.bookings.pickup', $booking) }}">
                        @csrf
                        <button class="button" type="submit">Tandai siap dijemput</button>
                    </form>@endif
                </section>
            @endif

            <section class="admin-booking-card">
                <h2>Pembayaran</h2><p>Metode: {{ $booking->payment_method === 'pay_at_store' ? 'Bayar di toko' : ($booking->payment_method === 'midtrans' ? 'Midtrans' : 'Belum tercatat') }} · Status: {{ $booking->payment_status }}</p>
                @if($booking->payment_method === 'midtrans')<p><a href="{{ route('admin.payments.index') }}">Periksa transaksi Midtrans</a></p>@if($booking->payment_review_required)<p role="alert">Pembayaran memerlukan pemeriksaan petugas.</p>@endif @endif
                @if($booking->payment_method === 'pay_at_store'  && $booking->payment_status === 'unpaid' && !in_array($booking->status,['cancelled','rejected'],true))
                    <form method="post" action="{{ route('admin.bookings.payment.cash',$booking) }}" onsubmit="return confirm('Pastikan uang sudah diterima sebelum menandai lunas.')">@csrf @method('PATCH')<button class="button" type="submit">Catat pembayaran diterima</button></form>
                @endif
                @if(in_array($booking->status,['checked_in','in_progress'],true) && $booking->payment_status !== 'paid')<p>Selesaikan pembayaran sebelum menutup layanan. Jika transaksi bermasalah, periksa dengan pengelola.</p>@endif
            </section>
            @if($availableActions)
                <section class="admin-booking-card">
                    <h2>Kelola status</h2>
                    <form method="post" action="{{ route('admin.bookings.update', $booking) }}" class="admin-booking-status-form">
                        @csrf
                        @method('PATCH')
                        <label for="status-next">Status berikutnya</label>
                        <select name="status" id="status-next" required>
                            @foreach($availableActions as $statusValue => $label)
                                <option value="{{ $statusValue }}" @selected(old('status') === $statusValue)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <label for="admin-note">Catatan untuk pelanggan <span>(opsional)</span></label>
                        <textarea id="admin-note" name="admin_note" rows="3" maxlength="2000">{{ old('admin_note') }}</textarea>
                        @if(!$isHotel && isset($availableActions['completed']))
                            <div class="admin-booking-groom-fields" id="groom-fields" hidden>
                                <label for="grooming-notes">Catatan grooming <span>(opsional)</span></label>
                                <textarea id="grooming-notes" name="grooming_notes" rows="3" maxlength="2000">{{ old('grooming_notes') }}</textarea>
                                <label for="interval-days">Interval pengingat <span>(hari, opsional)</span></label>
                                <input id="interval-days" type="number" name="interval_days" min="1" max="365" value="{{ old('interval_days') }}" placeholder="Default layanan atau 14 hari">
                            </div>
                        @endif
                        <button class="button">Simpan perubahan status</button>
                    </form>
                </section>
            @endif

            @if($isHotel)
                <section class="admin-booking-card">
                    <h2>Pembaruan monitoring</h2><p class="muted">Catat observasi, tingkat perhatian dan dokumentasi perawatan. Kondisi perhatian atau mendesak akan dikirim melalui email.</p>
                    @if($booking->status === 'checked_in')
                        <form method="post" action="{{ route('admin.bookings.monitoring.store', $booking) }}" enctype="multipart/form-data" class="admin-booking-monitor-form">
                            @csrf
                            <div class="v7-observations">
                                @foreach(['appetite'=>'Nafsu makan','hydration'=>'Asupan minum','energy'=>'Aktivitas fisik'] as $field=>$label)
                                <div><label for="obs-{{ $field }}">{{ $label }}</label><select id="obs-{{ $field }}" name="{{ $field }}" required>
                                    @foreach(($field === 'energy' ? ['normal'=>'Normal','reduced'=>'Berkurang','unknown'=>'Belum diamati'] : ['normal'=>'Normal','reduced'=>'Berkurang','none'=>'Tidak terlihat','unknown'=>'Belum diamati']) as $value=>$caption)
                                    <option value="{{ $value }}" @selected(old($field,'unknown') === $value)>{{ $caption }}</option>
                                    @endforeach
                                </select></div>
                                @endforeach
                            </div>
                            <fieldset class="v8-severity"><legend>Tingkat perhatian</legend><p class="v8-field-help">Pilih berdasarkan hasil observasi petugas.</p><div class="v8-severity-options">
                            @foreach(['normal'=>['Normal','Kondisi stabil'],'attention'=>['Perlu perhatian','Pemantauan tambahan'],'urgent'=>['Mendesak','Tindakan segera']] as $value=>$label)
                            <label class="v8-severity-choice" data-level="{{ $value }}"><input type="radio" name="severity" value="{{ $value }}" @checked(old('severity')===$value) required><span><strong>{{ $label[0] }}</strong><small>{{ $label[1] }}</small></span></label>
                            @endforeach
                            </div><div class="v8-action-note"><label for="action_note">Tindakan petugas</label><p class="v8-field-help">Wajib jika kondisi perlu perhatian atau mendesak.</p><textarea id="action_note" name="action_note" maxlength="2000" rows="3">{{ old('action_note') }}</textarea></div></fieldset>
                            <p class="muted">Bukan diagnosis medis. Jika mendesak, hubungi pemilik dan dokter hewan langsung.</p>
                            <label for="condition">Kondisi umum</label>
                            <input id="condition" name="condition" maxlength="180" value="{{ old('condition') }}" placeholder="Contoh: aktif dan nyaman" required>
                            <label for="activity">Catatan aktivitas <span>(opsional)</span></label>
                            <textarea id="activity" name="activity" rows="3" maxlength="2000">{{ old('activity') }}</textarea>
                            <div class="admin-booking-monitor-row">
                                <div><label for="meal-time">Waktu makan</label><input id="meal-time" type="time" name="meal_time" value="{{ old('meal_time') }}"></div>
                                <div><label for="monitor-photo">Foto <span>(opsional, maks. {{ config('filesystems.monitoring_disk') === 'database' ? '2' : '5' }} MB)</span></label><input id="monitor-photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp"></div>
                            </div>
                            <button class="button">Kirim pembaruan</button>
                        </form>
                    @else
                        <p class="admin-booking-hint">Pembaruan dapat dikirim setelah status booking menjadi Sedang Menginap.</p>
                    @endif

                    @if($booking->monitoringUpdates->isNotEmpty())
                        <div class="admin-booking-logs">
                            <h3>Riwayat pembaruan</h3>
                            @foreach($booking->monitoringUpdates as $update)
                                <article class="admin-booking-log">
                                    <time>{{ $update->recorded_at->format('d M Y, H:i') }}</time>
                                    <div>
                                        <strong>{{ $update->condition }}</strong>
                                        @include('components.health-observation', ['update'=>$update])
                                        @if($update->activity)<p>{{ $update->activity }}</p>@endif
                                        @if($update->meal_time)<small>Waktu makan {{ $update->meal_time->format('H:i') }}</small>@endif
                                        @if($update->photo_path)<a href="{{ route('monitoring.photo', $update) }}" target="_blank" rel="noopener">Lihat foto</a>@endif
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    @else
                        <div class="admin-booking-empty">Belum ada pembaruan monitoring untuk booking ini.</div>
                    @endif
                </section>
            @endif

            @if($booking->groomingHistory)
                <section class="admin-booking-card">
                    <h2>Riwayat grooming</h2>
                    <p>Selesai {{ $booking->groomingHistory->completed_at->format('d M Y') }} · pengingat {{ $booking->groomingHistory->reminder_at->format('d M Y') }} ({{ $booking->groomingHistory->interval_days }} hari)</p>
                    <p>{{ $booking->groomingHistory->notes ?: 'Tanpa catatan tambahan.' }}</p>
                </section>
            @endif
        </div>

        <aside class="admin-booking-aside">
            <section class="admin-booking-card">
                <h2>Pelanggan</h2>
                <dl class="admin-booking-info">
                    <div><dt>Nama</dt><dd><a href="{{ route('admin.customers.show', $booking->customer) }}">{{ $booking->customer->name }}</a></dd></div>
                    <div><dt>Email</dt><dd><a href="mailto:{{ $booking->customer->email }}">{{ $booking->customer->email }}</a></dd></div>
                    <div><dt>Telepon</dt><dd>@if($phone)<a href="https://wa.me/{{ $phone }}" target="_blank" rel="noopener">{{ $booking->customer->phone }} ↗</a>@else—@endif</dd></div>
                </dl>
            </section>
            <section class="admin-booking-card">
                <h2>Hewan</h2>
                <dl class="admin-booking-info">
                    <div><dt>Nama</dt><dd>{{ $booking->pet->name }}</dd></div>
                    <div><dt>Jenis</dt><dd>{{ $booking->pet->species }}{{ $booking->pet->breed ? ' · '.$booking->pet->breed : '' }}</dd></div>
                    <div><dt>Catatan pelanggan</dt><dd>{{ $booking->customer_note ?: 'Tidak ada catatan.' }}</dd></div>
                </dl>
            </section>
            <section class="admin-booking-card admin-booking-price">
                <h2>Jadwal dan tarif</h2>
                <dl class="admin-booking-info">
                    <div><dt>Layanan</dt><dd>{{ $booking->service->name }}</dd></div>
                    <div><dt>Jadwal</dt><dd>{{ $scheduleLabel }}</dd></div>
                    @if($booking->estimated_finish_at)<div><dt>Estimasi selesai</dt><dd>{{ $booking->estimated_finish_at->format('d/m/Y H:i') }} WIB</dd></div>@endif
                    <div><dt>Durasi</dt><dd>{{ $unitLabel }}</dd></div>
                </dl>
                <div class="admin-booking-total"><span>Total booking</span><strong>Rp {{ number_format((float) $booking->total_price, 0, ',', '.') }}</strong></div>
                <p>Pembayaran mengikuti kebijakan pengelola dan dikonfirmasi di luar aplikasi.</p>
            </section>
            <section class="admin-booking-card pc-booking-detail-archive">
                <h2>Arsipkan booking</h2>
                <p>Pindahkan booking ini dari daftar aktif. Data transaksi tetap tersimpan.</p>
                @foreach(['archive_confirm','delete_reason','booking','booking_ids'] as $field)
                    @error($field)<p class="flash flash-error" role="alert">{{ $message }}</p>@enderror
                @endforeach
                <button type="button" class="pc-action pc-action--danger" data-pc-open="pc-single-dialog"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M9 6V4h6v2M5 6l1 14h12l1-14M10 10v6m4-6v6"/></svg> Arsipkan booking</button>
            </section>
        </aside>
    </div>
</div>

@include('admin.bookings.archive-dialog', ['dialogId'=>'pc-single-dialog','formId'=>'pc-single-form','action'=>route('admin.bookings.destroy',$booking),'heading'=>'Arsipkan booking ini?'])
@include('admin.bookings.action-scripts')

@push('scripts')
<script>
(() => {
    const statusSelect = document.getElementById('status-next');
    const groomingFields = document.getElementById('groom-fields');
    if (!statusSelect || !groomingFields) return;
    const updateGroomingFields = () => { groomingFields.hidden = statusSelect.value !== 'completed'; };
    statusSelect.addEventListener('change', updateGroomingFields);
    updateGroomingFields();
})();
</script>
@endpush
@endsection
