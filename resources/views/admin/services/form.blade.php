@extends('layouts.app')

@php
    $service = $service ?? new \App\Models\Service();
    $editing = $service->exists;
    $lockJenis = $lockJenis ?? false;
@endphp

@section('title', $editing ? 'Ubah layanan' : 'Tambah layanan')

@section('content')
<style>
    .service-page{max-width:900px;margin:0 auto;padding:24px 0 48px;color:#1f3a30}
    .service-card{background:#fff;border:1px solid #e8ece9;border-radius:20px;padding:28px}
    .service-page h1{margin:0 0 8px;font-size:30px}
    .service-muted{color:#6b7a72;margin:0 0 24px}
    .service-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}
    .service-field.full{grid-column:1/-1}
    .service-field label{display:block;margin-bottom:7px;font-weight:700}
    .service-field input:not([type="checkbox"]):not([type="file"]),
    .service-field select,
    .service-field textarea{
        width:100%;padding:12px 14px;border:1px solid #dce4df;border-radius:10px;
        color:#1f3a30;background:#fff;font:inherit
    }
    .service-field input[type="file"]{display:block;width:100%;margin-top:8px}
    .service-field textarea{min-height:110px;resize:vertical}
    .service-check{display:flex!important;align-items:center;gap:10px}
    .service-check input{width:18px}
    .service-error{color:#b3402a;font-size:13px}
    .service-alert{padding:14px 16px;background:#fff0ed;color:#a43c2b;border-radius:10px;margin-bottom:18px}
    .service-actions{display:flex;gap:10px;margin-top:22px}
    .service-button{display:inline-block;padding:11px 16px;background:#2b7355;color:#fff;border:0;border-radius:10px;font:inherit;font-weight:700;text-decoration:none;cursor:pointer}
    .service-button.secondary{background:#eef3ef;color:#1f3a30}
    .service-preview{display:block;width:240px;height:155px;object-fit:cover;border-radius:12px;margin:10px 0}
    @media(max-width:650px){
        .service-grid{grid-template-columns:1fr}
        .service-field.full{grid-column:auto}
        .service-card{padding:18px}
    }
</style>

<div class="service-page">
    <section class="service-card">
        <h1>{{ $editing ? 'Ubah layanan' : 'Tambah layanan' }}</h1>
        <p class="service-muted">Atur informasi layanan yang akan dilihat pelanggan.</p>

        @if ($errors->any())
            <div class="service-alert">
                <strong>Periksa kembali data yang kamu isi.</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form
            method="POST"
            enctype="multipart/form-data"
            action="{{ $editing ? route('admin.services.update', $service) : route('admin.services.store') }}"
        >
            @csrf

            @if ($editing)
                @method('PATCH')
            @endif

            <div class="service-grid">
                <div class="service-field">
                    <label for="jenis">Jenis layanan</label>

                    @if ($lockJenis)
                        <input type="hidden" name="jenis" value="{{ old('jenis', $service->type) }}">
                    @endif

                    <select
                        id="jenis"
                        name="{{ $lockJenis ? '' : 'jenis' }}"
                        {{ $lockJenis ? 'disabled' : '' }}
                        required
                    >
                        <option value="">Pilih jenis</option>
                        <option value="pet_hotel" @selected(old('jenis', $service->type) === 'pet_hotel')>
                            Pet hotel
                        </option>
                        <option value="grooming" @selected(old('jenis', $service->type) === 'grooming')>
                            Grooming
                        </option>
                    </select>

                    @if ($lockJenis)
                        <small>Jenis layanan tidak bisa diubah karena sudah memiliki booking atau jadwal.</small>
                    @endif

                    @error('jenis')
                        <div class="service-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="service-field">
                    <label for="nama">Nama layanan</label>
                    <input
                        id="nama"
                        name="nama"
                        type="text"
                        maxlength="100"
                        value="{{ old('nama', $service->name) }}"
                        required
                    >
                    @error('nama')
                        <div class="service-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="service-field">
                    <label for="tarif">Tarif (rupiah)</label>
                    <input
                        id="tarif"
                        name="tarif"
                        type="text"
                        inputmode="numeric"
                        value="{{ old('tarif', $service->price) }}"
                        required
                    >
                    @error('tarif')
                        <div class="service-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="service-field">
                    <label for="kapasitas">Kapasitas</label>
                    <input
                        id="kapasitas"
                        name="kapasitas"
                        type="number"
                        min="1"
                        value="{{ old('kapasitas', $service->capacity ?? 1) }}"
                        required
                    >
                    @error('kapasitas')
                        <div class="service-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="service-field grooming-field">
                    <label for="durasi">Durasi grooming (menit)</label>
                    <input
                        id="durasi"
                        name="durasi"
                        type="number"
                        min="15"
                        max="480"
                        value="{{ old('durasi', $service->duration_minutes) }}"
                    >
                    @error('durasi')
                        <div class="service-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="service-field grooming-field">
                    <label for="interval_pengingat">Interval pengingat (hari)</label>
                    <input
                        id="interval_pengingat"
                        name="interval_pengingat"
                        type="number"
                        min="1"
                        max="365"
                        value="{{ old('interval_pengingat', $service->default_reminder_interval_days) }}"
                    >
                    @error('interval_pengingat')
                        <div class="service-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="service-field full">
                    <label for="deskripsi">Deskripsi</label>
                    <textarea id="deskripsi" name="deskripsi" maxlength="1000">{{ old('deskripsi', $service->description) }}</textarea>
                    @error('deskripsi')
                        <div class="service-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="service-field full">
                    <label for="gambar">Gambar layanan</label>

                    @if ($service->image_url)
                        <img
                            class="service-preview"
                            src="{{ $service->image_url }}"
                            alt="Gambar {{ $service->name }}"
                        >
                    @endif

                    <input
                        id="gambar"
                        name="gambar"
                        type="file"
                        accept="image/jpeg,image/png,image/webp"
                    >
                    <small>JPG, PNG, atau WEBP. Maksimal 5 MB.</small>

                    @error('gambar')
                        <div class="service-error">{{ $message }}</div>
                    @enderror
                </div>

                <div class="service-field full">
                    <input type="hidden" name="aktif" value="0">
                    <label class="service-check">
                        <input
                            type="checkbox"
                            name="aktif"
                            value="1"
                            @checked((bool) old('aktif', $service->exists ? $service->is_active : true))
                        >
                        Layanan aktif dan bisa dipesan
                    </label>
                </div>
            </div>

            <div class="service-actions">
                <button class="service-button" type="submit">
                    {{ $editing ? 'Simpan perubahan' : 'Simpan layanan' }}
                </button>
                <a class="service-button secondary" href="{{ route('admin.services.index') }}">Batal</a>
            </div>
        </form>
    </section>
</div>

<script>
(() => {
    const type = document.getElementById('jenis');
    const fields = document.querySelectorAll('.grooming-field');

    function updateGroomingFields() {
        const grooming = type.value === 'grooming';

        fields.forEach((field) => {
            field.hidden = !grooming;

            const duration = field.querySelector('#durasi');
            if (duration) {
                duration.required = grooming;
            }
        });
    }

    type.addEventListener('change', updateGroomingFields);
    updateGroomingFields();
})();
</script>
@endsection