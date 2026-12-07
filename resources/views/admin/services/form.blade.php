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


<div class="service-page v18-workspace">
    <section class="service-card v18-card">
        <h1>{{ $editing ? 'Ubah layanan' : 'Tambah layanan' }}</h1>
        <p class="service-muted">Atur informasi, fasilitas, fitur dan ilustrasi paket yang tampil pada katalog.</p>


        <form method="POST" action="{{ $editing ? route('admin.services.update', $service) : route('admin.services.store') }}">
            @csrf
            @if ($editing) @method('PATCH') @endif

            <div class="v18-section-head"><h2>Informasi dan tarif</h2><p>Lengkapi identitas dan aturan reservasi paket.</p></div>
            <div class="service-grid">
                <div class="service-field">
                    <label for="jenis">Jenis layanan</label>
                    @if ($lockJenis)<input type="hidden" name="jenis" value="{{ old('jenis', $service->type) }}">@endif
                    <select id="jenis" name="{{ $lockJenis ? '' : 'jenis' }}" {{ $lockJenis ? 'disabled' : '' }} required>
                        <option value="">Pilih jenis</option>
                        <option value="pet_hotel" @selected(old('jenis', $service->type) === 'pet_hotel')>Pet hotel</option>
                        <option value="grooming" @selected(old('jenis', $service->type) === 'grooming')>Grooming</option>
                    </select>
                    @if ($lockJenis)<small>Jenis layanan terkunci karena sudah memiliki reservasi atau jadwal.</small>@endif
                    @error('jenis')<div class="service-error">{{ $message }}</div>@enderror
                </div>

                <div class="service-field">
                    <label for="nama">Nama layanan</label>
                    <input id="nama" name="nama" type="text" maxlength="100" value="{{ old('nama', $service->name) }}" required>
                    <small>Untuk paket Day Care, sertakan “Day Care” atau “Penitipan harian” pada nama paket.</small>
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
                <div class="service-field">
                    <label for="allowed_cat_class">Kategori kucing (jika menerima kucing)</label>
                    <select id="allowed_cat_class" name="allowed_cat_class">
                        <option value="">Semua kategori</option>
                        @foreach(['ras'=>'Ras','nonras'=>'Nonras'] as $value=>$label)
                            <option value="{{ $value }}" @selected(old('allowed_cat_class',$service->allowed_cat_class)===$value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('allowed_cat_class')<div class="service-error">{{ $message }}</div>@enderror
                </div>
                <div class="service-field">
                    <label for="max_weight_kg">Berat maksimal hewan (kg)</label>
                    <input id="max_weight_kg" type="number" name="max_weight_kg" min="0.1" max="200" step="0.01" value="{{ old('max_weight_kg',$service->max_weight_kg) }}">
                    <small>Kosongkan apabila tidak ada batas berat. Profil tanpa berat tidak memenuhi paket yang memiliki batas.</small>
                    @error('max_weight_kg')<div class="service-error">{{ $message }}</div>@enderror
                </div>
                <div class="service-field" id="capacity-field">
                    <label for="kapasitas">Kapasitas paket hotel / Day Care</label>
                    <input id="kapasitas" name="kapasitas" type="number" min="1" max="1000" value="{{ old('kapasitas', $service->capacity ?? config('booking.hotel_capacity')) }}">
                    <small>Batas total seluruh paket diatur pada Pengaturan bisnis ({{ config('booking.hotel_capacity') }} tempat).</small>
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
                    <div class="v18-section-head"><h2>Ilustrasi katalog</h2><p>Pilih satu ilustrasi bawaan.</p></div>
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

                </div>

                <div class="service-field full">
                    <input type="hidden" name="aktif" value="0">
                    <label class="v18-choice"><input type="checkbox" name="aktif" value="1" @checked((bool) old('aktif', $service->exists ? $service->is_active : true))><span><strong>Layanan aktif dan bisa dipesan</strong><small>Nonaktifkan untuk menyembunyikan paket dari katalog.</small></span></label>
                </div>
            </div>

            <div class="field"><label for="service_mode">Subtipe Pet Hotel</label><select id="service_mode" name="service_mode"><option value="overnight" @selected(old('service_mode',$service->service_mode)==='overnight')>Menginap</option><option value="day_care" @selected(old('service_mode',$service->service_mode)==='day_care')>Day Care</option></select></div>
            <section class="v18-benefits" aria-labelledby="benefit-title">
                <div class="v18-section-head"><h2 id="benefit-title">Manfaat paket</h2><p>Atur manfaat untuk reservasi baru. Reservasi dengan snapshot tetap memakai manfaat saat dipesan.</p></div>
                <input type="hidden" name="benefits_present" value="1">
                @php
                    $selectedFacilities = old('benefits_present') ? (array)old('facility_ids',[]) : $assignedFacilities->pluck('id')->all();
                    $selectedFacilities = array_map('strval', array_filter($selectedFacilities, 'is_scalar'));
                @endphp
                <fieldset class="v18-fieldset">
                    <legend>Fasilitas, pelayanan dan fitur paket</legend>
                    <div class="v18-tools">
                        <span class="muted" data-facility-count aria-live="polite">{{ count($selectedFacilities) }} dipilih</span>
                        @can('manage-staff')
                        <a class="text-link" href="{{ route('admin.facilities.index') }}" target="_blank" rel="noopener">Kelola fasilitas (tab baru)</a>
                        @endcan
                    </div>
                    @if($availableFacilities->isNotEmpty())
                        <label class="v18-label" for="facility-search">Cari fasilitas</label>
                        <input class="v18-input" type="search" id="facility-search" placeholder="Nama atau jenis fasilitas" autocomplete="off">
                        <div class="v18-facility-list">
                            @foreach($availableFacilities as $facility)
                                @php
                                    $checked = in_array((string)$facility->id, $selectedFacilities, true);
                                @endphp
                                <div class="v18-facility-row" data-facility-row data-feature="{{ $facility->feature_key }}">
                                    <label class="v18-choice">
                                        <input type="checkbox" name="facility_ids[]" value="{{ $facility->id }}" @checked($checked)>
                                        <span class="v18-choice-icon"><x-v7-icon :name="$facility->icon"/></span>
                                        <span><strong>{{ $facility->name }}</strong><small>{{ $facility->feature_key ? (in_array($facility->feature_key,\App\Services\PackageBenefits::TASK_FEATURES,true) ? 'Checklist operasional' : 'Fitur digital terintegrasi') : ($facility->kind === 'physical' ? 'Fasilitas fisik' : 'Pelayanan') }} @unless($facility->is_active) · Nonaktif @endunless</small>
                                        @if($facility->description)
                                            <small>{{ $facility->description }}</small>
                                        @endif</span>
                                    </label>
                                    <label class="v18-order">Urutan<input type="number" min="0" max="9999" name="facility_order[{{ $facility->id }}]" value="{{ old('facility_order.'.$facility->id,$assignedFacilities->firstWhere('id',$facility->id)?->pivot->sort_order??0) }}" @disabled(!$checked)></label>
                                </div>
                            @endforeach
                        </div>
                        <p class="v18-empty" data-facility-no-results hidden>Tidak ada fasilitas yang cocok.</p>
                    @else
                        <div class="v18-empty"><x-v7-icon name="layers"/><strong>Belum ada fasilitas yang dapat dipilih</strong><span>Tambahkan melalui Master fasilitas, lalu muat ulang formulir sebelum mengisi data paket.</span></div>
                    @endif
                    @error('facility_ids')<p class="service-error">{{ $message }}</p>@enderror
                </fieldset>
                <fieldset class="v18-fieldset" id="v17-digital-benefits"><legend>Keselamatan dasar</legend><p class="muted">Pemberitahuan kondisi mendesak tetap tersedia untuk semua paket. Fitur sistem dipilih pada daftar fasilitas di atas.</p></fieldset>
            </section>
            <section class="v18-preview" aria-labelledby="preview-title">
                <div class="v18-section-head"><h2 id="preview-title">Pratinjau paket</h2><p>Ringkasan perubahan sebelum disimpan.</p></div>
                <div class="v18-preview-body"><img id="v18-preview-image" src="{{ asset('images/services/'.$selectedImage) }}" alt=""><div><span class="pill" id="v18-preview-type">{{ $service->type_label }}</span><h3 id="v18-preview-name">{{ old('nama',$service->name) ?: 'Nama paket' }}</h3><p id="v18-preview-description">{{ old('deskripsi',$service->description) ?: 'Deskripsi paket' }}</p><strong id="v18-preview-price">Rp {{ number_format((float)$service->price,0,',','.') }}</strong><small id="v18-preview-unit"></small><p class="muted" id="v18-preview-benefits"></p></div></div>
            </section>
            <div class="service-actions">
                <button class="button service-button" type="submit">{{ $editing ? 'Simpan perubahan' : 'Simpan layanan' }}</button>
                <a class="button button-quiet service-button secondary" href="{{ route('admin.services.index') }}">Batal</a>
            </div>
        </form>
        @if($editing)<form method="post" action="{{ route('admin.services.duplicate',$service) }}" class="v17-copy-form">@csrf<button type="submit" class="button button-quiet">Duplikat sebagai paket nonaktif</button></form>@endif
    </section>
</div>

@endsection
