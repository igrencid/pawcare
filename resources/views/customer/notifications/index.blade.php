@extends('layouts.app')
@section('title', 'Notifikasi')
@section('content')
<div class="page-heading"><div><span class="eyebrow">AKTIVITAS</span><h1>Notifikasi</h1><p>Pembaruan layanan dan informasi penjemputan hewan.</p></div></div>
<div style="display:grid;gap:12px">
    @forelse($notifications as $notice)
        <article class="panel v8-notice {{ $notice->read_at ? '' : 'v8-unread' }}" data-severity="{{ $notice->data['severity'] ?? 'normal' }}">
            <span class="eyebrow">{{ $notice->created_at->format('d M Y, H:i') }} · {{ $notice->read_at ? 'Dibaca' : 'Baru' }}</span>
            <h2>{{ $notice->data['title'] ?? 'Pemberitahuan PawCare' }}</h2>
            <p>{{ $notice->data['message'] ?? '' }}</p>
            <div style="display:flex;flex-wrap:wrap;gap:10px">
                @if(isset($notice->data['booking_id']) && (is_int($notice->data['booking_id']) || is_string($notice->data['booking_id'])) && in_array((string)$notice->data['booking_id'],$visibleBookingIds,true))
                    <a class="button button-secondary" href="{{ route('customer.bookings.show', $notice->data['booking_id']) }}">Lihat booking</a>
                @elseif(isset($notice->data['booking_id']))
                    <small>Booking tidak tersedia atau diarsipkan.</small>
                @elseif(($notice->data['event'] ?? '') === 'personal_reminder')
                    <a class="button button-secondary" href="{{ route('customer.reminders.index') }}">Lihat pengingat</a>
                @elseif(isset($notice->data['booking_url']))
                    <a class="button button-secondary" href="{{ route('customer.bookings.create', ['pet'=>$notice->data['pet_id'] ?? null,'service'=>$notice->data['service_id'] ?? null]) }}">Buat booking</a>
                @endif
                @if(!$notice->read_at)
                    <form method="post" action="{{ route('customer.notifications.read',$notice->id) }}">
                        @csrf
                        @method('PATCH')
                        <button class="button button-quiet">Tandai dibaca</button>
                    </form>
                @endif
            </div>
        </article>
    @empty
        <section class="panel"><h2>Belum ada notifikasi</h2><p>Pembaruan dari petugas akan muncul di sini.</p></section>
    @endforelse
</div>
{{ $notifications->links() }}
@endsection
