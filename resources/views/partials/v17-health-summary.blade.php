@if($booking->hasPackageCapability('premium_health') && $booking->service->type==='pet_hotel')
<section class="panel v17-health-summary"><h2>Ringkasan Health Alert premium</h2><p>Ringkasan berdasarkan observasi yang dicatat petugas, bukan diagnosis atau pemantauan medis otomatis.</p>
@php
    $observations = $booking->monitoringUpdates;
@endphp
<div class="v17-health-grid"><div><strong>{{ $observations->count() }}</strong><span>Observasi</span></div><div><strong>{{ $observations->whereIn('severity',['attention','urgent'])->whereNull('resolved_at')->count() }}</strong><span>Perlu tindak lanjut</span></div><div><strong>{{ $observations->whereIn('severity',['attention','urgent'])->whereNotNull('resolved_at')->count() }}</strong><span>Ditindaklanjuti</span></div></div>
@if($latestObservation = $observations->first())<p>Observasi terakhir: {{ $latestObservation->recorded_at?->format('d/m/Y H:i') }} WIB · {{ $latestObservation->severity_label }}</p>@else<p>Belum ada observasi petugas.</p>@endif
@if($observations->isNotEmpty())
<h3>Perkembangan tujuh observasi terakhir</h3><div class="table-wrap"><table><thead><tr><th>Waktu</th><th>Nafsu makan</th><th>Hidrasi</th><th>Aktivitas</th><th>Penilaian petugas</th></tr></thead><tbody>
@php($labels=['normal'=>'Normal','reduced'=>'Berkurang','none'=>'Tidak ada','unknown'=>'Belum dinilai'])
@foreach($observations->take(7)->reverse() as $observation)<tr><td>{{ $observation->recorded_at?->format('d/m H:i') }} WIB</td><td>{{ $labels[$observation->appetite]??'Belum dinilai' }}</td><td>{{ $labels[$observation->hydration]??'Belum dinilai' }}</td><td>{{ $labels[$observation->energy]??'Belum dinilai' }}</td><td>{{ $observation->severity_label }}</td></tr>@endforeach
</tbody></table></div><p class="muted">Catatan perkembangan hanya mencerminkan waktu observasi; tidak memprediksi kondisi medis.</p>
@endif
</section>
@endif
