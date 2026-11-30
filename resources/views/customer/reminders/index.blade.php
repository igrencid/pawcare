@extends('layouts.app')

@section('title', 'Pengingat grooming')

@section('content')
<div class="page-heading">
    <div>
        <span class="eyebrow">Perawatan hewan</span>
        <h1>Pengingat grooming</h1>
        <p>
            Pengingat tersimpan di PawCare. Hubungkan Google Calendar
            untuk menerima pengingat dari kalender.
        </p>
    </div>
</div>

@if (session('success'))
    <div role="status"
         style="padding:14px 18px;margin-bottom:16px;border-radius:10px;background:#e8f5ed;color:#246b4d">
        {{ session('success') }}
    </div>
@endif

@if (session('error'))
    <div role="alert"
         style="padding:14px 18px;margin-bottom:16px;border-radius:10px;background:#fff0ef;color:#a3423a">
        {{ session('error') }}
    </div>
@endif

<section class="panel" style="padding:20px;margin-bottom:20px">
    <h2 style="margin-top:0">Google Calendar</h2>

    @if (auth()->user()->google_calendar_refresh_token)
        <p>
            Google Calendar sudah terhubung
            @if (auth()->user()->google_calendar_connected_at)
                sejak {{ auth()->user()->google_calendar_connected_at->format('d M Y') }}.
            @endif
        </p>

        <div style="display:flex;gap:10px;flex-wrap:wrap">
            <form method="POST" action="{{ route('customer.calendar.sync') }}">
                @csrf
                <button class="button button-small" type="submit">
                    Sinkronkan pengingat
                </button>
            </form>

            <form method="POST"
                  action="{{ route('customer.calendar.disconnect') }}"
                  onsubmit="return confirm('Putuskan Google Calendar? Acara yang sudah dibuat akan tetap ada di kalender.');">
                @csrf
                @method('DELETE')
                <button class="button button-quiet button-small" type="submit">
                    Putuskan koneksi
                </button>
            </form>
        </div>
    @else
        <p>
            Hubungkan kalender agar pengingat grooming berikutnya
            dibuat otomatis sebagai acara Google Calendar.
        </p>

        <a class="button button-small"
           href="{{ route('customer.calendar.connect') }}">
            Hubungkan Google Calendar
        </a>
    @endif
</section>

<section class="panel">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Hewan</th>
                    <th>Layanan terakhir</th>
                    <th>Tanggal pengingat</th>
                    <th>Status kalender</th>
                </tr>
            </thead>

            <tbody>
                @forelse ($reminders as $reminder)
                    @php
                        $syncLabels = [
                            'pending' => 'Menunggu sinkronisasi',
                            'synced' => 'Sudah masuk kalender',
                            'failed' => 'Sinkronisasi gagal',
                            'cancelled' => 'Dibatalkan',
                            'overdue' => 'Sudah lewat',
                        ];

                        $syncStatus = $reminder->calendar_sync_status ?? 'pending';
                    @endphp

                    <tr>
                        <td>{{ $reminder->pet?->name ?? 'Hewan' }}</td>

                        <td>
                            {{ $reminder->groomingHistory?->service?->name ?? 'Grooming' }}
                        </td>

                        <td>
                            {{ $reminder->due_at
                                ? $reminder->due_at->timezone(config('app.timezone'))->format('d M Y')
                                : '—' }}
                        </td>

                        <td>
                            {{ $syncLabels[$syncStatus] ?? 'Menunggu sinkronisasi' }}

                            @if ($syncStatus === 'failed')
                                <small style="display:block">
                                    Klik “Sinkronkan pengingat” untuk mencoba lagi.
                                </small>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="table-empty">
                            Belum ada pengingat grooming.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="pagination-wrap">
        {{ $reminders->links() }}
    </div>
</section>
@endsection
