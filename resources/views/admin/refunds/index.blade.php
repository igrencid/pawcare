@extends('layouts.app')
@section('title','Pengajuan pengembalian dana')
@section('content')
<header class="page-heading"><div><h1>Pengajuan pengembalian dana</h1><p>Review awal. Persetujuan finansial dan transfer belum tersedia.</p></div></header>
<section class="panel section-gap"><div class="table-wrap"><table><thead><tr><th>Reservasi</th><th>Nilai pembayaran</th><th>Alasan & status</th><th>Review</th></tr></thead><tbody>
@forelse($refunds as $r)<tr><td>#{{ $r->booking_id }}</td><td>Rp {{ number_format((float)$r->paid_amount,0,',','.') }}<br><small>{{ $r->payment_status }}</small></td><td>{{ $r->reason }}<br><strong>{{ $r->status }}</strong><br>{{ $r->review_note }}</td><td>@if(in_array($r->status,['requested','under_review'],true))<form method="post" action="{{ route('admin.refunds.review',$r->id) }}">@csrf<label for="note-{{ $r->id }}">Catatan review</label><textarea id="note-{{ $r->id }}" name="note" required minlength="5" maxlength="1000"></textarea><button class="button" name="decision" value="under_review">Tandai ditinjau</button><button class="button button-quiet" name="decision" value="rejected">Tolak</button></form>@endif</td></tr>@empty<tr><td colspan="4">Belum ada pengajuan.</td></tr>@endforelse
</tbody></table></div>{{ $refunds->links() }}</section>
@endsection
