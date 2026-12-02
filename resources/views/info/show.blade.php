@extends('layouts.app')
@php($titles = ['faq'=>'Pertanyaan umum','kontak'=>'Kontak PawCare','privasi'=>'Informasi privasi','ketentuan'=>'Informasi layanan'])
@section('title',$titles[$page])
@section('content')
<article class="panel v7-info"><span class="eyebrow">Informasi PawCare</span><h1>{{ $titles[$page] }}</h1>
@if($page==='faq')
<h2>Bagaimana cara booking?</h2><p>Masuk atau daftar, tambahkan profil hewan, pilih layanan dan jadwal, lalu konfirmasi pembayaran.</p><h2>Apa beda Hotel dan Day Care?</h2><p>Hotel dihitung per malam; Day Care adalah sesi tanpa menginap pada jam operasional.</p><h2>Bagaimana melihat status?</h2><p>Buka Booking saya untuk melihat jadwal, pembayaran dan pembaruan dari petugas.</p><h2>Bagaimana membatalkan?</h2><p>Periksa detail booking. Jika pembatalan tersedia, gunakan tombol yang disediakan. Pembatalan tidak otomatis berarti refund.</p>
@elseif($page==='kontak')
@if(config('pawcare_business.contact_email'))<p>Email: {{ config('pawcare_business.contact_email') }}</p>@endif
@if(config('pawcare_business.contact_phone'))<p>Telepon: {{ config('pawcare_business.contact_phone') }}</p>@endif
@if(config('pawcare_business.address'))<p>Alamat: {{ config('pawcare_business.address') }}</p>@endif
@if(!config('pawcare_business.contact_email') && !config('pawcare_business.contact_phone'))<p>Informasi kontak resmi belum dipublikasikan oleh pengelola.</p>@endif
<p>Jam reservasi Day Care dan grooming: {{ config('booking.opening') }}–{{ config('booking.closing') }} WIB. Ketersediaan mengikuti jadwal.</p>
@elseif($page==='privasi')
<p>Ringkasan penggunaan data, bukan kebijakan privasi final yang telah disahkan pengelola.</p><p>PawCare menyimpan informasi akun, profil hewan, reservasi dan riwayat layanan untuk menjalankan layanan. Pembayaran online menggunakan Midtrans, email menggunakan layanan pengiriman email, dan Google digunakan apabila Anda memilih integrasinya.</p><p>Kebijakan retensi data, hak pengguna dan kontak pengelola perlu ditetapkan sebelum peluncuran bisnis final.</p>
@else
<p>Ringkasan cara layanan bekerja. Ketentuan resmi bisnis dan kebijakan refund masih perlu disahkan pengelola.</p><p>Harga, jadwal dan persyaratan hewan ditampilkan pada saat reservasi. Pembayaran dan status layanan dicatat secara terpisah.</p><p>Periksa jadwal dan detail transaksi sebelum melakukan pembayaran. Hubungi pengelola untuk kondisi khusus.</p>
@endif
<a class="button button-quiet" href="{{ route('services.index') }}">Lihat layanan</a></article>
@endsection
