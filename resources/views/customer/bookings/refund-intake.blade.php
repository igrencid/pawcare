@php($refund = \Illuminate\Support\Facades\DB::table('refund_requests')->where('booking_id',$booking->id)->where('user_id',auth()->id())->first())
@if($refund || ($booking->payment_status==='paid' && in_array($booking->status,['confirmed','cancelled','rejected'],true)))
<section class="panel section-gap"><h2>Pengembalian dana</h2>
@if($refund)
<p>RF-{{ str_pad($refund->id,5,'0',STR_PAD_LEFT) }} · <strong>{{ ['requested'=>'Pengajuan diterima','under_review'=>'Dalam peninjauan','rejected'=>'Ditolak','approved'=>'Disetujui','processing'=>'Diproses','completed'=>'Selesai'][$refund->status] ?? $refund->status }}</strong></p>
@if($refund->approved_amount!==null)<p>Nominal disetujui: <strong>Rp {{ number_format((float)$refund->approved_amount,0,',','.') }}</strong></p>@endif
<p>{{ $refund->review_note }}</p>
@if($refund->status==='completed')<p>Pengembalian dana telah tercatat pada {{ $refund->completed_at }}.</p>@elseif($refund->status==='rejected')<p>Hubungi pengelola apabila keputusan perlu ditinjau kembali.</p>@else<p>Dana belum dikonfirmasi dikembalikan melalui pengajuan ini.</p>@endif
@if($refund->status==='approved' && $refund->execution_method==='bank')@once
<link rel="stylesheet" href="{{ asset('css/v19-workflow-ui.css') }}">
@endonce
<form data-pc19-form="refund" method="post" action="{{ route('customer.refunds.destination',$booking) }}">@csrf<h3>Rekening pengembalian</h3>@if($refund->destination_encrypted)<p>Rekening telah tersimpan. Isi kembali hanya jika perlu memperbaiki data sebelum pemrosesan dimulai.</p>@endif<label for="refund-bank">Bank</label><input id="refund-bank" name="bank" required maxlength="80" autocomplete="off"><label for="refund-account">Nomor rekening</label><input id="refund-account" name="account" inputmode="numeric" pattern="[0-9]{5,30}" required autocomplete="off"><label for="refund-holder">Nama pemilik rekening</label><input id="refund-holder" name="holder" required maxlength="120" autocomplete="off"><button class="button">Simpan rekening</button></form>@endif
@elseif(!auth()->user()->hasVerifiedEmail())<p>Verifikasi email sebelum mengajukan refund. Jika akses email bermasalah, hubungi pengelola agar hak pengembalian dana tetap dapat ditinjau.</p><a href="{{ route('customer.dashboard') }}" class="button button-quiet">Verifikasi email</a>
@else<p>Ajukan peninjauan pembatalan dan pengembalian dana. Pengajuan tidak otomatis membatalkan reservasi atau mengembalikan pembayaran.</p><form data-pc19-form="refund" method="post" action="{{ route('customer.refunds.submit',$booking) }}">@csrf<label for="refund-reason">Alasan pengajuan</label><textarea id="refund-reason" name="reason" required minlength="10" maxlength="1000">{{ old('reason') }}</textarea><label><input type="checkbox" name="consent" value="1" required> Saya memahami pengajuan perlu ditinjau pengelola.</label><button class="button" type="submit">Ajukan peninjauan refund</button></form>@endif</section>
@endif
