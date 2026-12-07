@extends('layouts.app')
@section('title','Agenda reservasi')
@section('content')
<div class="v18-workspace">
<header class="page-heading"><div><h1>Agenda reservasi</h1><p>Jadwal kedatangan, penitipan, penjemputan dan grooming.</p></div></header>
<section class="v18-card">
    <form method="get" class="v18-filter" aria-label="Filter agenda">
        <label>Tanggal<input class="v18-input" type="date" name="date" value="{{ $date }}" required></label>
        <label>Jenis<select class="v18-input" name="type"><option value="">Semua jenis</option><option value="pet_hotel" @selected(request('type')==='pet_hotel')>Pet Hotel / Day Care</option><option value="grooming" @selected(request('type')==='grooming')>Grooming</option></select></label>
        <label>Status<select class="v18-input" name="status"><option value="">Semua status</option>@foreach(['pending'=>'Menunggu konfirmasi','confirmed'=>'Dikonfirmasi','checked_in'=>'Dalam penitipan','in_progress'=>'Diproses','completed'=>'Selesai'] as $key=>$label)<option value="{{ $key }}" @selected(request('status')===$key)>{{ $label }}</option>@endforeach</select></label>
        <button class="button" type="submit">Lihat jadwal</button>
    </form>
    @php
        $calendarUrl = fn($day) => route('admin.operations.calendar',array_replace($filters,['date'=>$day]));
    @endphp
    <div class="v18-setting-section">
        <div class="v18-calendar-controls"><a class="button button-quiet" href="{{ $calendarUrl($month->copy()->subMonth()->toDateString()) }}" aria-label="Bulan sebelumnya">‹ Sebelumnya</a><h2>{{ $month->translatedFormat('F Y') }}</h2><a class="button button-quiet" href="{{ $calendarUrl($month->copy()->addMonth()->toDateString()) }}" aria-label="Bulan berikutnya">Berikutnya ›</a><a class="text-link" href="{{ $calendarUrl(today()->toDateString()) }}">Hari ini</a></div>
        <div class="v18-calendar" aria-label="Kalender bulanan">
            @foreach(['Sen','Sel','Rab','Kam','Jum','Sab','Min'] as $day)<span class="v18-weekday">{{ $day }}</span>@endforeach
            @for($offset=1;$offset<$month->dayOfWeekIso;$offset++)<span class="v18-calendar-blank" aria-hidden="true"></span>@endfor
            @for($day=1;$day<=$month->daysInMonth;$day++)
                @php
                    $key = $month->copy()->day($day)->toDateString();
                @endphp
                <a href="{{ $calendarUrl($key) }}" @if($date===$key) aria-current="date" @endif aria-label="{{ $key }}, {{ $events[$key]??0 }} agenda"><strong>{{ $day }}</strong><small>{{ $events[$key]??0 }}</small></a>
            @endfor
        </div>
        <p class="muted">Angka menunjukkan jumlah kedatangan, penjemputan, dan sesi terjadwal; bukan jumlah hewan yang sedang menginap.</p>
    </div>
</section>
<section class="v18-card"><div class="v18-section-head"><h2>{{ $start->translatedFormat('l, d F Y') }}</h2><p>{{ $bookings->total() }} reservasi pada tanggal ini, termasuk penitipan yang berlangsung.</p></div>
<div class="services-table-wrap" role="region" aria-label="Daftar agenda" tabindex="0"><table class="services-table"><thead><tr><th>Reservasi</th><th>Hewan / pelanggan</th><th>Paket</th><th>Jadwal</th><th>Status</th></tr></thead><tbody>
@forelse($bookings as $booking)
<tr><td><a class="text-link" href="{{ route('admin.bookings.show',$booking) }}">PC-{{ $booking->id }}</a></td><td>{{ $booking->pet->name }}<br><small>{{ $booking->customer->name }}</small></td><td>{{ $booking->service->name }}</td><td>{{ $booking->schedule_label }}</td><td><span class="status status-{{ $booking->status }}">{{ $booking->status_label }}</span></td></tr>
@empty<tr><td colspan="5">Tidak ada reservasi pada tanggal ini.</td></tr>@endforelse
</tbody></table></div>{{ $bookings->links() }}</section>
</div>
@endsection
