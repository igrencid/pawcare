@php
    $facilities = data_get($snapshot, 'facilities', []) ?? [];
    $capabilities = data_get($snapshot, 'capabilities', []) ?? [];
    $digital = [
        'monitoring_photo' => ['photo', 'Foto perkembangan rutin', 'Dokumentasi perkembangan hewan selama penitipan.'],
        'routine_email' => ['bell', 'Email pembaruan monitoring rutin', 'Pembaruan monitoring melalui email.'],
        'grooming_reminder' => ['bell', 'Pengingat grooming otomatis', 'Pengingat perawatan setelah grooming selesai.'],
        'premium_health' => ['eye', 'Health Alert premium', 'Ringkasan observasi dan tren kondisi, bukan diagnosis medis.'],
        'grooming_estimate' => ['clock', 'Estimasi waktu grooming', 'Perkiraan waktu penyelesaian.'],
    ];
    $operational = array_filter(\App\Services\PackageBenefits::LABELS, fn($label,$key)=>in_array($key,\App\Services\PackageBenefits::TASK_FEATURES,true)&&!empty($capabilities[$key]), ARRAY_FILTER_USE_BOTH);
    $enabledDigital = array_filter($digital, fn ($item, $key) => !empty($capabilities[$key]), ARRAY_FILTER_USE_BOTH);
@endphp
<header class="v184-benefits-header">
    <div>
        <h2>Manfaat paket saat reservasi</h2>
        <h3>{{ data_get($snapshot, 'name') }}</h3>
        <p>Fasilitas dan pelayanan yang tercatat untuk reservasi ini.</p>
    </div>
    @if(is_numeric(data_get($snapshot, 'unit_price')))
        <div class="v184-benefits-price"><span>Tarif dasar</span><strong>Rp{{ number_format((float) data_get($snapshot, 'unit_price'), 0, ',', '.') }}</strong></div>
    @endif
</header>
@if(count($facilities))
    <h3 class="v184-benefits-label">Fasilitas &amp; pelayanan</h3>
    <ul class="v184-benefits-grid" role="list">
        @foreach($facilities as $facility)
            <li class="v184-benefit-item">
                <span class="v184-benefit-icon"><x-v7-icon :name="data_get($facility, 'icon', 'layers')"/></span>
                <div class="v184-benefit-copy">
                    <strong>{{ data_get($facility, 'name') }}</strong>
                    @if(data_get($facility, 'description'))<p>{{ data_get($facility, 'description') }}</p>@endif
                </div>
            </li>
        @endforeach
    </ul>
@endif
@if(count($operational))
    <h3 class="v184-benefits-label">Pelayanan terjadwal</h3><ul class="v184-benefits-grid">@foreach($operational as $label)<li class="v184-benefit-item"><span class="v184-benefit-icon"><x-v7-icon name="layers"/></span><div class="v184-benefit-copy"><strong>{{ $label }}</strong><p>Dicatat pada checklist petugas.</p></div></li>@endforeach</ul>
@endif
@if(count($enabledDigital))
    <h3 class="v184-benefits-label">Fitur digital</h3>
    <ul class="v184-digital-list" role="list">
        @foreach($enabledDigital as [$icon, $name, $description])
            <li class="v184-benefit-item">
                <span class="v184-benefit-icon"><x-v7-icon :name="$icon"/></span>
                <div class="v184-benefit-copy"><strong>{{ $name }}</strong><p>{{ $description }}</p></div>
                <svg class="v184-benefit-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/></svg>
            </li>
        @endforeach
    </ul>
@endif
@if(!count($facilities) && !count($enabledDigital) && !count($operational))
    <p class="v184-benefits-empty">Tidak ada manfaat tambahan yang tercatat pada reservasi ini.</p>
@endif
<p class="v184-benefits-note">Manfaat paket mengikuti data yang tercatat saat reservasi dibuat.</p>
