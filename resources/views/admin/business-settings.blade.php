@extends('layouts.app')
@section('title','Pengaturan bisnis')
@section('content')
<h1>Pengaturan bisnis</h1><p>Atur informasi publik dan jam reservasi baru. Booking yang telah dibuat tetap berlaku.</p>
<form method="post" class="panel v9-form" action="{{ route('admin.business.update') }}">@csrf @method('PATCH')
<label>Nama bisnis<input name="business_name" required maxlength="100" value="{{ old('business_name',$settings['business_name']??'PawCare') }}"></label>
<label>WhatsApp (format 628...)<input name="contact_phone" value="{{ old('contact_phone',$settings['contact_phone']??'') }}" inputmode="numeric"></label>
<label>Alamat<textarea name="address" maxlength="500">{{ old('address',$settings['address']??'') }}</textarea></label>
<div class="v9-grid"><label>Jam buka<input type="time" name="opening" value="{{ old('opening',config('booking.opening')) }}" required></label><label>Jam tutup<input type="time" name="closing" value="{{ old('closing',config('booking.closing')) }}" required></label></div>
<fieldset><legend>Hari operasional grooming & Day Care</legend><div class="v9-days">@foreach(['Sen','Sel','Rab','Kam','Jum','Sab','Min'] as $i=>$day)<label><input type="checkbox" name="working_days[]" value="{{ $i+1 }}" @checked(in_array($i+1,old('working_days',config('booking.working_days'))))>{{ $day }}</label>@endforeach</div></fieldset>
<label>Tanggal tutup (pisahkan koma)<textarea name="closed_dates" placeholder="2027-01-01,2027-01-02">{{ old('closed_dates',implode(', ',config('booking.closed_dates'))) }}</textarea></label>
<label>Foto galeri (URL HTTPS, satu per baris)<textarea name="gallery_urls">{{ old('gallery_urls',implode("\n",$settings['gallery_urls']??[])) }}</textarea></label>
<button class="button">Simpan pengaturan</button></form>
@endsection
