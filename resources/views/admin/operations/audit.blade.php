@extends('layouts.app')
@section('title','Audit bisnis')
@section('content')
<h1>Audit bisnis</h1><p>Riwayat perubahan paket, fasilitas, dan pengaturan V17. Tidak mencatat kata sandi atau token.</p>
<div class="panel"><div class="services-table-wrap"><table class="services-table"><thead><tr><th>Waktu</th><th>Pengelola</th><th>Aksi</th><th>Objek</th><th>Rincian</th></tr></thead><tbody>@forelse($events as $event)<tr><td>{{ $event->created_at }}</td><td>{{ $event->actor??'Sistem' }}</td><td>{{ $event->action }}</td><td>{{ $event->subject }}</td><td><details><summary>Lihat</summary><pre class="v17-audit-detail">{{ json_encode(json_decode($event->details,true),JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre></details></td></tr>@empty<tr><td colspan="5">Belum ada perubahan.</td></tr>@endforelse</tbody></table></div>{{ $events->links() }}</div>
@endsection
