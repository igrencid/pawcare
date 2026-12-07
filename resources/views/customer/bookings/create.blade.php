@extends('layouts.app')
@section('title','Buat booking')
@section('content')
<link rel="stylesheet" href="/css/booking-v3.css?v=18.0">
<div class="pc-reservation">
<header class="pc-heading"><span class="eyebrow">Reservasi PawCare</span><h1>Buat reservasi perawatan</h1><p>Pilih layanan, profil hewan, dan jadwal. Periksa rincian sebelum konfirmasi.</p></header>
@if($pets->isEmpty())
<section class="pc-panel"><h2>Belum ada profil hewan</h2><p>Tambahkan profil sebelum membuat reservasi.</p><a class="button" href="{{ route('customer.pets.create') }}">Tambah profil hewan</a></section>
@else
<noscript><p>Aktifkan JavaScript untuk memilih jadwal dan membuat reservasi.</p></noscript>
<form id="pc-booking" method="POST" action="{{ route('customer.bookings.store') }}" hidden novalidate>
@csrf
<ol class="pc-progress" aria-label="Tahapan reservasi">
@foreach(['Layanan','Profil hewan','Jadwal','Konfirmasi'] as $label)
<li><span class="pc-number">{{ $loop->iteration }}</span><span>{{ $label }}</span></li>
@endforeach
</ol>
<div class="pc-layout"><div class="pc-panel">
<section data-step="0"><span class="pc-kicker">LANGKAH 01 / 04</span><h2 tabindex="-1">Pilih layanan</h2><p>Pilih kategori, lalu bandingkan paket yang tersedia.</p>
<div class="pc-types"><button type="button" data-type="pet_hotel" aria-pressed="false"><strong>Pet Hotel</strong><small>Menginap per malam</small></button><button type="button" data-type="daycare" aria-pressed="false"><strong>Day Care</strong><small>Penitipan tanpa menginap</small></button><button type="button" data-type="grooming" aria-pressed="false"><strong>Grooming</strong><small>Perawatan per kunjungan</small></button></div>
<div class="pc-choices" id="pc-services">
@foreach($services as $service)
<label class="pc-choice" data-category="{{ $service->isDayCare() ? 'daycare' : $service->type }}"><input type="radio" name="service_id" value="{{ $service->id }}" data-species="{{ $service->allowed_species }}" data-cat-class="{{ $service->allowed_cat_class }}" data-max-weight="{{ $service->max_weight_kg }}" data-type="{{ $service->type }}" data-daycare="{{ $service->isDayCare() ? 1 : 0 }}" data-name="{{ $service->name }}" data-price="{{ $service->price }}" data-duration="{{ $service->duration_minutes ?: 60 }}" data-estimate="{{ \App\Services\PackageBenefits::capabilities($service)['grooming_estimate'] ? 1 : 0 }}" @checked((string)old('service_id',$selectedService)===(string)$service->id) required><img src="{{ $service->image_url }}" alt="" width="88" height="76"><span class="pc-choice-body"><strong>{{ $service->name }}</strong><small>{{ $service->description }}</small>@if($service->facilities->isNotEmpty())<small>Fasilitas: {{ $service->facilities->pluck('name')->implode(', ') }}</small>@endif @if(\App\Services\PackageBenefits::capabilities($service)['premium_health'])<small>Termasuk Health Alert premium</small>@endif
@if($service->allowed_species)<small>Untuk {{ $service->allowed_species }}</small>@endif @if($service->allowed_cat_class)<small>Kategori kucing: {{ $service->allowed_cat_class }}</small>@endif @if($service->max_weight_kg)<small>Berat maksimal {{ $service->max_weight_kg }} kg</small>@endif<span class="pc-price">Rp{{ number_format($service->price,0,',','.') }} <small>{{ $service->unit_label }}</small></span>@if($service->type==='grooming' && \App\Services\PackageBenefits::capabilities($service)['grooming_estimate'])<small>Durasi dasar {{ $service->duration_minutes ?: 60 }} menit</small>@endif</span></label>
@endforeach
</div><p id="pc-empty" hidden>Tidak ada paket yang sesuai dengan kategori dan hewan pilihan.</p></section>
<section data-step="1" hidden><span class="pc-kicker">LANGKAH 02 / 04</span><h2 tabindex="-1">Pilih profil hewan</h2><p>Pilih hewan yang akan menerima layanan.</p><div class="pc-choices">
@foreach($pets as $pet)
<label class="pc-choice"><input type="radio" name="pet_id" value="{{ $pet->id }}" data-species="{{ $pet->species }}" data-cat-class="{{ $pet->cat_class }}" data-weight="{{ $pet->weight_kg }}" data-name="{{ $pet->name }}" data-complete="{{ $pet->species !== 'Kucing' || ($pet->cat_class && $pet->coat_type) ? '1':'0' }}" data-edit="{{ route('customer.pets.edit',$pet) }}" @checked(old('pet_id', request('pet'))==$pet->id) required><span class="pc-pet-icon" aria-hidden="true">{{ mb_strtoupper(mb_substr($pet->name,0,1)) }}</span><span class="pc-choice-body"><strong>{{ $pet->name }}</strong><small>{{ $pet->species }} @if($pet->species==='Kucing') · {{ $pet->cat_class ? ucfirst($pet->cat_class) : 'Kategori belum diisi' }} · {{ $pet->coat_type === 'long' ? 'Bulu panjang' : ($pet->coat_type === 'short' ? 'Bulu pendek' : 'Jenis bulu belum diisi') }} @endif</small></span></label>
@endforeach
</div><p id="pc-pet-empty" hidden role="status">Tidak ada profil hewan yang sesuai dengan paket ini. Lengkapi jenis, kategori atau berat pada profil hewan, atau pilih paket lain.</p><p id="pc-pet-warning" hidden>Lengkapi profil terlebih dahulu. <a id="pc-edit">Edit profil</a></p><a class="pc-add" href="{{ route('customer.pets.create') }}">+ Tambah profil hewan</a></section>
<section data-step="2" hidden><span class="pc-kicker">LANGKAH 03 / 04</span><h2 tabindex="-1">Pilih jadwal</h2><p>Periksa ketersediaan sebelum melanjutkan.</p>
<div id="pc-hotel" hidden><div class="pc-dates"><label>Tanggal masuk (check-in)<input type="date" name="check_in" id="pc-in" min="{{ today()->toDateString() }}" max="{{ today()->addDays(config('booking.window_days'))->toDateString() }}" value="{{ old('check_in') }}"><small>{{ config('booking.check_in_time') }} WIB</small></label><label>Tanggal jemput (check-out)<input type="date" name="check_out" id="pc-out" value="{{ old('check_out') }}"><small>{{ config('booking.check_out_time') }} WIB</small></label></div></div>
<div id="pc-daycare" hidden><div class="pc-dates"><label>Tanggal penitipan<input type="date" name="daycare_date" id="pc-day-date" min="{{ today()->toDateString() }}" value="{{ old('daycare_date') }}"></label><label>Jam masuk<input type="time" name="daycare_start" id="pc-day-start" value="{{ old('daycare_start') }}"></label><label>Jam jemput<input type="time" name="daycare_end" id="pc-day-end" value="{{ old('daycare_end') }}"></label></div><small>Jam operasional {{ config('booking.opening') }}–{{ config('booking.closing') }} WIB. Maksimal 10 jam tanpa menginap.</small></div>
<div id="pc-groom" hidden><label class="pc-field">Tanggal grooming<input type="date" name="grooming_date" id="pc-date" min="{{ today()->toDateString() }}" max="{{ today()->addDays(config('booking.window_days'))->toDateString() }}" value="{{ old('grooming_date') }}"></label><h3>Jam kedatangan</h3><div id="pc-slots" class="pc-slots"></div><input type="hidden" name="grooming_time" id="pc-time"></div>
<div class="pc-notice" id="pc-availability" role="status" aria-live="polite">Pilih tanggal terlebih dahulu.</div><button type="button" class="pc-add" id="pc-retry">Periksa ulang ketersediaan</button></section>
<section data-step="3" hidden><span class="pc-kicker">LANGKAH 04 / 04</span><h2 tabindex="-1">Konfirmasi reservasi</h2><p>Periksa ringkasan di samping atau di bawah formulir sebelum membuat booking.</p><label class="pc-field">Nomor telepon yang dapat dihubungi<input type="tel" name="contact_phone" required maxlength="25" autocomplete="tel" value="{{ old('contact_phone', auth()->user()->phone) }}"><small>Digunakan untuk koordinasi kedatangan dan penjemputan.</small></label><label class="pc-field">Catatan untuk petugas (opsional)<textarea name="customer_note" maxlength="1500" rows="3" placeholder="Contoh: kondisi khusus atau kebutuhan perawatan">{{ old('customer_note') }}</textarea></label><fieldset class="pc-payment"><legend>Metode pembayaran</legend><label class="pc-choice"><input type="radio" name="payment_method" value="midtrans" @checked(old('payment_method','midtrans')==='midtrans') required><span><strong>Bayar online</strong><small>Melalui Midtrans</small></span></label><label class="pc-choice"><input type="radio" name="payment_method" value="pay_at_store" @checked(old('payment_method')==='pay_at_store')><span><strong>Bayar di toko</strong><small>Bayar langsung kepada petugas</small></span></label></fieldset><p class="pc-notice">Harga dan ketersediaan diperiksa ulang oleh sistem saat konfirmasi. Waktu selesai adalah estimasi.</p></section>
<p id="pc-error" class="pc-error" role="alert" hidden></p><div class="pc-actions"><button type="button" class="button button-quiet" id="pc-back" hidden>Kembali</button><button type="button" class="button" id="pc-next">Lanjutkan →</button><button type="submit" class="button" id="pc-submit" hidden>Konfirmasi reservasi</button></div></div>
<aside class="pc-panel pc-summary"><span class="pc-kicker">RINGKASAN RESERVASI</span><h2>Booking kamu</h2><dl><div><dt>Paket layanan</dt><dd id="pc-s-service">Belum dipilih</dd></div><div><dt>Profil hewan</dt><dd id="pc-s-pet">Belum dipilih</dd></div><div><dt>Jadwal</dt><dd id="pc-s-date">Belum dipilih</dd></div><div><dt>Durasi / estimasi</dt><dd id="pc-s-duration">—</dd></div></dl><div class="pc-total"><small>Perkiraan total</small><strong id="pc-total">—</strong></div><p>Biaya akhir dihitung oleh sistem sebelum pembayaran.</p></aside></div></form>
@php
    $bookingSettings = [
        'endpoint' => route('customer.bookings.slots', [], false),
        'oldTime' => old('grooming_time'),
        'maxNights' => config('booking.hotel_max_nights'),
        'hasErrors' => $errors->any(),
        'scheduleError' => $errors->has('check_in')
            || $errors->has('check_out')
            || $errors->has('grooming_time')
            || $errors->has('grooming_date') || $errors->has('daycare_date') || $errors->has('daycare_start') || $errors->has('daycare_end'),
        'petError' => $errors->has('pet_id'),
        'contactError' => $errors->has('contact_phone'),
    ];
@endphp

<script type="application/json" id="pc-settings">@json($bookingSettings)</script>
@push('scripts')<script src="/js/booking-v3.js?v=19.1" defer></script>@endpush
@endif
</div>
@endsection
