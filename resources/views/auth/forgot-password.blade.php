@extends('layouts.app')
@section('title', 'Atur ulang kata sandi')
@section('content')<div class="form-card narrow-card"><span class="eyebrow">Pemulihan akun</span><h1>Lupa kata sandi?</h1><p class="muted">Masukkan email akun. Jika SMTP sudah dikonfigurasi, tautan pengaturan ulang akan dikirim melalui email.</p><form method="post" action="{{ route('password.email') }}">@csrf<label>Email<input type="email" name="email" value="{{ old('email') }}" required autofocus></label><button class="button button-full">Kirim tautan</button></form></div>@endsection
