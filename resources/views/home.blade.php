@extends('layouts.app')
@section('title', 'Pet Hotel, Day Care dan Grooming')
@section('content')
<div class="v13-home">
<section class="v13-hero">
 <div><span class="eyebrow">Pet Hotel · Day Care · Grooming</span><h1>Perawatan hewan, <span>lebih tenang.</span></h1><p>Pilih tempat menginap, penitipan harian, atau perawatan kebersihan untuk hewan kesayangan. Pantau perkembangan dan jadwal melalui akun PawCare.</p><a class="button" href="{{ route('services.index') }}">Lihat layanan dan harga</a><p class="v13-help">Tidak perlu masuk untuk melihat paket dan tarif.</p></div>
 <aside class="v14-monitor" aria-label="Contoh pemantauan kondisi hewan">
 <div class="v14-monitor-head"><span class="v14-monitor-icon"><x-v7-icon name="paw"/></span><div><strong>Kabar hewan kesayangan</strong><small>Contoh tampilan akun PawCare</small></div></div>
 @foreach(['Makan pagi','Minum','Aktivitas bermain'] as $activity)
 <div class="v14-monitor-row"><span class="v14-monitor-dot" aria-hidden="true"></span><span>{{ $activity }}</span><strong>Selesai</strong></div>
 @endforeach
 <div class="v14-monitor-note"><x-v7-icon name="bell"/><span>Pengingat perawatan berikutnya</span></div>
 </aside>
</section>
<section class="v13-section" id="layanan"><div class="v13-heading"><h2>Pilih kebutuhan hewanmu</h2><p>Bandingkan layanan sesuai kebutuhan dan anggaran.</p></div>
<div class="v13-service-grid">
@foreach(['pet_hotel'=>['Pet Hotel','Penitipan menginap','hotel-standard.svg'],'day_care'=>['Day Care','Penitipan tanpa menginap','daycare.svg'],'grooming'=>['Grooming','Mandi dan perawatan kebersihan','grooming-bath.svg']] as $key=>$info)
@php
$packages = $groups->get($key, collect());
$first = $packages->first();
@endphp
<article class="v13-service"><img src="{{ asset('images/services/'.$info[2]) }}" alt="" width="320" height="200" loading="lazy"><div class="v13-service-body"><h3>{{ $info[0] }}</h3><p>{{ $info[1] }}</p>@if($first)<p class="v13-price"><small>Mulai dari</small><strong>Rp {{ number_format((float)$first->price,0,',','.') }}</strong><small>{{ $first->unit_label }}</small></p><p>{{ $packages->count() }} pilihan paket</p>@else<p>Belum ada paket aktif.</p>@endif<a class="button" href="{{ route('services.index',['type'=>$key === 'pet_hotel' ? 'overnight' : $key]) }}">Lihat paket {{ $info[0] }}</a></div></article>
@endforeach
</div></section>
<section class="v13-section" id="fasilitas"><div class="v13-heading"><h2>Fasilitas dan layanan PawCare</h2><p>Kenali jenis perawatan dan fitur yang tersedia.</p></div>
<div class="v13-facilities"><figure>
<picture>
    <source media="(max-width: 600px) and (prefers-reduced-motion: reduce)" srcset="{{ asset('images/pawcare-facilities-mobile-static.svg') }}" width="255" height="1725">
    <source media="(max-width: 900px) and (min-width: 601px) and (prefers-reduced-motion: reduce)" srcset="{{ asset('images/pawcare-facilities-tablet-static.svg') }}" width="490" height="940">
    <source media="(prefers-reduced-motion: reduce)" srcset="{{ asset('images/pawcare-facilities-static.svg') }}" width="1000" height="630">
    <source media="(max-width: 600px)" srcset="{{ asset('images/pawcare-facilities-mobile.svg') }}" width="255" height="1725">
    <source media="(max-width: 900px)" srcset="{{ asset('images/pawcare-facilities-tablet.svg') }}" width="490" height="940">
    <img src="{{ asset('images/pawcare-facilities-animated.svg') }}" alt="Pet Hotel: penitipan menginap. Day Care: penitipan harian. Grooming: mandi dan perawatan. Pantau makan, minum, aktivitas dan pengingat melalui akun serta email. Peringatan kondisi bukan diagnosis medis." width="1000" height="630" loading="lazy">
</picture>
<figcaption class="v14-facility-caption"><span>Ilustrasi layanan, bukan foto fasilitas. Jadwal aktual mengikuti informasi jam layanan.</span><button type="button" class="button button-quiet button-small" data-v14-motion-toggle aria-pressed="false" hidden>Jeda animasi</button></figcaption>
</figure></div></section>
@if($rating && $rating->total > 0)<section class="v13-section"><h2>Penilaian pelanggan</h2><p class="v13-rating"><strong>{{ number_format($rating->average,1,',','.') }} / 5</strong> berdasarkan {{ $rating->total }} ulasan dari reservasi selesai untuk layanan aktif.</p></section>@endif
@if(!empty($business['gallery_urls']))<section class="v13-section"><h2>Galeri fasilitas</h2><div class="v13-gallery">@foreach($business['gallery_urls'] as $url)@if(is_string($url) && str_starts_with($url,'https://'))<img src="{{ $url }}" alt="Foto fasilitas yang dipublikasikan pengelola {{ $loop->iteration }}" loading="lazy" referrerpolicy="no-referrer">@endif @endforeach</div></section>@endif
<section class="v13-section v13-contact"><div><h2>Jam layanan dan bantuan</h2><p>Day Care dan Grooming: {{ config('booking.opening') }}–{{ config('booking.closing') }} WIB, mengikuti hari operasional dan ketersediaan.</p><p>Pet Hotel: masuk {{ config('booking.check_in_time') }} WIB · jemput {{ config('booking.check_out_time') }} WIB. Konfirmasi jadwal dengan pengelola.</p>@if(config('pawcare_business.address'))<p>{{ config('pawcare_business.address') }}</p>@endif</div><div><a class="button button-quiet" href="{{ route('info.show','faq') }}">Pertanyaan umum</a>@if($wa = \App\Services\BusinessSettings::whatsappUrl(config('pawcare_business.contact_phone')))<a class="button" href="{{ $wa }}" target="_blank" rel="noopener noreferrer">Hubungi WhatsApp</a>@else<a class="button" href="{{ route('info.show','kontak') }}">Informasi kontak</a>@endif</div></section>
<section class="v14-final-cta"><div><h2>Siap merawat hewan kesayangan?</h2><p>Temukan paket yang sesuai sebelum membuat reservasi.</p></div><a class="button" href="{{ route('services.index') }}">Pilih layanan</a></section>
</div>
@endsection
