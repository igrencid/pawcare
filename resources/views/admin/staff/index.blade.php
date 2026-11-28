@extends('layouts.app')
@section('title', 'Kelola pengelola')
@section('content')
<div class="page-heading">
    <div><span class="eyebrow">Akses sistem</span><h1>Akun pengelola</h1><p>Kelola akses admin PawCare. Kata sandi hanya diubah saat diisi.</p></div>
</div>
<div class="content-grid schedule-grid">
    <section class="panel">
        <span class="eyebrow">Akun baru</span><h2>Tambah pengelola</h2>
        <form method="post" action="{{ route('admin.staff.store') }}">
            @csrf
            <label>Nama<input name="name" value="{{ old('name') }}" maxlength="120" autocomplete="name" required></label>
            <label>Email<input type="email" name="email" value="{{ old('email') }}" maxlength="255" autocomplete="email" required></label>
            <label>Nomor telepon <span class="muted">(opsional)</span><input name="phone" value="{{ old('phone') }}" maxlength="30" autocomplete="tel"></label>
            <label>Kata sandi<input type="password" name="password" minlength="10" autocomplete="new-password" required><small>Minimal 10 karakter, dengan huruf besar, huruf kecil, dan angka.</small></label>
            <label>Ulangi kata sandi<input type="password" name="password_confirmation" minlength="10" autocomplete="new-password" required></label>
            <button class="button button-full">Buat akun pengelola</button>
        </form>
    </section>
    <section class="panel">
        <div class="panel-heading"><div><span class="eyebrow">Akses aktif</span><h2>Daftar pengelola</h2></div><span class="pill pill-soft">{{ $staff->total() }} akun</span></div>
        <div class="schedule-list">
            @foreach($staff as $member)
                <article class="schedule-item">
                    <div class="schedule-item-heading"><div><strong>{{ $member->name }}</strong><span>{{ $member->email }}{{ $member->phone ? ' · '.$member->phone : '' }}</span></div><span class="status status-confirmed">Admin</span></div>
                    <form method="post" action="{{ route('admin.staff.update', $member) }}" class="form-grid staff-edit-form">
                        @csrf @method('PATCH')
                        <label>Nama<input name="name" value="{{ $member->name }}" maxlength="120" required></label>
                        <label>Email<input type="email" name="email" value="{{ $member->email }}" maxlength="255" required></label>
                        <label>Telepon<input name="phone" value="{{ $member->phone }}" maxlength="30"></label>
                        <label>Kata sandi baru <span class="muted">(opsional)</span><input type="password" name="password" minlength="10" autocomplete="new-password"><small>Biarkan kosong untuk tidak mengubah kata sandi.</small></label>
                        <label>Ulangi kata sandi<input type="password" name="password_confirmation" minlength="10" autocomplete="new-password"></label>
                        <div class="span-2 staff-actions"><button class="button button-small">Simpan perubahan</button>
                            @if($member->id === auth()->id())<span class="muted">Akun yang sedang digunakan</span>@endif
                        </div>
                    </form>
                    @if($member->id !== auth()->id())
                        <form method="post" action="{{ route('admin.staff.destroy', $member) }}" onsubmit="return confirm('Hapus akses admin {{ addslashes($member->name) }}?')">@csrf @method('DELETE')<button class="text-button danger-text">Hapus akses</button></form>
                    @endif
                </article>
            @endforeach
        </div>
        <div class="pagination-wrap">{{ $staff->links() }}</div>
    </section>
</div>
@endsection
