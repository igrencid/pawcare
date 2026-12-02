@extends('layouts.app')
@section('title','Arsip booking')
@section('content')
<div class="page-heading"><div><h1>Arsip booking</h1><p>Data transaksi yang diarsipkan tetap tersimpan. Pengarsipan tidak melakukan refund.</p></div><a class="button button-quiet" href="{{ route('admin.bookings.index') }}">Daftar booking</a></div>
@foreach($errors->all() as $error)
<p role="alert">{{ $error }}</p>
@endforeach
<section class="panel"><div class="table-wrap"><table><thead><tr><th>Booking</th><th>Pelanggan</th><th>Layanan</th><th>Status terakhir</th><th>Pembayaran</th><th>Arsip</th><th>Alasan</th><th>Aksi</th></tr></thead><tbody>
@forelse($bookings as $b)
<tr><td>PC-{{ str_pad($b->id,5,'0',STR_PAD_LEFT) }}</td><td>{{ $b->customer?->name }}</td><td>{{ $b->service?->name }}</td><td>{{ $b->status_label }}</td><td>{{ $b->payment_status }} · Rp {{ number_format((float)$b->total_price,0,',','.') }}</td><td>{{ $b->deleted_at?->format('d/m/Y H:i') }} · Admin #{{ $b->deleted_by }}</td><td>{{ $b->delete_reason }}</td><td>
@if(!in_array($b->status,['checked_in','in_progress'],true))
<form method="post" action="{{ route('admin.bookings.restore',$b->id) }}" onsubmit="return confirm('Pulihkan booking ini? Kapasitas akan diperiksa ulang untuk reservasi mendatang.')">
@csrf
@method('PATCH')
<button class="button button-quiet button-small">Pulihkan</button></form>
@else
<span>Perlu reservasi baru</span>
@endif
</td></tr>
@empty
<tr><td colspan="8">Belum ada booking diarsipkan.</td></tr>
@endforelse
</tbody></table></div>{{ $bookings->links() }}</section>
@endsection
