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
<div class="v13-report-insights">
<section class="panel"><h2>Booking per hari</h2><p class="muted">Tanggal dibuat · seluruh status. Hari tanpa booking tidak ditampilkan.</p><div class="v13-chart-scroll" role="region" aria-label="Jumlah booking per hari" tabindex="0">
@php
    $dailyMax = max(1, (int)$daily->max('total'));
@endphp
@forelse($daily as $day)<div class="v13-bar-row"><span>{{ \Illuminate\Support\Carbon::parse($day->day)->format('d/m/Y') }}</span><div class="v13-bar-track" aria-hidden="true"><div style="width:{{ 100 * $day->total / $dailyMax }}%"></div></div><strong>{{ $day->total }}</strong></div>@empty<p>Belum ada booking pada periode ini.</p>@endforelse</div></section>
<section class="panel"><h2>Layanan paling sering dipesan</h2><p class="muted">Lima paket dengan jumlah booking tertinggi, seluruh status.</p>
@php
    $popularMax = max(1, (int)$popular->max('total'));
@endphp
@forelse($popular as $item)<div class="v13-popular-row"><div><strong>{{ $item->service?->name ?? 'Layanan tidak tersedia' }}</strong><span>{{ $item->total }} booking</span></div><div class="v13-bar-track" aria-hidden="true"><div style="width:{{ 100 * $item->total / $popularMax }}%"></div></div></div>@empty<p>Belum ada data layanan.</p>@endforelse
</section></div>
<section class="panel v18-report-status"><div class="v18-section-head"><h2>Distribusi status reservasi</h2><p>Termasuk arsip pada periode terpilih, berdasarkan tanggal pembuatan.</p></div>
    <div class="v18-status-grid">
        @foreach(['pending'=>'Menunggu konfirmasi','confirmed'=>'Dikonfirmasi','checked_in'=>'Penitipan aktif','in_progress'=>'Dalam pengerjaan','completed'=>'Selesai','cancelled'=>'Dibatalkan','rejected'=>'Ditolak'] as $key=>$label)
            <div><span>{{ $label }}</span><strong>{{ $byStatus[$key]??0 }}</strong></div>
        @endforeach
    </div>
</section>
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
