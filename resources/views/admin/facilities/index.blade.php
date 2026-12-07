@extends('layouts.app')
@section('title','Master fasilitas')
@section('content')
<div class="v18-workspace">
    <header class="page-heading"><div><h1>Master fasilitas</h1><p>Satu daftar fasilitas dan pelayanan untuk seluruh paket.</p></div><a class="button button-quiet" href="{{ route('admin.services.create') }}">Tambah paket</a></header>
    <details class="v18-record" @if($errors->any() && !old('editing_facility')) open @endif>
        <summary>Tambah fasilitas</summary>
        <form class="v9-form" action="{{ route('admin.facilities.store') }}" method="post">
            @csrf
            @include('admin.facilities.fields')
            <button class="button" type="submit">Tambah fasilitas</button>
        </form>
    </details>
    <section class="v18-card" style="margin-top:16px">
        <div class="v18-section-head"><h2>Daftar fasilitas</h2><p>{{ $facilities->total() }} hasil. Fasilitas nonaktif tidak ditawarkan pada reservasi baru.</p></div>
        <form class="v18-filter" method="get" aria-label="Filter fasilitas">
            <label>Cari fasilitas<input class="v18-input" name="q" type="search" maxlength="100" value="{{ request('q') }}" placeholder="Nama fasilitas"></label>
            <label>Jenis<select class="v18-input" name="kind"><option value="">Semua jenis</option><option value="physical" @selected(request('kind')==='physical')>Fasilitas fisik</option><option value="service" @selected(request('kind')==='service')>Pelayanan</option></select></label>
            <label>Status<select class="v18-input" name="state"><option value="">Semua status</option><option value="active" @selected(request('state')==='active')>Aktif</option><option value="inactive" @selected(request('state')==='inactive')>Nonaktif</option></select></label>
            <div class="v18-tools"><button class="button" type="submit">Terapkan</button><a class="text-link" href="{{ route('admin.facilities.index') }}">Reset</a></div>
        </form>
        <div class="v18-records">
            @forelse($facilities as $facility)
                <details class="v18-record" @if($errors->any() && (string)old('editing_facility')===(string)$facility->id) open @endif>
                    <summary><span>{{ $facility->name }} <small>· {{ $facility->kind==='physical'?'Fasilitas fisik':'Pelayanan' }}</small></span><span class="v18-summary-meta">{{ $facility->services_count }} paket · {{ $facility->is_active?'Aktif':'Nonaktif' }}</span></summary>
                    <form class="v9-form" action="{{ route('admin.facilities.update',$facility) }}" method="post">
                        @csrf
                        @method('PATCH')
                        @include('admin.facilities.fields',['facility'=>$facility])
                        <button type="submit" class="button">Simpan perubahan</button>
                    </form>
                </details>
            @empty
                <div class="v18-empty"><x-v7-icon name="layers"/><strong>Tidak ada fasilitas</strong><span>Tambahkan fasilitas atau ubah filter.</span></div>
            @endforelse
        </div>
        {{ $facilities->links() }}
    </section>
</div>
@endsection
