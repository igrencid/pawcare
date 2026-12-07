@if($booking->hasPackageCapability('premium_health') && $booking->service->type==='pet_hotel')
<section class="panel v17-health-summary"><h2>Ringkasan Health Alert premium</h2><p>Ringkasan berdasarkan observasi yang dicatat petugas, bukan diagnosis atau pemantauan medis otomatis.</p>
@php
    $observations = $booking->monitoringUpdates;
@endphp
<div class="v17-health-grid"><div><strong>{{ $observations->count() }}</strong><span>Observasi</span></div><div><strong>{{ $observations->whereIn('severity',['attention','urgent'])->whereNull('resolved_at')->count() }}</strong><span>Perlu tindak lanjut</span></div><div><strong>{{ $observations->whereIn('severity',['attention','urgent'])->whereNotNull('resolved_at')->count() }}</strong><span>Ditindaklanjuti</span></div></div>
@if($latestObservation = $observations->first())<p>Observasi terakhir: {{ $latestObservation->recorded_at?->format('d/m/Y H:i') }} WIB · {{ $latestObservation->severity_label }}</p>@else<p>Belum ada observasi petugas.</p>@endif
</section>
@endif
