@extends('layouts.app')
@section('title','Early Health Alert')
@section('content')
<div class="page-heading"><div><span class="eyebrow">Operasional</span><h1>Peringatan kondisi hewan</h1><p>Tinjau pengamatan dan dokumentasikan tindak lanjut. Hubungi pemilik dan dokter hewan langsung jika mendesak.</p></div></div>
<div class="v7-health-tabs"><a class="button {{ $filter === 'open' ? '' : 'button-secondary' }}" href="{{ route('admin.health.index') }}">Perlu tindak lanjut</a><a class="button {{ $filter === 'resolved' ? '' : 'button-secondary' }}" href="{{ route('admin.health.index',['state'=>'resolved']) }}">Riwayat tindak lanjut</a></div>
<div class="v7-health-list">
@forelse($alerts as $update)
<article class="panel"><div class="panel-heading"><div><h2>{{ $update->booking->pet->name }}</h2><p>{{ $update->booking->customer->name }} · {{ $update->recorded_at->format('d M Y H:i') }}</p></div><a class="text-link" href="{{ route('admin.bookings.show',$update->booking) }}">Detail booking</a></div>
<p>{{ $update->condition }}</p>@include('components.health-observation',['update'=>$update])
@if(!$update->resolved_at)<form method="post" action="{{ route('admin.health.resolve',$update) }}" class="v7-health-form">@csrf @method('PATCH')<label for="resolution-{{ $update->id }}">Catatan tindak lanjut yang sudah dilakukan</label><textarea id="resolution-{{ $update->id }}" name="resolution_note" required maxlength="2000" rows="3"></textarea><button class="button">Simpan tindak lanjut</button></form>@endif
</article>
@empty<section class="panel"><h2>Tidak ada laporan</h2><p>Laporan dengan status yang dipilih akan muncul di sini.</p></section>@endforelse
</div>{{ $alerts->links() }}
@endsection
