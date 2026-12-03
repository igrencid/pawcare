<section id="pengingat-pribadi" class="panel v8-reminders"><div class="v10-reminder-heading"><x-v7-icon name="calendar"/><h2>Pengingat pribadi</h2></div><p>Pilih tanggal dan jam perawatan. Pengingat otomatis dikirim ke email terdaftar dan notifikasi website, minimal satu jam sebelum jadwal jika dibuat cukup awal. Ini bukan reservasi.</p>
@php($entries=collect([null])->concat($personal->items()))
@foreach($entries as $r)
@if($r)<details class="v8-reminder-item"><summary>{{ $r->title }} · {{ \Illuminate\Support\Carbon::parse($r->due_at)->format('d M Y H:i') }} WIB · {{ ['pending'=>'Terjadwal','sent'=>'Terkirim ke provider','failed'=>'Gagal','review'=>'Perlu pemeriksaan','expired'=>'Terlewat','website_done'=>'Website saja','sending'=>'Diproses'][$r->state] ?? $r->state }}</summary>@endif
<form class="v8-reminder-form" method="post" action="{{ $r ? route('customer.reminders.personal.update',$r->id) : route('customer.reminders.personal.store') }}">@csrf @if($r) @method('PATCH') @endif
<label>Hewan<select name="pet_id" required><option value="">Pilih hewan</option>@foreach($pets as $pet)<option value="{{ $pet->id }}" @selected(($r->pet_id ?? old('pet_id')) == $pet->id)>{{ $pet->name }}</option>@endforeach</select></label>
<label>Nama pengingat<input name="title" maxlength="120" required value="{{ $r->title ?? old('title') }}" placeholder="Contoh: Grooming"></label>
<label>Tanggal<input type="date" name="date" required min="{{ today()->toDateString() }}" value="{{ $r ? substr($r->due_at,0,10) : old('date') }}"></label>
<label>Jam (WIB)<input type="time" name="time" required value="{{ $r ? substr($r->due_at,11,5) : old('time','09:00') }}"></label>
<label>Ingatkan sebelum<select name="lead_minutes">@foreach([60=>'1 jam',120=>'2 jam',1440=>'1 hari'] as $value=>$label)<option value="{{ $value }}" @selected(($r->lead_minutes ?? 60)==$value)>{{ $label }}</option>@endforeach</select></label>
<label>Pengulangan<select name="repeat_rule">@foreach(['once'=>'Sekali','weekly'=>'Mingguan','monthly'=>'Bulanan'] as $value=>$label)<option value="{{ $value }}" @selected(($r->repeat_rule ?? 'once')===$value)>{{ $label }}</option>@endforeach</select></label>
<button class="button">{{ $r ? 'Simpan perubahan' : 'Buat pengingat' }}</button></form>
@if($r)<p class="v9-inline-notice v10-reminder-meta">Google Calendar: {{ ['synced'=>'Tersinkron','failed'=>'Sinkronisasi gagal','pending'=>'Menunggu sinkronisasi'][($r->calendar_sync_state??'pending')]??'Belum tersinkron' }}. Gunakan sinkronisasi Google Calendar untuk memperbarui jadwal.</p><form method="post" action="{{ route('customer.reminders.personal.cancel',$r->id) }}">@csrf @method('DELETE')<button class="button button-quiet">Batalkan pengingat</button></form></details>@endif
@endforeach
{{ $personal->links() }}</section>
