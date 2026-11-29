@extends('layouts.app')

@section('title', 'Kelola booking')

@section('content')
<div class="page-heading">
    <div>
        <span class="eyebrow">Operasional</span>
        <h1>Booking pelanggan</h1>
        <p>Kelola status booking dan buka pembaruan monitoring.</p>
    </div>
</div>

<form class="filter-bar" method="get">
    <label>
        Cari booking
        <input type="search" name="q" value="{{ request('q') }}"
               placeholder="PC-00001, pelanggan, hewan, atau layanan">
    </label>

    <label>
        Status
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
                <option value="{{ $value }}" @selected(request('status') === $value)>
                    {{ $label }}
                </option>
            @endforeach
        </select>
    </label>

    <label>
        Jenis layanan
        <select name="type">
            <option value="">Semua</option>
            <option value="pet_hotel" @selected(request('type') === 'pet_hotel')>Pet Hotel</option>
            <option value="grooming" @selected(request('type') === 'grooming')>Grooming</option>
        </select>
    </label>

    <button class="button button-small">Terapkan</button>
    <a class="text-link" href="{{ route('admin.bookings.index') }}">Reset</a>
</form>

<section class="panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Booking</th>
                    <th>Pelanggan</th>
                    <th>Hewan</th>
                    <th>Layanan</th>
                    <th>Jadwal</th>
                    <th>Tarif</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
                @forelse($bookings as $booking)
                    <tr>
                        <td>PC-{{ str_pad($booking->id, 5, '0', STR_PAD_LEFT) }}</td>
                        <td>
                            {{ $booking->customer->name }}
                            <small>{{ $booking->customer->email }}</small>
                        </td>
                        <td>{{ $booking->pet->name }}</td>
                        <td>{{ $booking->service->name }}</td>
                        <td>
                            {{ $booking->service->type === 'pet_hotel'
                                ? $booking->check_in?->format('d M') . '–' . $booking->check_out?->format('d M Y')
                                : $booking->scheduled_at?->format('d M Y H:i') }}
                        </td>
                        <td>Rp {{ number_format((float) $booking->total_price, 0, ',', '.') }}</td>
                        <td>
                            <span class="status status-{{ $booking->status }}">
                                {{ $booking->status_label }}
                            </span>
                        </td>
                        <td>
                            <a class="text-link" href="{{ route('admin.bookings.show', $booking) }}">Buka →</a>

                            @if(in_array($booking->status, ['completed', 'cancelled', 'rejected'], true))
                                <form method="POST"
                                      action="{{ route('admin.bookings.destroy', $booking) }}"
                                      style="display:inline"
                                      onsubmit="const reason = prompt('Masukkan alasan mengarsipkan booking:'); if (!reason || !reason.trim()) return false; this.querySelector('[name=delete_reason]').value = reason.trim(); return confirm('Yakin ingin mengarsipkan booking ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="delete_reason" value="">
                                    <button type="submit"
                                            style="margin-left:10px;background:none;border:0;color:#a3423a;font:inherit;font-weight:700;cursor:pointer">
                                        Hapus
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="table-empty">
                            Belum ada booking yang cocok dengan filter ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination-wrap">{{ $bookings->links() }}</div>
</section>
@endsection
