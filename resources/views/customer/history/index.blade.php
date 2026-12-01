@extends('layouts.app')
@section('title', 'Riwayat layanan')
@section('content')
<div class="page-heading"><div><span class="eyebrow">PERAWATAN</span><h1>Riwayat layanan</h1><p>Catatan penitipan dan grooming yang telah selesai.</p></div><a class="button button-secondary" href="{{ route('customer.reminders.index') }}">Lihat pengingat</a></div>
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(130px,1fr));gap:12px;margin-bottom:20px">
    @foreach(['all'=>'Semua layanan','pet_hotel'=>'Pet Hotel','grooming'=>'Grooming'] as $key=>$label)
        <a class="panel" style="text-decoration:none;color:inherit;{{ ($type ?? 'all') === $key ? 'border-color:#286d52' : '' }}" href="{{ route('customer.history.index', $key === 'all' ? [] : ['type'=>$key]) }}"><span>{{ $label }}</span><h2 style="margin:8px 0 0">{{ $counts[$key] }}</h2></a>
    @endforeach
</div>
<div style="display:grid;gap:14px">
    @forelse($bookings as $booking)
        <article class="panel">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap">
                <div><span class="eyebrow">{{ $booking->service->type === 'pet_hotel' ? 'Pet Hotel' : 'Grooming' }} · PC-{{ str_pad($booking->id,5,'0',STR_PAD_LEFT) }}</span><h2>{{ $booking->service->name }}</h2><p>{{ $booking->pet?->name ?? 'Profil hewan tidak tersedia' }}</p></div>
                <span class="status status-completed">Selesai</span>
            </div>
            <dl class="details">
                <dt>Tanggal selesai</dt><dd>{{ $booking->completed_at?->format('d M Y, H:i') ?? 'Tidak tercatat' }}</dd>
                @if($booking->service->type === 'pet_hotel')
                    <dt>Periode reservasi</dt><dd>{{ $booking->check_in?->format('d M Y') }} – {{ $booking->check_out?->format('d M Y') }}</dd>
                    <dt>Monitoring</dt><dd>{{ $booking->monitoring_updates_count }} pembaruan</dd>
                @else
                    <dt>Catatan grooming</dt><dd>{{ $booking->groomingHistory?->notes ?? 'Tidak ada catatan' }}</dd>
                    <dt>Pengingat berikutnya</dt><dd>{{ $booking->groomingHistory?->reminder_at?->format('d M Y') ?? 'Belum tersedia' }}</dd>
                @endif
                <dt>Total biaya</dt><dd>Rp{{ number_format((float)$booking->total_price,0,',','.') }}</dd>
            </dl>
            <a class="button button-secondary" href="{{ route('customer.bookings.show',$booking) }}">Lihat detail layanan</a>
        </article>
    @empty
        <section class="panel"><h2>Belum ada riwayat</h2><p>Layanan yang selesai akan muncul di sini.</p><a class="button" href="{{ route('customer.bookings.create') }}">Booking layanan</a></section>
    @endforelse
</div>
{{ $bookings->links() }}
@endsection
