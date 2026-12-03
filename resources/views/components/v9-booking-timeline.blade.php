@if(isset($auditEvents) && $auditEvents->isNotEmpty())
<section class="panel v9-timeline"><h2>Riwayat status</h2><ol>@foreach($auditEvents as $event)<li><time>{{ \Illuminate\Support\Carbon::parse($event->created_at)->format('d M Y, H:i') }} WIB</time><strong>{{ $event->event }}</strong>@if($event->details)<p>{{ $event->details }}</p>@endif</li>@endforeach</ol></section>
@endif
