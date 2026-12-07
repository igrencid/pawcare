@extends('layouts.app')
@section('title','Audit bisnis')
@section('content')
<div class="v18-workspace">
<header class="page-heading"><div><h1>Riwayat perubahan bisnis</h1><p>Telusuri perubahan paket, fasilitas, dan pengaturan.</p></div></header>
<section class="v18-card">
    <form method="get" class="v18-filter" aria-label="Filter riwayat perubahan">
        <label>Cari pengelola atau objek<input class="v18-input" type="search" name="q" maxlength="120" value="{{ request('q') }}"></label>
        <label>Modul<select class="v18-input" name="action"><option value="">Semua modul</option>@foreach(['service'=>'Paket layanan','facility'=>'Fasilitas','business'=>'Pengaturan bisnis'] as $key=>$label)<option value="{{ $key }}" @selected(request('action')===$key)>{{ $label }}</option>@endforeach</select></label>
        <label>Dari<input class="v18-input" type="date" name="from" value="{{ request('from') }}"></label>
        <label>Sampai<input class="v18-input" type="date" name="to" value="{{ request('to') }}"></label>
        <div class="v18-tools"><button type="submit" class="button">Terapkan</button><a class="text-link" href="{{ route('admin.operations.audit') }}">Reset</a></div>
    </form>
</section>
<section class="v18-card"><div class="v18-section-head"><h2>{{ $events->total() }} aktivitas</h2><p>Riwayat audit bersifat baca saja.</p></div><div class="services-table-wrap" role="region" aria-label="Riwayat perubahan" tabindex="0"><table class="services-table"><thead><tr><th>Waktu</th><th>Pengelola</th><th>Aksi</th><th>Objek</th><th>Rincian</th></tr></thead><tbody>
@php
$labels=['service.created'=>'Paket ditambahkan','service.updated'=>'Paket diperbarui','service.duplicated'=>'Paket disalin','service.deleted'=>'Paket dihapus','service.deactivated'=>'Paket dinonaktifkan','facility.saved'=>'Fasilitas disimpan','facility.deleted'=>'Fasilitas dihapus','facility.deactivated'=>'Fasilitas dinonaktifkan','business.updated'=>'Pengaturan diperbarui'];
@endphp
@forelse($events as $event)
<tr><td>{{ $event->created_at }}</td><td>{{ $event->actor??'Sistem' }}</td><td>{{ $labels[$event->action]??$event->action }}</td><td>{{ $event->subject }}</td><td><details><summary>Lihat rincian</summary><pre class="v18-audit-detail">{{ json_encode(json_decode($event->details,true),JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre></details></td></tr>
@empty<tr><td colspan="5">Belum ada perubahan sesuai filter.</td></tr>@endforelse
</tbody></table></div>{{ $events->links() }}</section></div>
@endsection
