@extends('layouts.app')

@section('title', 'Pet care lebih tertata')

@section('content')
<section class="hero">
    <div class="hero-copy">
        <span class="eyebrow">Pet hotel · Day care · Grooming</span>
        <h1>Perawatan hewan, lebih tenang.</h1>
        <p>Pilih layanan dan jadwal yang sesuai. Pantau kondisi hewan selama perawatan, dan terima pembaruan langsung melalui email.</p>
        <div class="hero-actions">
            <a class="button" href="{{ route('services.index') }}">Pilih layanan</a>
            <a class="button button-quiet" href="{{ auth()->check() ? (auth()->user()->isAdmin() ? route('admin.dashboard') : route('customer.bookings.index')) : route('login') }}">{{ auth()->guest() ? 'Masuk untuk booking' : (auth()->user()->isAdmin() ? 'Panel pengelola' : 'Booking saya') }}</a>
        </div>
        <div class="hero-note"><span class="dot"></span> Data dan jadwal tersimpan dalam satu akun.</div>
    </div>
    <div class="hero-art">
        <img class="hero-illustration" src="{{ asset('images/pawcare-reminders.svg') }}" alt="Ilustrasi pengingat perawatan PawCare" width="640" height="420" fetchpriority="high">
    </div>
</section>

<section class="section v10-process">
    <div class="section-heading"><div><span class="eyebrow">Cara menggunakan PawCare</span><h2>Tiga langkah sederhana</h2></div></div><ol class="v10-steps"><li><span>01</span><div><h3>Pilih layanan</h3><p>Temukan paket dan jadwal yang sesuai.</p></div></li><li><span>02</span><div><h3>Buat reservasi</h3><p>Lengkapi profil hewan dan konfirmasi booking.</p></div></li><li><span>03</span><div><h3>Pantau perawatan</h3><p>Ikuti status layanan melalui akun dan email.</p></div></li></ol>
</section>
<section class="section">
    <div class="section-heading">
        <div><span class="eyebrow">Satu platform</span><h2>Perawatan yang mudah dipantau</h2></div>
        <p>Dari reservasi hingga penjemputan, semua informasi tersedia di satu tempat.</p>
    </div>
    <div class="feature-grid">
        <article class="feature-card"><div class="feature-icon"><x-v7-icon name="home"/></div><h3>Booking terpusat</h3><p>Pilih layanan dan jadwal yang tersedia. Status booking bisa dipantau tanpa mencari percakapan lama.</p></article>
        <article class="feature-card"><div class="feature-icon"><x-v7-icon name="eye"/></div><h3>Pembaruan kondisi hewan</h3><p>Lihat pengamatan makan, minum, aktivitas, dan tindak lanjut petugas selama penitipan. Peringatan kondisi bukan diagnosis medis.</p></article>
        <article class="feature-card"><div class="feature-icon"><x-v7-icon name="refresh"/></div><h3>Riwayat & pengingat</h3><p>Riwayat grooming tersimpan per hewan. Pengingat berikutnya dihitung dari layanan yang selesai.</p></article>
    </div>
</section>

<section class="section service-preview">
    <div class="section-heading">
        <div><span class="eyebrow">Layanan PawCare</span><h2>Pilih perawatan yang dibutuhkan</h2></div>
        <a class="text-link" href="{{ route('services.index') }}">Lihat semua layanan →</a>
    </div>

    <div class="service-grid service-grid-static">
        @foreach(['pet_hotel'=>['Pet Hotel & Day Care','Penitipan menginap atau harian sesuai paket, jenis hewan dan jadwal.','hotel-standard.svg'],'grooming'=>['Grooming','Perawatan hewan sesuai persyaratan paket dan jadwal.','grooming-bath.svg']] as $type=>$info)
        <article class="service-card service-card-static"><img class="service-card-image" src="{{ asset('images/services/'.$info[2]) }}" alt="" loading="lazy"><div class="service-card-body"><h3>{{ $info[0] }}</h3><p>{{ $info[1] }}</p><a class="button" href="{{ route('services.index',['type'=>$type]) }}">Lihat paket</a></div></article>
        @endforeach
    </div>
</section>

<section class="cta-panel">
    <div><span class="eyebrow">Pelanggan baru?</span><h2>Buat profil hewan sekali, gunakan saat booking berikutnya.</h2><p>Catatan hewan dan riwayat layanan akan tersimpan di akunmu.</p></div>
    <a class="button button-light" href="{{ auth()->check() ? (auth()->user()->isAdmin() ? route('admin.dashboard') : route('customer.pets.index')) : route('register') }}">{{ auth()->check() ? 'Buka akun' : 'Buat akun pelanggan' }}</a>
</section>

<style>
    .service-grid-static { display:grid; grid-template-columns:repeat(auto-fit,minmax(250px,1fr)); gap:22px; }
    .service-card-static { overflow:hidden; padding:0; }
    .service-card-image { display:block; width:100%; height:220px; object-fit:cover; background:#eaf3ee; }
    .service-card-body { padding:20px; }
    .service-card-body h3 { margin:12px 0 8px; }
    .service-card-body p { min-height:48px; }
    @media(max-width:600px) { .service-card-image { height:190px; } }
</style>
@php($business=app(\App\Services\BusinessSettings::class)->values())
<section class="section v9-business"><h2>{{ $business['business_name']??'PawCare' }}</h2><p>Jam operasional grooming dan Day Care: {{ config('booking.opening') }}–{{ config('booking.closing') }} WIB.</p>@if(!empty($business['address']))<p>{{ $business['address'] }}</p>@endif @if(!empty($business['contact_phone']))<a class="button button-quiet" href="https://wa.me/{{ $business['contact_phone'] }}" target="_blank" rel="noopener noreferrer">Hubungi WhatsApp</a>@endif
@if(!empty($business['gallery_urls']))<h2>Galeri fasilitas</h2><div class="v9-grid v9-gallery">@foreach($business['gallery_urls'] as $url)<img src="{{ $url }}" alt="Foto fasilitas PawCare {{ $loop->iteration }}" loading="lazy" referrerpolicy="no-referrer">@endforeach</div>@endif</section>
@endsection
