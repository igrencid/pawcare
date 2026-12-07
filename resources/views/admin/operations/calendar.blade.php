@extends('layouts.app')
@section('title','Agenda reservasi')
@section('content')
<h1>Agenda reservasi</h1><p>Jadwal kedatangan, penitipan, penjemputan dan grooming pada tanggal yang dipilih.</p>
<form method="get" class="panel v9-form"><label>Tanggal<input type="date" name="date" value="{{ $date }}" required></label><button class="button">Lihat jadwal</button></form>
<div class="panel"><div class="services-table-wrap"><table class="services-table"><thead><tr><th>Reservasi</th><th>Hewan</th><th>Paket</th><th>Jadwal</th><th>Status</th></tr></thead><tbody>@forelse($bookings as $booking)<tr><td><a href="{{ route('admin.bookings.show',$booking) }}">PC-{{ $booking->id }}</a></td><td>{{ $booking->pet->name }}</td><td>{{ $booking->service->name }}</td><td>{{ $booking->schedule_label }}</td><td>{{ $booking->status_label }}</td></tr>@empty<tr><td colspan="5">Tidak ada reservasi pada tanggal ini.</td></tr>@endforelse</tbody></table></div>{{ $bookings->links() }}</div>
@endsection
