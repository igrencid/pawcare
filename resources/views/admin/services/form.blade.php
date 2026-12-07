@extends('layouts.app')

@php
    $service = $service ?? new \App\Models\Service();
    $editing = $service->exists;
    $lockJenis = $lockJenis ?? false;
    $imageOptions = \App\Models\Service::STATIC_IMAGES;
    $selectedImage = old('gambar', $service->image_path ? basename($service->image_path) : $service->suggested_image_filename);
@endphp

@section('title', $editing ? 'Ubah layanan' : 'Tambah layanan')

@section('content')
<style>
    .service-page{max-width:960px;margin:0 auto;padding:24px 0 48px;color:#1f3a30}
    .service-card{background:#fff;border:1px solid #e8ece9;border-radius:20px;padding:28px}
    .service-page h1{margin:0 0 8px;font-size:30px}
    .service-muted{color:#6b7a72;margin:0 0 24px}
    .service-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}
    .service-field.full{grid-column:1/-1}
    .service-field label{display:block;margin-bottom:7px;font-weight:700}
    .service-field input,.service-field select,.service-field textarea{width:100%;padding:12px 14px;border:1px solid #dce4df;border-radius:10px;color:#1f3a30;background:#fff;font:inherit}
    .service-field textarea{min-height:110px;resize:vertical}
    .service-check{display:flex!important;align-items:center;gap:10px}
    .service-check input{width:18px}
    .service-error{color:#b3402a;font-size:13px}
    .service-alert{padding:14px 16px;background:#fff0ed;color:#a43c2b;border-radius:10px;margin-bottom:18px}
    .service-actions{display:flex;gap:10px;margin-top:22px}
    .service-button{display:inline-block;padding:11px 16px;background:#2b7355;color:#fff;border:0;border-radius:10px;font:inherit;font-weight:700;text-decoration:none;cursor:pointer}
    .service-button.secondary{background:#eef3ef;color:#1f3a30}
    .animation-picker{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px}
    .animation-option{display:block;position:relative;border:1px solid #dce4df;border-radius:14px;padding:10px;cursor:pointer;transition:.18s}
    .animation-option:has(input:checked){border:2px solid #2b7355;background:#f0f7f3}
    .animation-option input{position:absolute;top:12px;left:12px;width:18px;height:18px;z-index:1;accent-color:#2b7355}
    .animation-option img{display:block;width:100%;height:110px;object-fit:contain;background:#f8faf8;border-radius:9px}
    .animation-option span{display:block;margin-top:8px;font-size:13px;font-weight:700}
    @media(max-width:650px){.service-grid{grid-template-columns:1fr}.service-field.full{grid-column:auto}.service-card{padding:18px}}
</style>

<div class="service-page">
    <section class="service-card">
        <h1>{{ $editing ? 'Ubah layanan' : 'Tambah layanan' }}</h1>
        <p class="service-muted">Atur informasi, fasilitas, fitur dan ilustrasi paket yang tampil pada katalog.</p>

        @if ($errors->any())
            <div class="service-alert"><strong>Periksa kembali data yang kamu isi.</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        <form method="POST" action="{{ $editing ? route('admin.services.update', $service) : route('admin.services.store') }}">
            @csrf
            @if ($editing) @method('PATCH') @endif

            <div class="service-grid">
                <div class="service-field">
                    <label for="jenis">Jenis layanan</label>
                    @if ($lockJenis)<input type="hidden" name="jenis" value="{{ old('jenis', $service->type) }}">@endif
                    <select id="jenis" name="{{ $lockJenis ? '' : 'jenis' }}" {{ $lockJenis ? 'disabled' : '' }} required>
                        <option value="">Pilih jenis</option>
                        <option value="pet_hotel" @selected(old('jenis', $service->type) === 'pet_hotel')>Pet hotel</option>
                        <option value="grooming" @selected(old('jenis', $service->type) === 'grooming')>Grooming</option>
                    </select>
                    @if ($lockJenis)<small>Jenis layanan tidak bisa diubah karena sudah memiliki booking atau jadwal.</small>@endif
                    @error('jenis')<div class="service-error">{{ $message }}</div>@enderror
                </div>

                <div class="service-field">
                    <label for="nama">Nama layanan</label>
                    <input id="nama" name="nama" type="text" maxlength="100" value="{{ old('nama', $service->name) }}" required>
                    @error('nama')<div class="service-error">{{ $message }}</div>@enderror
                </div>

                <div class="service-field">
                    <label for="tarif">Tarif (rupiah)</label>
                    <input id="tarif" name="tarif" type="text" inputmode="numeric" value="{{ old('tarif', $service->price) }}" required>
                    @error('tarif')<div class="service-error">{{ $message }}</div>@enderror
                </div>


                <div class="service-field">
                    <label for="allowed_species">Jenis hewan yang diterima</label>
                    <select id="allowed_species" name="allowed_species">
                        <option value="">Semua jenis</option>
                        @foreach(['Kucing','Anjing','Lainnya'] as $species)
                            <option value="{{ $species }}" @selected(old('allowed_species', $service->allowed_species) === $species)>{{ $species }}</option>
                        @endforeach
                    </select>
                    <small>Aturan berlaku untuk reservasi baru dan pemulihan arsip aktif.</small>
                </div>
                <div class="service-field" id="capacity-field">
                    <label for="kapasitas">Kapasitas paket hotel / Day Care</label>
                    <input id="kapasitas" name="kapasitas" type="number" min="1" max="1000" value="{{ old('kapasitas', $service->capacity ?? config('booking.hotel_capacity')) }}">
                    <small>Hotel juga dibatasi kapasitas total {{ config('booking.hotel_capacity') }} tempat. Grooming menggunakan kapasitas petugas bersama.</small>
                </div>
                <div class="service-field grooming-field">
                    <label for="durasi">Durasi grooming (menit)</label>
                    <input id="durasi" name="durasi" type="number" min="15" max="480" value="{{ old('durasi', $service->duration_minutes) }}">
                    @error('durasi')<div class="service-error">{{ $message }}</div>@enderror
                </div>

                <div class="service-field grooming-field">
                    <label for="interval_pengingat">Interval pengingat (hari)</label>
                    <input id="interval_pengingat" name="interval_pengingat" type="number" min="1" max="365" value="{{ old('interval_pengingat', $service->default_reminder_interval_days) }}">
                    @error('interval_pengingat')<div class="service-error">{{ $message }}</div>@enderror
                </div>

                <div class="service-field full">
                    <label for="deskripsi">Deskripsi paket</label>
                    <textarea id="deskripsi" name="deskripsi" maxlength="1000">{{ old('deskripsi', $service->description) }}</textarea>
                    <small>Jelaskan paket secara singkat. Daftar fasilitas dan fitur digital diatur pada bagian manfaat paket di bawah.</small>
                    @error('deskripsi')<div class="service-error">{{ $message }}</div>@enderror
                </div>

                <div class="service-field full">
                    <label>Pilih animasi layanan</label>
                    <div class="animation-picker">
                        @foreach ($imageOptions as $filename => $label)
                            <label class="animation-option">
                                <input type="radio" name="gambar" value="{{ $filename }}" @checked($selectedImage === $filename) required>
                                <img src="{{ asset('images/services/' . $filename) }}" alt="{{ $label }}" loading="lazy">
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('gambar')<div class="service-error">{{ $message }}</div>@enderror
                    <small>Ilustrasi ini sudah tersimpan di website, jadi tidak perlu unggah file atau menyiapkan R2.</small>
                </div>

                <div class="service-field full">
                    <input type="hidden" name="aktif" value="0">
                    <label class="service-check"><input type="checkbox" name="aktif" value="1" @checked((bool) old('aktif', $service->exists ? $service->is_active : true))> Layanan aktif dan bisa dipesan</label>
                </div>
            </div>

            <section class="panel" style="margin-top:20px"><h2>Manfaat paket</h2>
            <p>Pilih fasilitas dari master. Perubahan hanya berlaku untuk reservasi baru.</p>
            <input type="hidden" name="benefits_present" value="1">
            @php
                $assignedFacilities = $service->exists ? $service->facilities()->get() : collect();
                $selectedFacilities = old('benefits_present') ? (array)old('facility_ids',[]) : $assignedFacilities->pluck('id')->all();
            @endphp
            <fieldset><legend>Fasilitas fisik dan pelayanan</legend>
            @forelse(\App\Models\Facility::where('is_active',true)->orWhereIn('id',$selectedFacilities)->orderBy('name')->get() as $facility)
            <div class="v17-facility-option"><label class="service-check"><input type="checkbox" name="facility_ids[]" value="{{ $facility->id }}" @checked(in_array($facility->id,$selectedFacilities))> {{ $facility->name }} @unless($facility->is_active)(nonaktif)@endunless</label><label class="v17-order">Urutan<input type="number" min="0" max="9999" name="facility_order[{{ $facility->id }}]" value="{{ old('facility_order.'.$facility->id,$assignedFacilities->firstWhere('id',$facility->id)?->pivot->sort_order??0) }}"></label></div>
            @empty<p>Belum ada fasilitas yang dapat dipilih. Pengelola berwenang dapat menambahkannya melalui tab Master fasilitas.</p>@endforelse
            @error('facility_ids')<p class="flash flash-error">{{ $message }}</p>@enderror
            </fieldset>
            @php
                $selectedCapabilities = old('benefits_present') ? (array)old('capabilities',[]) : array_keys(array_filter(\App\Services\PackageBenefits::capabilities($service)));
            @endphp
            <fieldset id="v17-digital-benefits"><legend>Fitur digital penitipan</legend><p>Hanya berlaku untuk Pet Hotel dan Day Care; tidak mengubah fitur grooming.</p>
            @foreach(\App\Services\PackageBenefits::LABELS as $key=>$label)<label class="service-check"><input type="checkbox" name="capabilities[]" value="{{ $key }}" @checked(in_array($key,$selectedCapabilities,true))> {{ $label }}</label>@endforeach
            <small>Catatan keselamatan dan peringatan mendesak tetap tersedia untuk semua paket. Fitur monitoring berlaku selama penitipan aktif.</small></fieldset>
            </section>
            <div class="service-actions">
                <button class="service-button" type="submit">{{ $editing ? 'Simpan perubahan' : 'Simpan layanan' }}</button>
                <a class="service-button secondary" href="{{ route('admin.services.index') }}">Batal</a>
            </div>
        </form>
        @if($editing)<form method="post" action="{{ route('admin.services.duplicate',$service) }}" class="v17-copy-form">@csrf<button type="submit" class="button button-quiet">Duplikat sebagai paket nonaktif</button></form>@endif
    </section>
</div>

<script>
(() => {
    const type = document.getElementById('jenis');
    const fields = document.querySelectorAll('.grooming-field');
    function updateGroomingFields() {
        const grooming = type.value === 'grooming';
        const digital = document.getElementById('v17-digital-benefits');
        digital.hidden = grooming;
        digital.disabled = grooming;
        document.getElementById('capacity-field').hidden = grooming;
        document.getElementById('kapasitas').required = !grooming;
        document.getElementById('kapasitas').disabled = grooming;
        fields.forEach((field) => {
            field.hidden = !grooming;
            const duration = field.querySelector('#durasi');
            if (duration) duration.required = grooming;
        });
    }
    type.addEventListener('change', updateGroomingFields);
    updateGroomingFields();
})();
</script>
@endsection
