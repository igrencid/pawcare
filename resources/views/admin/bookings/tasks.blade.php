@php($tasks=\Illuminate\Support\Facades\DB::table('booking_tasks')->where('booking_id',$booking->id)->orderByDesc('task_date')->orderBy('id')->paginate(30,['*'],'task_page'))
@if(in_array($booking->status,['checked_in','in_progress'],true) || $tasks->total())
<section class="admin-booking-card"><h2>Checklist operasional</h2><p>Tugas berdasarkan manfaat saat reservasi. Kebutuhan dasar dan keselamatan tetap berlaku untuk semua paket.</p>
@if(in_array($booking->status,['checked_in','in_progress'],true))@once
<link rel="stylesheet" href="{{ asset('css/v19-workflow-ui.css') }}">
@endonce
<form data-pc19-form="task" method="post" action="{{ route('admin.bookings.tasks.generate',$booking) }}">@csrf<button class="button button-quiet">Sinkronkan checklist hari ini</button></form>@endif
@forelse($tasks as $task)<div class="v184-benefit-item"><div class="v184-benefit-copy"><strong>{{ $task->title }}</strong><p>{{ $task->task_date }} · {{ ['pending'=>'Belum dilakukan','completed'=>'Selesai','skipped'=>'Dilewati dengan catatan'][$task->status]??$task->status }}</p>@if($task->note)<p>{{ $task->note }}</p>@endif
@if($task->status==='pending' && in_array($booking->status,['checked_in','in_progress'],true))<form data-pc19-form="task" method="post" action="{{ route('admin.bookings.tasks.resolve',[$booking,$task->id]) }}">@csrf @method('PATCH')<label for="task-note-{{ $task->id }}">Catatan (wajib jika dilewati)</label><input id="task-note-{{ $task->id }}" name="note" maxlength="1000"><div class="hero-actions"><button class="button" name="status" value="completed">Selesai</button><button class="button button-quiet" name="status" value="skipped">Lewati dengan alasan</button></div></form>@endif
</div></div>@empty<p>Belum ada checklist. Gunakan tombol sinkronkan jika layanan sudah dimulai.</p>@endforelse{{ $tasks->links() }}</section>
@endif
