@extends('layouts.app')

@section('title', 'Kelola booking')

@section('content')
<div class="page-heading">
    <div>
        <span class="eyebrow">Operasional</span>
        <h1>Booking pelanggan</h1>
        <p>Kelola status booking dan pembaruan monitoring.</p>
    </div>
</div>

<form class="filter-bar" method="get">
    <label>Cari booking
        <input type="search" name="q" value="{{ request('q') }}"
               placeholder="PC-00001, pelanggan, hewan, atau layanan">
    </label>

    <label>Status
        <select name="status">
            <option value="">Semua status</option>
            @foreach([
                'pending' => 'Menunggu Konfirmasi',
                'confirmed' => 'Dikonfirmasi',
                'checked_in' => 'Sedang Menginap',
                'in_progress' => 'Sedang Diproses',
                'completed' => 'Selesai',
                'cancelled' => 'Dibatalkan',
                'rejected' => 'Ditolak',
            ] as $value => $label)
                <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </label>

    <label>Jenis layanan
        <select name="type">
            <option value="">Semua</option>
            <option value="pet_hotel" @selected(request('type') === 'pet_hotel')>Pet Hotel</option>
            <option value="grooming" @selected(request('type') === 'grooming')>Grooming</option>
        </select>
    </label>

    <button class="button button-small">Terapkan</button>
    <a class="text-link" href="{{ route('admin.bookings.index') }}">Reset</a>
</form>

<div style="display:flex;align-items:center;justify-content:space-between;gap:16px;margin:18px 0;flex-wrap:wrap">
    <label style="display:flex;align-items:center;gap:8px">
        <input type="checkbox" id="select-all-bookings">
        Pilih semua yang bisa dihapus di halaman ini
    </label>

    <form id="bulk-delete-form" method="POST" action="{{ route('admin.bookings.bulk-destroy') }}">
        @csrf
        @method('DELETE')
        <button class="button button-small" type="submit"
                onclick="return confirm('Hapus booking terpilih secara permanen?')">
            Hapus terpilih (<span id="selected-booking-count">0</span>)
        </button>
    </form>
</div>

@if($errors->has('booking_ids'))
    <div role="alert" style="margin-bottom:16px;color:#a3423a">
        {{ $errors->first('booking_ids') }}
    </div>
@endif

<section class="panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Pilih</th><th>Booking</th><th>Pelanggan</th><th>Hewan</th>
                    <th>Layanan</th><th>Jadwal</th><th>Tarif</th><th>Status</th><th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($bookings as $booking)
                    @php
                        $canDelete = in_array($booking->status, ['completed', 'cancelled', 'rejected'], true)
                            && $booking->monitoring_updates_count === 0
                            && $booking->grooming_history_count === 0;
                    @endphp
                    <tr>
                        <td>
                            <input class="booking-select" type="checkbox" name="booking_ids[]"
                                   value="{{ $booking->id }}" form="bulk-delete-form"
                                   @disabled(!$canDelete)
                                   @if(!$canDelete) title="Booking aktif atau memiliki riwayat" @endif>
                        </td>
                        <td>PC-{{ str_pad($booking->id, 5, '0', STR_PAD_LEFT) }}</td>
                        <td>{{ $booking->customer->name }}<small>{{ $booking->customer->email }}</small></td>
                        <td>{{ $booking->pet->name }}</td>
                        <td>{{ $booking->service->name }}</td>
                        <td>
                            {{ $booking->service->type === 'pet_hotel'
                                ? $booking->check_in?->format('d M') . '–' . $booking->check_out?->format('d M Y')
                                : $booking->scheduled_at?->format('d M Y H:i') }}
                        </td>
                        <td>Rp {{ number_format((float) $booking->total_price, 0, ',', '.') }}</td>
                        <td><span class="status status-{{ $booking->status }}">{{ $booking->status_label }}</span></td>
                        <td><a class="text-link" href="{{ route('admin.bookings.show', $booking) }}">Buka →</a></td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="table-empty">Belum ada booking yang cocok dengan filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination-wrap">{{ $bookings->links() }}</div>
</section>

@push('scripts')
<script>
(() => {
    const selectAll = document.getElementById('select-all-bookings');
    const boxes = [...document.querySelectorAll('.booking-select:not(:disabled)')];
    const count = document.getElementById('selected-booking-count');

    const updateCount = () => {
        count.textContent = boxes.filter(box => box.checked).length;
    };

    selectAll?.addEventListener('change', () => {
        boxes.forEach(box => box.checked = selectAll.checked);
        updateCount();
    });

    boxes.forEach(box => box.addEventListener('change', updateCount));

    document.getElementById('bulk-delete-form')?.addEventListener('submit', event => {
        if (!boxes.some(box => box.checked)) {
            event.preventDefault();
            alert('Pilih minimal satu booking yang bisa dihapus.');
        }
    });
})();
</script>
@endpush
@endsection
