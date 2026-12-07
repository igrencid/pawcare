@extends('layouts.app')
@section('title', 'Pet Hotel, Day Care dan Grooming')
@section('content')
<div class="v13-home">
@if(!empty($business['announcement']))<div class="panel" role="status">{{ $business['announcement'] }}</div>@endif
<section class="v13-hero">
 <div><span class="eyebrow">Pet Hotel · Day Care · Grooming</span><h1>@if(!empty($business['hero_title'])){{ $business['hero_title'] }}@else Perawatan hewan, <span>lebih tenang.</span>@endif</h1><p>{{ $business['hero_description'] ?? 'Pilih tempat menginap, penitipan harian, atau perawatan kebersihan untuk hewan kesayangan. Pantau perkembangan dan jadwal melalui akun PawCare.' }}</p><a class="button" href="{{ route('services.index') }}">Lihat layanan dan harga</a><p class="v13-help">Tidak perlu masuk untuk melihat paket dan tarif.</p></div>
 <figure class="v14-monitor v14-hero-art">
  <picture>
   <source media="(prefers-reduced-motion: reduce)" srcset="{{ asset('images/pawcare-illustration-static.svg') }}">
   <img src="{{ asset('images/pawcare-illustration.svg') }}" alt="Ilustrasi animasi kucing dan anjing, dengan contoh status reservasi dan pengingat perawatan Idoy." width="660" height="490" fetchpriority="high">
  </picture>
  <figcaption>Ilustrasi pemantauan hewan (contoh).</figcaption>
 </figure>
</section>
<section class="v13-section" id="fasilitas"><div class="v13-heading"><h2>Fasilitas dan layanan PawCare</h2><p>Kenali jenis perawatan dan fitur yang tersedia.</p></div>
@include('partials.v15-facilities')
</section>
@if($rating && $rating->total > 0)<section class="v13-section"><h2>Penilaian pelanggan</h2><p class="v13-rating"><strong>{{ number_format($rating->average,1,',','.') }} / 5</strong> berdasarkan {{ $rating->total }} ulasan dari reservasi selesai untuk layanan aktif.</p></section>@endif
@if(!empty($business['gallery_urls']))<section class="v13-section"><h2>Galeri fasilitas</h2><div class="v13-gallery">@foreach($business['gallery_urls'] as $url)@if(is_string($url) && str_starts_with($url,'https://'))<img src="{{ $url }}" alt="Foto fasilitas yang dipublikasikan pengelola {{ $loop->iteration }}" loading="lazy" referrerpolicy="no-referrer">@endif @endforeach</div></section>@endif
<section class="v13-section v13-contact"><div><h2>Jam layanan dan bantuan</h2><p>Day Care dan Grooming: {{ config('booking.opening') }}–{{ config('booking.closing') }} WIB, mengikuti hari operasional dan ketersediaan.</p><p>Pet Hotel: masuk {{ config('booking.check_in_time') }} WIB · jemput {{ config('booking.check_out_time') }} WIB. Konfirmasi jadwal dengan pengelola.</p>@if(config('pawcare_business.address'))<p>{{ config('pawcare_business.address') }}</p>@endif</div><div><a class="button button-quiet" href="{{ route('info.show','faq') }}">Pertanyaan umum</a>@if($wa = \App\Services\BusinessSettings::whatsappUrl(config('pawcare_business.contact_phone')))<a class="button" href="{{ $wa }}" target="_blank" rel="noopener noreferrer">Hubungi WhatsApp</a>@else<a class="button" href="{{ route('info.show','kontak') }}">Informasi kontak</a>@endif</div></section>
<section class="v14-final-cta"><div><h2>Siap merawat hewan kesayangan?</h2><p>Temukan paket yang sesuai sebelum membuat reservasi.</p></div><a class="button" href="{{ route('services.index') }}">Pilih layanan</a></section>
</div>
@endsection
