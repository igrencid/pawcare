@extends('layouts.app')
@section('title', 'Atur ulang kata sandi')
@section('content')<div class="form-card narrow-card"><span class="eyebrow">Pemulihan akun</span><h1>Lupa kata sandi?</h1><p class="muted">Masukkan alamat email akun Anda. Jika terdaftar, tautan pengaturan ulang kata sandi akan dikirim. Periksa juga folder spam.</p><form method="post" action="{{ route('password.email') }}">@csrf<label>Email<input type="email" name="email" value="{{ old('email') }}" required autofocus></label><button class="button button-full">Kirim tautan</button></form></div>@endsection
