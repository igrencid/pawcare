@extends('layouts.app')

@section('title', 'Jadwal dan Kapasitas')

@section('content')
<style>
    .schedule-page{max-width:1180px;margin:0 auto;padding:24px 0 48px;color:#1f3a30}
    .schedule-page *{box-sizing:border-box}
    .schedule-page h1{margin:0 0 8px;font-size:30px}
    .schedule-page p{color:#6b7a72}
    .schedule-panel{background:#fff;border:1px solid #e8ece9;border-radius:18px;padding:24px;margin:20px 0}
    .schedule-panel h2{margin:0 0 18px;font-size:21px}
    .schedule-alert{padding:14px 16px;margin:16px 0;border-radius:12px}
    .schedule-success{background:#e7f5ed;color:#1f684b}
    .schedule-error{background:#fff0ed;color:#a43c2b}
    .schedule-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px}
    .schedule-field.full{grid-column:1/-1}
    .schedule-field label{display:block;margin-bottom:7px;font-weight:700}
    .schedule-field input,.schedule-field select,.schedule-field textarea,
    .schedule-inline input,.schedule-inline select{
        width:100%;padding:11px 12px;border:1px solid #dce4df;border-radius:10px;
        color:#1f3a30;background:#fff;font:inherit
    }
    .schedule-field textarea{min-height:75px;resize:vertical}
    .schedule-help{display:block;margin-top:5px;color:#6b7a72;font-size:12px}
    .schedule-button{padding:10px 14px;border:0;border-radius:10px;background:#2b7355;color:#fff;font:inherit;font-weight:700;cursor:pointer}
    .schedule-button:hover{background:#235f46}
    .schedule-button.danger{background:#b3402a}
    .schedule-button.small{padding:8px 10px;font-size:13px}
    .schedule-table-wrap{overflow-x:auto}
    .schedule-table{width:100%;min-width:850px;border-collapse:collapse}
    .schedule-table th,.schedule-table td{padding:12px;text-align:left;vertical-align:top;border-bottom:1px solid #e8ece9}
    .schedule-table th{font-size:13px;color:#53645a}
    .schedule-inline{display:flex;align-items:center;gap:7px;min-width:390px}
    .schedule-inline input[type=number]{width:85px}
    .schedule-inline select{width:120px}
    .schedule-inline input[type=text]{min-width:120px}
    .schedule-empty{text-align:center;padding:28px;color:#6b7a72}
    .schedule-pagination{margin-top:16px}
    @media(max-width:700px){
        .schedule-page{padding-top:12px}
        .schedule-panel{padding:16px}
        .schedule-grid{grid-template-columns:1fr}
        .schedule-field.full{grid-column:auto}
    }
</style>

<div class="schedule-page">
    <h1>Jadwal dan kapasitas</h1>
    <p>Atur slot grooming dan ketersediaan pet hotel.</p>

    @if (session('success'))
        <div class="schedule-alert schedule-success">{{ session('success') }}</div>
    @endif

    @if ($errors->any())
        <div class="schedule-alert schedule-error">
            <strong>Periksa kembali data berikut:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="schedule-panel">
        <h2>Tambah jadwal</h2>

        <form method="POST" action="{{ route('admin.schedules.store') }}">
            @csrf

            <div class="schedule-grid">
                <div class="schedule-field full">
                    <label for="service_id">Layanan</label>
                    <select id="service_id" name="service_id" required>
                        <option value="">Pilih layanan</option>
                        @foreach ($services as $service)
                            <option value="{{ $service->id }}"
                                @selected((string) old('service_id') === (string) $service->id)>
                                {{ $service->name }}
                                ({{ $service->type === 'grooming' ? 'Grooming' : 'Pet hotel' }})
                            </option>
                        @endforeach
                    </select>
                    @error('service_id')<small>{{ $message }}</small>@enderror
                </div>

                <div class="schedule-field">
                    <label for="starts_at">Waktu mulai</label>
                    <input id="starts_at" type="datetime-local" name="starts_at"
                           value="{{ old('starts_at') }}" required>
                    @error('starts_at')<small>{{ $message }}</small>@enderror
                </div>

                <div class="schedule-field">
                    <label for="ends_at">Waktu selesai</label>
                    <input id="ends_at" type="datetime-local" name="ends_at"
                           value="{{ old('ends_at') }}" required>
                    @error('ends_at')<small>{{ $message }}</small>@enderror
                </div>

                <div class="schedule-field">
                    <label for="capacity">Kapasitas</label>
                    <input id="capacity" type="number" name="capacity" min="1" max="10000"
                           value="{{ old('capacity', 1) }}" required>
                    <span class="schedule-help">Kapasitas grooming mengikuti batas pada data layanan.</span>
                    @error('capacity')<small>{{ $message }}</small>@enderror
                </div>

                <div class="schedule-field">
                    <label for="is_available">Status</label>
                    <select id="is_available" name="is_available" required>
                        <option value="1" @selected(old('is_available', '1') == '1')>Tersedia</option>
                        <option value="0" @selected(old('is_available') == '0')>Tutup / tidak tersedia</option>
                    </select>
                    @error('is_available')<small>{{ $message }}</small>@enderror
                </div>

                <div class="schedule-field full">
                    <label for="notes">Catatan</label>
                    <textarea id="notes" name="notes" maxlength="255"
                              placeholder="Catatan opsional">{{ old('notes') }}</textarea>
                    @error('notes')<small>{{ $message }}</small>@enderror
                </div>

                <div class="schedule-field full">
                    <button class="schedule-button" type="submit">Simpan jadwal</button>
                </div>
            </div>
        </form>
    </section>

    <section class="schedule-panel">
        <h2>Jadwal mendatang</h2>

        @if ($schedules->isEmpty())
            <div class="schedule-empty">Belum ada jadwal mendatang.</div>
        @else
            <div class="schedule-table-wrap">
                <table class="schedule-table">
                    <thead>
                        <tr>
                            <th>Layanan</th>
                            <th>Mulai</th>
                            <th>Selesai</th>
                            <th>Kapasitas</th>
                            <th>Status</th>
                            <th>Catatan</th>
                            <th>Ubah / hapus</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($schedules as $schedule)
                            <tr>
                                <td>{{ $schedule->service->name ?? 'Layanan dihapus' }}</td>
                                <td>{{ \Illuminate\Support\Carbon::parse($schedule->starts_at)->format('d M Y, H:i') }}</td>
                                <td>{{ \Illuminate\Support\Carbon::parse($schedule->ends_at)->format('d M Y, H:i') }}</td>
                                <td>{{ $schedule->capacity }}</td>
                                <td>{{ $schedule->is_available ? 'Tersedia' : 'Tutup' }}</td>
                                <td>{{ $schedule->notes ?: '—' }}</td>
                                <td>
                                    <form class="schedule-inline" method="POST"
                                          action="{{ route('admin.schedules.update', $schedule) }}">
                                        @csrf
                                        @method('PATCH')

                                        <input type="number" name="capacity" min="1" max="10000"
                                               value="{{ $schedule->capacity }}" aria-label="Kapasitas" required>

                                        <select name="is_available" aria-label="Status" required>
                                            <option value="1" @selected($schedule->is_available)>Tersedia</option>
                                            <option value="0" @selected(! $schedule->is_available)>Tutup</option>
                                        </select>

                                        <input type="text" name="notes" maxlength="255"
                                               value="{{ $schedule->notes }}" placeholder="Catatan"
                                               aria-label="Catatan">

                                        <button class="schedule-button small" type="submit">Perbarui</button>
                                    </form>

                                    <form method="POST"
                                          action="{{ route('admin.schedules.destroy', $schedule) }}"
                                          onsubmit="return confirm('Yakin ingin menghapus jadwal ini?')"
                                          style="margin-top:8px">
                                        @csrf
                                        @method('DELETE')
                                        <button class="schedule-button danger small" type="submit">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="schedule-pagination">{{ $schedules->links() }}</div>
        @endif
    </section>
</div>
@endsection
