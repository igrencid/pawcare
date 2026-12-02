@extends('layouts.app')
@section('title','Arsip booking')
@section('content')
@include('admin.bookings.action-styles')
<div class="page-heading"><div><h1>Arsip booking</h1><p>Data transaksi yang diarsipkan tetap tersimpan. Pengarsipan tidak melakukan refund.</p></div><a class="pc-action" href="{{ route('admin.bookings.index') }}">Daftar booking</a></div>
@foreach($errors->all() as $error)
<p class="flash flash-error" role="alert">{{ $error }}</p>
@endforeach
<section class="panel"><div class="table-wrap"><table><thead><tr><th>Booking</th><th>Pelanggan</th><th>Layanan</th><th>Status terakhir</th><th>Pembayaran</th><th>Arsip</th><th>Alasan</th><th>Aksi</th></tr></thead><tbody>
@forelse($bookings as $b)
<tr><td>PC-{{ str_pad($b->id,5,'0',STR_PAD_LEFT) }}</td><td>{{ $b->customer?->name }}</td><td>{{ $b->service?->name }}</td><td>{{ $b->status_label }}</td><td>{{ $b->payment_status }} · Rp {{ number_format((float)$b->total_price,0,',','.') }}</td><td>{{ $b->deleted_at?->format('d/m/Y H:i') }} · Admin #{{ $b->deleted_by }}</td><td>{{ $b->delete_reason }}</td><td>
@if(!in_array($b->status,['checked_in','in_progress'],true))
<button type="button" class="pc-action" data-pc-open="pc-restore-{{ $b->id }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 10a9 9 0 1 1 2 8M3 4v6h6"/></svg> Pulihkan</button>
@else
<span>Perlu reservasi baru</span>
@endif
</td></tr>
@empty
<tr><td colspan="8">Belum ada booking diarsipkan.</td></tr>
@endforelse
</tbody></table></div><div class="pagination-wrap">{{ $bookings->links() }}</div></section>
@foreach($bookings as $b)
    @if(!in_array($b->status,['checked_in','in_progress'],true))
        <dialog class="pc-booking-dialog" id="pc-restore-{{ $b->id }}" aria-labelledby="pc-restore-title-{{ $b->id }}" data-pc-dialog>
            <form method="post" action="{{ route('admin.bookings.restore',$b->id) }}">
                @csrf
                @method('PATCH')
                <div class="pc-dialog-top"><span class="pc-dialog-symbol" style="background:#e9f5ed;color:#286d52"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 10a9 9 0 1 1 2 8M3 4v6h6"/></svg></span><button type="button" class="pc-dialog-close" data-pc-close aria-label="Tutup dialog">×</button></div>
                <h2 id="pc-restore-title-{{ $b->id }}">Pulihkan PC-{{ str_pad($b->id,5,'0',STR_PAD_LEFT) }}?</h2>
                <p>Booking akan kembali ke daftar aktif. Kapasitas dan jadwal reservasi mendatang akan diperiksa ulang.</p>
                <div class="pc-dialog-footer"><button type="button" class="pc-action" data-pc-close>Batal</button><button type="submit" class="pc-action pc-action--primary" data-pc-submit>Pulihkan booking</button></div>
            </form>
        </dialog>
    @endif
@endforeach
@include('admin.bookings.action-scripts')
@endsection
