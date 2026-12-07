@extends('layouts.app')
@section('title','Master fasilitas')
@section('content')
@include('admin.services._table-styles')
<style>
    .v12-shell.v7-portal .facility-page .services-table{min-width:640px}
    .facility-page{min-width:0}
    .facility-page .services-panel{min-width:0}
    .facility-page .v9-form{max-width:none}
    .facility-page .v18-record{margin-bottom:16px}
</style>
<div class="services-page facility-page">
    <header class="services-head"><div><h1>Master fasilitas</h1><p>Satu daftar fasilitas dan pelayanan untuk seluruh paket.</p></div><a class="button button-quiet" href="{{ route('admin.services.create') }}">Tambah paket</a></header>
    <details class="v18-record" @if($errors->any() && old('name') !== null && !old('editing_facility')) open @endif>
        <summary>Tambah fasilitas</summary>
        <form class="v9-form" action="{{ route('admin.facilities.store') }}" method="post">
            @csrf
            @include('admin.facilities.fields')
            <button class="button" type="submit">Tambah fasilitas</button>
        </form>
    </details>
    <section class="services-panel">
        <div class="v18-section-head"><h2>Daftar fasilitas</h2><p>{{ $facilities->total() }} hasil. Fasilitas nonaktif tidak ditawarkan pada reservasi baru.</p></div>
        <form class="panel v7-filter" method="get" aria-label="Filter fasilitas">
            <label>Cari fasilitas<input class="v18-input" name="q" type="search" maxlength="100" value="{{ request('q') }}" placeholder="Nama fasilitas"></label>
            <label>Jenis<select class="v18-input" name="kind"><option value="">Semua jenis</option><option value="physical" @selected(request('kind')==='physical')>Fasilitas fisik</option><option value="service" @selected(request('kind')==='service')>Pelayanan</option></select></label>
            <label>Status<select class="v18-input" name="state"><option value="">Semua status</option><option value="active" @selected(request('state')==='active')>Aktif</option><option value="inactive" @selected(request('state')==='inactive')>Nonaktif</option></select></label>
            <button class="button" type="submit">Terapkan</button><a class="text-link" href="{{ route('admin.facilities.index') }}">Reset</a>
        </form>
        @if($facilities->isEmpty())
            <div class="services-empty">Tidak ada fasilitas. Tambahkan fasilitas atau ubah filter.</div>
        @else
            <div class="services-table-wrap" role="region" aria-label="Daftar fasilitas" tabindex="0">
                <table class="services-table">
                    <colgroup><col><col><col><col><col></colgroup>
                    <thead><tr><th scope="col">Fasilitas</th><th scope="col">Jenis</th><th scope="col">Pemakaian</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead>
                    <tbody>
                        @foreach($facilities as $facility)
                            <tr>
                                <td><strong>{{ $facility->name }}</strong>@if($facility->description)<div class="services-muted">{{ $facility->description }}</div>@endif</td>
                                <td>{{ $facility->kind==='physical'?'Fasilitas fisik':'Pelayanan' }}</td>
                                <td>{{ $facility->services_count }} paket</td>
                                <td><span class="services-status {{ $facility->is_active?'active':'inactive' }}">{{ $facility->is_active?'Aktif':'Nonaktif' }}</span></td>
                                <td><div class="services-actions">
                                    <a class="services-link" href="{{ route('admin.facilities.edit',$facility) }}" aria-label="Ubah {{ $facility->name }}">Ubah</a>
                                    <button type="button" class="services-delete" data-delete data-facility data-name="{{ $facility->name }}" data-packages="{{ $facility->services_count }}" data-active="{{ $facility->is_active?'1':'0' }}" data-delete-url="{{ route('admin.facilities.destroy',$facility) }}" data-deactivate-url="{{ route('admin.facilities.deactivate',$facility) }}" aria-label="Hapus {{ $facility->name }}">Hapus</button>
                                </div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        <div style="margin-top:18px">{{ $facilities->links() }}</div>
    </section>
</div>
@include('admin.services._delete-modal')
@endsection
