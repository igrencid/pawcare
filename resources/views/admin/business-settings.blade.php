@extends('layouts.app')
@section('title','Pengaturan bisnis')
@section('content')
<div class="v18-workspace v18-settings">
<header class="page-heading"><div><h1>Pengaturan bisnis</h1><p>Kelola identitas, kapasitas dan konten publik. Reservasi lama tetap berlaku.</p></div></header>
<form method="post" class="panel v9-form v18-card" action="{{ route('admin.business.update') }}">@csrf @method('PATCH')
<section class="v18-setting-section"><div class="v18-section-head"><h2>Identitas dan kontak</h2><p>Informasi yang dilihat pelanggan.</p></div>
<label>Nama bisnis<input name="business_name" required maxlength="100" value="{{ old('business_name',$settings['business_name']??'PawCare') }}"></label>
<label>WhatsApp (format 628...)<input name="contact_phone" value="{{ old('contact_phone',$settings['contact_phone']??'') }}" inputmode="numeric"></label>
<label>Alamat<textarea name="address" maxlength="500">{{ old('address',$settings['address']??'') }}</textarea></label>
<label>Email kontak<input type="email" name="contact_email" value="{{ old('contact_email',$settings['contact_email']??config('pawcare_business.contact_email')) }}"></label>
</section>
<section class="v18-setting-section"><div class="v18-section-head"><h2>Jam dan kapasitas operasional</h2><p>Batas bersama untuk reservasi baru.</p></div>
<div class="v9-grid"><label>Jam buka<input type="time" name="opening" value="{{ old('opening',config('booking.opening')) }}" required></label><label>Jam tutup<input type="time" name="closing" value="{{ old('closing',config('booking.closing')) }}" required></label></div>
<fieldset><legend>Hari operasional grooming & Day Care</legend><div class="v9-days">@foreach(['Sen','Sel','Rab','Kam','Jum','Sab','Min'] as $i=>$day)<label><input type="checkbox" name="working_days[]" value="{{ $i+1 }}" @checked(in_array($i+1,old('working_days',config('booking.working_days'))))>{{ $day }}</label>@endforeach</div></fieldset>
<label>Tanggal tutup (pisahkan koma)<textarea name="closed_dates" placeholder="2027-01-01,2027-01-02">{{ old('closed_dates',implode(', ',config('booking.closed_dates'))) }}</textarea></label>
<div class="v9-grid"><label>Kapasitas total hotel<input type="number" min="1" max="1000" name="hotel_capacity" value="{{ old('hotel_capacity',config('booking.hotel_capacity')) }}" required></label><label>Jumlah petugas grooming<input type="number" min="1" max="100" name="groomers" value="{{ old('groomers',config('booking.groomers')) }}" required></label></div><p>Penurunan kapasitas tidak membatalkan reservasi lama. Reservasi baru mengikuti ketersediaan terbaru.</p>
</section>
<section class="v18-setting-section"><div class="v18-section-head"><h2>Konten website</h2><p>Gunakan teks biasa. Kosongkan untuk menggunakan informasi bawaan.</p></div>
<label>Foto galeri (URL HTTPS, satu per baris)<textarea name="gallery_urls">{{ old('gallery_urls',implode("\n",$settings['gallery_urls']??[])) }}</textarea></label>
<label>Pengumuman beranda<textarea name="announcement" maxlength="500">{{ old('announcement',$settings['announcement']??'') }}</textarea></label>
<label>Informasi FAQ tambahan<textarea name="faq_text" maxlength="4000">{{ old('faq_text',$settings['faq_text']??'') }}</textarea></label>

<label>Judul beranda<input name="hero_title" maxlength="100" value="{{ old('hero_title',$settings['hero_title']??'') }}"></label>
<label>Deskripsi beranda<textarea name="hero_description" maxlength="500">{{ old('hero_description',$settings['hero_description']??'') }}</textarea></label>
</section>
<section class="v18-setting-section"><div class="v18-section-head"><h2>Kebijakan dan ketentuan</h2><p>Pastikan isi telah disetujui pengelola sebelum dipublikasikan.</p></div>
<label>Kebijakan privasi<textarea name="privacy_text" maxlength="10000">{{ old('privacy_text',$settings['privacy_text']??'') }}</textarea></label>
<label>Syarat dan ketentuan<textarea name="terms_text" maxlength="10000">{{ old('terms_text',$settings['terms_text']??'') }}</textarea></label>
</section>
<div class="v18-settings-submit"><button class="button" type="submit">Simpan pengaturan</button></div></form>
</div>
@endsection
