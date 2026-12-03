@extends('layouts.app')
@section('title','Laporan operasional')
@section('content')
<header class="page-heading">
    <div><h1>Laporan operasional</h1><p>Ringkasan booking berdasarkan tanggal pembuatan reservasi.</p></div>
</header>
<form class="panel v12-filter v9-no-print" method="get" aria-label="Filter periode laporan">
    <label>Dari<input name="from" type="date" value="{{ $from }}"></label>
    <label>Sampai<input name="to" type="date" value="{{ $to }}"></label>
    <button class="button" type="submit">Tampilkan</button>
</form>
<div class="v12-report-grid" aria-label="Ringkasan periode">
    @foreach(['booking'=>['Total booking','calendar'],'completed'=>['Booking selesai','grid'],'paid_value'=>['Nilai booking lunas','wallet'],'refund_review'=>['Booking dengan refund','refresh']] as $k=>$metric)
        <section class="v12-kpi {{ $k==='paid_value'?'v12-kpi--paid':'' }}">
            <span class="v12-kpi-label"><x-v7-icon :name="$metric[1]"/>{{ $metric[0] }}</span>
            <strong>{{ $k==='paid_value'?'Rp '.number_format($summary[$k],0,',','.'):$summary[$k] }}</strong>
            <small>{{ $k==='paid_value'?'Nilai bruto booking': 'Pada periode terpilih' }}</small>
        </section>
    @endforeach
</div>
<p class="v12-report-note">Nilai lunas bukan pendapatan neto atau laporan akuntansi. Refund dan biaya provider harus direkonsiliasi terpisah.</p>
<div class="v12-section-head">
    <h2>Rincian booking</h2>
    <div class="v9-no-print hero-actions">
        <a class="button button-quiet" href="{{ route('admin.reports',['from'=>$from,'to'=>$to,'format'=>'csv']) }}">Unduh CSV (Excel)</a>
        <a class="button button-quiet" href="{{ route('admin.reports',['from'=>$from,'to'=>$to,'format'=>'print']) }}">Versi cetak / PDF</a>
        @if($print)<button class="button" onclick="window.print()">Cetak / Simpan PDF</button>@endif
    </div>
</div>
@if($print)<p>Versi cetak menampilkan maksimal 500 booking terbaru. Gunakan CSV untuk data lengkap.</p>@endif
<div class="panel v9-table-scroll v12-report-table" role="region" aria-label="Rincian booking pada periode terpilih" tabindex="0">
    <table>
        <thead><tr><th>Booking</th><th>Layanan</th><th>Status</th><th>Pembayaran</th><th>Nilai</th></tr></thead>
        <tbody>
        @forelse($bookings as $b)
            <tr>
                <td>PC-{{ str_pad($b->id,5,'0',STR_PAD_LEFT) }}</td>
                <td>{{ $b->service?->name }}</td>
                <td>{{ $b->status_label }}</td>
                <td><span class="v12-status v12-status--{{ $b->payment_status }}">{{ match($b->payment_status) { 'paid'=>'Lunas', 'unpaid'=>'Belum bayar', 'pending'=>'Menunggu pembayaran', 'failed'=>'Gagal', 'expired'=>'Kedaluwarsa', 'refunded'=>'Dikembalikan', 'partially_refunded'=>'Refund sebagian', default=>$b->payment_status } }}</span></td>
                <td class="v12-money">Rp {{ number_format($b->total_price,0,',','.') }}</td>
            </tr>
        @empty<tr><td colspan="5">Tidak ada booking pada periode ini.</td></tr>@endforelse
        </tbody>
    </table>
</div>
@unless($print){{ $bookings->links() }}@endunless
@endsection
