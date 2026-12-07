@extends('layouts.app')
@section('title','Pengembalian dana')
@section('content')
<header class="page-heading"><div><h1>Pengembalian dana</h1><p>Kelola pengajuan, persetujuan nominal dan rekonsiliasi transaksi.</p></div></header>
<div class="v12-report-grid">
@foreach(['requested'=>'Pengajuan baru','under_review'=>'Dalam review','approved'=>'Disetujui','processing'=>'Diproses','completed'=>'Selesai'] as $key=>$label)
<section class="v12-kpi"><span class="v12-kpi-label">{{ $label }}</span><strong>{{ $counts[$key]??0 }}</strong></section>
@endforeach
</div>
<form class="panel v12-filter" method="get"><label>Cari<input name="q" value="{{ request('q') }}" placeholder="Nama pelanggan / nomor booking"></label><label>Status<select name="status"><option value="">Semua</option>@foreach(['requested'=>'Baru','under_review'=>'Review','approved'=>'Disetujui','processing'=>'Diproses','completed'=>'Selesai','rejected'=>'Ditolak'] as $key=>$label)<option value="{{ $key }}" @selected(request('status')===$key)>{{ $label }}</option>@endforeach</select></label><button class="button">Tampilkan</button></form>
<section class="panel section-gap"><div class="table-wrap"><table><thead><tr><th>Pengajuan</th><th>Pelanggan</th><th>Nilai pembayaran</th><th>Nominal disetujui</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
@forelse($refunds as $r)<tr><td>RF-{{ str_pad($r->id,5,'0',STR_PAD_LEFT) }}<br><small>PC-{{ str_pad($r->booking_id,5,'0',STR_PAD_LEFT) }}</small></td><td>{{ $r->customer_name }}</td><td>Rp {{ number_format((float)$r->paid_amount,0,',','.') }}</td><td>{{ $r->approved_amount===null?'—':'Rp '.number_format((float)$r->approved_amount,0,',','.') }}</td><td>{{ ['requested'=>'Baru','under_review'=>'Review','approved'=>'Disetujui','processing'=>'Diproses','completed'=>'Selesai','rejected'=>'Ditolak'][$r->status]??$r->status }}</td><td><a class="button button-quiet" href="{{ route('admin.refunds.show',$r->id) }}">Detail</a></td></tr>@empty<tr><td colspan="6">Belum ada pengajuan sesuai filter.</td></tr>@endforelse
</tbody></table></div>{{ $refunds->links() }}</section>
@endsection
