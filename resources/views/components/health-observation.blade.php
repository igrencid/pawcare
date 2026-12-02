@if($update->severity)
<div class="v7-health v7-health--{{ $update->severity }}">
    <strong>{{ $update->severity_label }}</strong>
    <dl class="v7-observations">
        @foreach(['appetite'=>'Nafsu makan','hydration'=>'Minum','energy'=>'Aktivitas'] as $field=>$label)
        <div><dt>{{ $label }}</dt><dd>{{ ['normal'=>'Normal','reduced'=>'Berkurang','none'=>'Tidak terlihat','unknown'=>'Belum diamati'][$update->$field] ?? 'Belum dicatat' }}</dd></div>
        @endforeach
    </dl>
    @if($update->action_note)<p><strong>Tindakan:</strong> {{ $update->action_note }}</p>@endif
    @if($update->resolved_at)<p><strong>Tindak lanjut dicatat:</strong> {{ $update->resolution_note }}</p><small>{{ $update->resolved_at->format('d M Y H:i') }}</small>
    @elseif($update->severity !== 'normal')<p>Menunggu tindak lanjut petugas.</p>@endif
    <small>Observasi petugas, bukan diagnosis medis.</small>
</div>
@endif
