@extends('layouts.app')
@section('title','Laporan operasional')
@section('content')
<h1>Laporan operasional</h1><p>Berdasarkan tanggal pembuatan booking. Nilai lunas bukan pendapatan neto atau laporan akuntansi; refund dan biaya provider harus direkonsiliasi terpisah.</p>
<form class="panel v9-grid v9-no-print" method="get"><label>Dari<input name="from" type="date" value="{{ $from }}"></label><label>Sampai<input name="to" type="date" value="{{ $to }}"></label><button class="button">Tampilkan</button></form>
<div class="v9-grid v9-report">@foreach(['booking'=>'Booking','completed'=>'Selesai','paid_value'=>'Nilai booking berstatus lunas','refund_review'=>'Booking dengan refund'] as $k=>$label)<div class="panel"><small>{{ $label }}</small><h2>{{ $k==='paid_value'?'Rp '.number_format($summary[$k],0,',','.'):$summary[$k] }}</h2></div>@endforeach</div>
<div class="v9-no-print hero-actions"><a class="button" href="{{ route('admin.reports',['from'=>$from,'to'=>$to,'format'=>'csv']) }}">Unduh CSV (Excel)</a><a class="button button-quiet" href="{{ route('admin.reports',['from'=>$from,'to'=>$to,'format'=>'print']) }}">Versi cetak / PDF</a>@if($print)<button class="button" onclick="window.print()">Cetak / Simpan PDF</button>@endif</div>
@if($print)<p>Versi cetak menampilkan maksimal 500 booking terbaru. Gunakan CSV untuk data lengkap.</p>@endif
<div class="panel v9-table-scroll"><table><thead><tr><th>Booking</th><th>Layanan</th><th>Status</th><th>Pembayaran</th><th>Nilai</th></tr></thead><tbody>@forelse($bookings as $b)<tr><td>PC-{{ str_pad($b->id,5,'0',STR_PAD_LEFT) }}</td><td>{{ $b->service?->name }}</td><td>{{ $b->status_label }}</td><td>{{ $b->payment_status }}</td><td>Rp {{ number_format($b->total_price,0,',','.') }}</td></tr>@empty<tr><td colspan="5">Tidak ada booking pada periode ini.</td></tr>@endforelse</tbody></table></div>@unless($print){{ $bookings->links() }}@endunless
@endsection
