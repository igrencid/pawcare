@extends('layouts.app')
@section('title','Ubah fasilitas')
@section('content')
@include('admin.services._table-styles')
<div class="services-page">
    <header class="services-head"><div><h1>Ubah fasilitas</h1><p>Perbarui informasi fasilitas dan pelayanan.</p></div><a class="button button-quiet" href="{{ route('admin.facilities.index') }}">Kembali</a></header>
    <section class="services-panel">
        <form class="v9-form" action="{{ route('admin.facilities.update',$facility) }}" method="post">
            @csrf
            @method('PATCH')
            @include('admin.facilities.fields',['facility'=>$facility])
            <div class="v18-tools"><a class="button button-quiet" href="{{ route('admin.facilities.index') }}">Batal</a><button class="button" type="submit">Simpan perubahan</button></div>
        </form>
    </section>
</div>
@endsection
