@extends('layouts.app')

@section('title', 'Kelola booking')

@section('content')
@include('admin.bookings.action-styles')
<style>
    .booking-admin-page .filter-bar {
        display: grid;
        grid-template-columns: minmax(300px, 1.7fr) minmax(180px, 1fr) minmax(180px, 1fr) auto auto;
        align-items: end;
        gap: 14px;
        padding: 20px;
        margin-bottom: 20px;
        border: 1px solid #e8ece9;
        border-radius: 18px;
        background: #fff;
    }

    .booking-admin-page .filter-bar label {
        display: flex;
        flex-direction: column;
        gap: 8px;
        min-width: 0;
        color: #53665c;
        font-weight: 600;
    }

    .booking-admin-page .filter-bar input[type="search"],
    .booking-admin-page .filter-bar select {
        box-sizing: border-box;
        width: 100%;
        min-width: 0;
        height: 48px;
        padding: 0 14px;
        border: 1px solid #dce4df;
        border-radius: 12px;
        background: #fff;
        color: #1f3a30;
        font: inherit;
    }

    .booking-admin-page .filter-bar input[type="search"]:focus,
    .booking-admin-page .filter-bar select:focus {
        outline: none;
        border-color: #2b7355;
        box-shadow: 0 0 0 3px rgba(43, 115, 85, .12);
    }

    .booking-admin-page .filter-bar .button {
        min-height: 48px;
        white-space: nowrap;
    }

    .booking-admin-page .filter-reset {
        align-self: center;
        white-space: nowrap;
    }

    .booking-bulk-toolbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 16px;
        flex-wrap: wrap;
        margin: 18px 0;
        padding: 14px 18px;
        border: 1px solid #e8ece9;
        border-radius: 14px;
        background: #fff;
    }

    .booking-bulk-toolbar label {
        display: flex;
        align-items: center;
        gap: 9px;
        color: #53665c;
        font-weight: 600;
    }

    .booking-bulk-toolbar input[type="checkbox"],
    .booking-admin-page .booking-select {
        width: 17px;
        height: 17px;
        accent-color: #2b7355;
    }

    .booking-bulk-toolbar form {
        margin: 0;
    }

    @media (max-width: 900px) {
        .booking-admin-page .filter-bar {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .booking-admin-page .booking-search-field {
            grid-column: 1 / -1;
        }
    }

    @media (max-width: 560px) {
        .booking-admin-page .filter-bar {
            grid-template-columns: 1fr;
            padding: 16px;
        }

        .booking-admin-page .booking-search-field {
            grid-column: auto;
        }

        .booking-admin-page .filter-bar .button {
            width: 100%;
        }

        .booking-bulk-toolbar {
            align-items: stretch;
            flex-direction: column;
        }

        .booking-bulk-toolbar form,
        .booking-bulk-toolbar form button {
            width: 100%;
        }
    }
</style>

<div class="booking-admin-page">
    <div class="page-heading">
        <div>
            <span class="eyebrow">Operasional</span>
            <h1>Booking pelanggan</h1>
            <p>Kelola status booking dan pembaruan monitoring.</p>
        </div>
        <a class="pc-action" href="{{ route('admin.bookings.archive') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="18" height="5" rx="1"/><path d="M5 8v12h14V8m-10 4h6"/></svg> Arsip booking</a>
    </div>

    <form class="filter-bar" method="get">
        <label class="booking-search-field">
            Cari booking
            <input
                type="search"
                name="q"
                value="{{ request('q') }}"
                placeholder="PC-00001, pelanggan, hewan, atau layanan"
            >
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

        <button class="button button-small" type="submit">Terapkan</button>
        <a class="text-link filter-reset" href="{{ route('admin.bookings.index') }}">Reset</a>
    </form>

    @foreach($errors->all() as $error)
        <p class="flash flash-error" role="alert">{{ $error }}</p>
    @endforeach
    <div class="booking-bulk-toolbar pc-booking-actions">
        <div class="pc-booking-actions__group">
            <label class="pc-select-label"><input type="checkbox" id="select-all-bookings"> Pilih semua pada halaman ini</label>
            <span class="pc-booking-actions__count" aria-live="polite"><strong id="selected-booking-count">0</strong> booking dipilih</span>
        </div>
        <button type="button" id="pc-bulk-open" class="pc-action pc-action--danger" data-pc-open="pc-bulk-dialog" disabled><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M9 6V4h6v2M5 6l1 14h12l1-14M10 10v6m4-6v6"/></svg> Hapus terpilih</button>
    </div>
    @include('admin.bookings.archive-dialog', ['dialogId'=>'pc-bulk-dialog','formId'=>'bulk-delete-form','action'=>route('admin.bookings.bulk-destroy'),'heading'=>'Arsipkan booking terpilih?'])

    <section class="panel">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Pilih</th>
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
                    @forelse ($bookings as $booking)

                        <tr>
                            <td>
                                <input
                                    class="booking-select"
                                    type="checkbox"
                                    name="booking_ids[]"
                                    value="{{ $booking->id }}"
                                    form="bulk-delete-form"
                                    aria-label="Pilih booking PC-{{ str_pad($booking->id, 5, '0', STR_PAD_LEFT) }}"
                                >
                            </td>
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
                                <a class="text-link" href="{{ route('admin.bookings.show', $booking) }}">
                                    Buka →
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="table-empty">
                                Belum ada booking yang cocok dengan filter ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="pagination-wrap">{{ $bookings->links() }}</div>
    </section>
</div>

@include('admin.bookings.action-scripts')
@endsection
