@extends('layouts.app')
@php($titles = ['faq'=>'Pertanyaan umum','kontak'=>'Kontak PawCare','privasi'=>'Informasi privasi','ketentuan'=>'Informasi layanan'])
@section('title',$titles[$page])
@section('content')
<article class="panel v7-info"><span class="eyebrow">Informasi PawCare</span><h1>{{ $titles[$page] }}</h1>
@if($page==='faq')
<p>Temukan jawaban mengenai reservasi dan layanan PawCare.</p>
<details class="v10-faq" open><summary>Bagaimana cara booking?</summary><p>Masuk atau daftar, tambahkan profil hewan, pilih layanan dan jadwal, lalu konfirmasi pembayaran.</p></details>
<details class="v10-faq"><summary>Apa beda Hotel dan Day Care?</summary><p>Hotel dihitung per malam; Day Care adalah sesi tanpa menginap pada jam operasional.</p></details>
<details class="v10-faq"><summary>Bagaimana melihat status?</summary><p>Buka Reservasi saya untuk melihat jadwal, pembayaran dan pembaruan dari petugas.</p></details>
<details class="v10-faq"><summary>Bagaimana membatalkan?</summary><p>Periksa detail booking. Jika pembatalan tersedia, gunakan tombol yang disediakan. Pembatalan tidak otomatis berarti refund.</p></details>
@if(!empty($business['faq_text']))<section><h2>Informasi tambahan</h2><p style="white-space:pre-line">{{ $business['faq_text'] }}</p></section>@endif
@elseif($page==='kontak')
@if(config('pawcare_business.contact_email'))<p>Email: {{ config('pawcare_business.contact_email') }}</p>@endif
@if(config('pawcare_business.contact_phone'))<p>Telepon: {{ config('pawcare_business.contact_phone') }}</p>@endif
@if($wa = \App\Services\BusinessSettings::whatsappUrl(config('pawcare_business.contact_phone')))<p><a class="button" href="{{ $wa }}" target="_blank" rel="noopener noreferrer">Hubungi WhatsApp</a></p>@endif
@if(config('pawcare_business.address'))<p>Alamat: {{ config('pawcare_business.address') }}</p>@endif
@if(!config('pawcare_business.contact_email') && !config('pawcare_business.contact_phone'))<p>Informasi kontak resmi belum dipublikasikan oleh pengelola.</p>@endif
<p>Jam reservasi Day Care dan grooming: {{ config('booking.opening') }}–{{ config('booking.closing') }} WIB. Ketersediaan mengikuti jadwal.</p>
@elseif($page==='privasi')
@if(!empty($business['privacy_text']))<p style="white-space:pre-line">{{ $business['privacy_text'] }}</p>@else
<p>Ringkasan penggunaan data, bukan kebijakan privasi final yang telah disahkan pengelola.</p><p>PawCare menyimpan informasi akun, profil hewan, reservasi dan riwayat layanan untuk menjalankan layanan. Pembayaran online menggunakan Midtrans, email menggunakan layanan pengiriman email, dan Google digunakan apabila Anda memilih integrasinya.</p><p>Kebijakan retensi data, hak pengguna dan kontak pengelola perlu ditetapkan sebelum peluncuran bisnis final.</p>
@endif
@else
@if(!empty($business['terms_text']))<p style="white-space:pre-line">{{ $business['terms_text'] }}</p>@else
<p>Ringkasan cara layanan bekerja. Ketentuan resmi bisnis dan kebijakan refund masih perlu disahkan pengelola.</p><p>Harga, jadwal dan persyaratan hewan ditampilkan pada saat reservasi. Pembayaran dan status layanan dicatat secara terpisah.</p><p>Periksa jadwal dan detail transaksi sebelum melakukan pembayaran. Hubungi pengelola untuk kondisi khusus.</p>
@endif
@endif
<a class="button button-quiet" href="{{ route('services.index') }}">Lihat layanan</a></article>
@endsection
