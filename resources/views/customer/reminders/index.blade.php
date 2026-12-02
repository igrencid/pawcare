@extends('layouts.app')
@section('title','Pengingat layanan')
@section('content')
<div class="page-heading"><div><span class="eyebrow">PERAWATAN DAN RESERVASI</span><h1>Pengingat layanan</h1><p>Jadwal kedatangan, penjemputan dan perawatan berikutnya. Email dan notifikasi website tidak memerlukan Google Calendar.</p></div></div>
@include('customer.reminders.personal')
@if(session('success'))
<p role="status">{{ session('success') }}</p>
@endif
@if(session('error'))
<p role="alert">{{ session('error') }}</p>
@endif
<section class="panel" style="margin-bottom:20px;padding:20px"><h2>Preferensi pengingat</h2><p>Pengaturan ini hanya untuk pengingat terjadwal. Notifikasi transaksi dan siap dijemput tetap terpisah.</p>
@foreach($errors->all() as $error)
<p role="alert">{{ $error }}</p>
@endforeach
<form method="post" action="{{ route('customer.reminders.preferences') }}">
@csrf
@method('PATCH')
<input type="hidden" name="email_enabled" value="0"><label style="display:block"><input type="checkbox" name="email_enabled" value="1" @checked($preferences->email_enabled ?? true)> Pengingat email</label>
<input type="hidden" name="website_enabled" value="0"><label style="display:block"><input type="checkbox" name="website_enabled" value="1" @checked($preferences->website_enabled ?? true)> Notifikasi website</label>
<button class="button button-small" style="margin-top:10px">Simpan preferensi</button></form></section>
<section class="panel" style="margin-bottom:20px;padding:20px"><h2>Reservasi mendatang</h2><div class="table-wrap"><table><thead><tr><th>Hewan</th><th>Layanan</th><th>Jadwal</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@forelse($upcoming as $b)
<tr><td>{{ $b->pet?->name }}</td><td>{{ $b->service?->name }}</td><td>
@if($b->service?->type === 'pet_hotel')
Check-in {{ $b->check_in?->format('d M Y') }} · Check-out {{ $b->check_out?->format('d M Y') }}
@else
{{ $b->scheduled_at?->format('d M Y H:i') }} WIB
@endif
</td><td>{{ $b->status_label }}</td><td><a class="text-link" href="{{ route('customer.bookings.show',$b) }}">Detail booking</a></td></tr>
@empty
<tr><td colspan="5">Belum ada reservasi aktif.</td></tr>
@endforelse
</tbody></table></div>{{ $upcoming->links() }}</section>
<section class="panel" style="margin-bottom:20px;padding:20px"><h2>Perawatan grooming berikutnya</h2><p>Rekomendasi otomatis berdasarkan riwayat, bukan reservasi. Gunakan pengingat pribadi di atas untuk memilih tanggal, jam, dan notifikasi satu jam sebelumnya.</p><div style="display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(230px,1fr))">
@forelse($reminders as $r)
<article style="border:1px solid #dce6dd;border-radius:12px;padding:16px"><h3>{{ $r->pet?->name }}</h3><p>{{ $r->groomingHistory?->service?->name }}</p><strong>{{ $r->due_at?->format('d M Y') }}</strong><p>{{ $r->sent_at ? 'Pengingat terakhir dikirim' : ($r->due_at?->isPast() ? 'Jadwal rekomendasi telah lewat' : 'Pengingat terjadwal') }}</p><a class="button button-small" href="{{ route('customer.bookings.create',['pet'=>$r->pet_id,'service'=>$r->groomingHistory?->service_id]) }}">Booking kembali</a><form method="post" action="{{ route('customer.reminders.reschedule',$r->id) }}" style="margin-top:10px">
@csrf
@method('PATCH')
<label>Ubah tanggal pengingat<input type="date" name="due_at" min="{{ today()->addDay()->toDateString() }}" max="{{ today()->addDays(365)->toDateString() }}" required></label><button class="button button-quiet button-small">Simpan tanggal</button></form><form method="post" action="{{ route('customer.reminders.cancel',$r->id) }}" onsubmit="return confirm('Nonaktifkan pengingat perawatan ini?')" style="margin-top:10px">@csrf @method('PATCH') <button class="button button-quiet button-small">Nonaktifkan pengingat</button></form></article>
@empty
<p>Belum ada rekomendasi perawatan berikutnya.</p>
@endforelse
</div>{{ $reminders->links() }}</section>
<section class="panel" style="padding:20px"><h2>Google Calendar (opsional)</h2>
@if(auth()->user()->google_calendar_refresh_token)
<p>Kalender terhubung. Sinkronisasi berlaku untuk rekomendasi grooming.</p><form method="POST" action="{{ route('customer.calendar.sync') }}">@csrf <button class="button button-small">Sinkronkan pengingat</button></form><form method="POST" action="{{ route('customer.calendar.disconnect') }}" style="margin-top:10px">@csrf @method('DELETE') <button class="button button-quiet button-small">Putuskan koneksi</button></form>
@else
<p>Hubungkan kalender jika ingin menyimpan rekomendasi grooming di kalender pribadi.</p><a class="button button-small" href="{{ route('customer.calendar.connect') }}">Hubungkan Google Calendar</a>
@endif
</section>
@endsection
