@php($facilities = collect($facilities)->filter(fn($f)=>!data_get($f,'feature_key')))
@if(count($facilities) || count(array_filter($capabilities)))
<div class="v17-benefits v18-package-benefits">
    @if(count($facilities))
        <strong>Fasilitas paket</strong>
        <ul>
            @foreach($facilities as $facility)
                <li><x-v7-icon :name="data_get($facility,'icon','layers')"/><span>{{ data_get($facility,'name') }} @if(data_get($facility,'description'))<small>— {{ data_get($facility,'description') }}</small>@endif</span></li>
            @endforeach
        </ul>
    @endif
    @if(count(array_filter($capabilities)))
        <strong>Fitur dan pelayanan terintegrasi</strong>
        <ul>
            @if(!empty($capabilities['monitoring_photo']))<li><x-v7-icon name="photo"/><span>Foto perkembangan rutin</span></li>@endif
            @if(!empty($capabilities['routine_email']))<li><x-v7-icon name="bell"/><span>Email pembaruan monitoring rutin</span></li>@endif
            @if(!empty($capabilities['grooming_reminder']))<li><x-v7-icon name="bell"/><span>Pengingat grooming otomatis</span></li>@endif
            @if(!empty($capabilities['premium_health']))<li><x-v7-icon name="eye"/><span>Health Alert premium <small>— ringkasan observasi, bukan diagnosis medis.</small></span></li>@endif
            @foreach(\App\Services\PackageBenefits::LABELS as $key=>$label)
                @if(!empty($capabilities[$key]) && in_array($key,[...\App\Services\PackageBenefits::TASK_FEATURES,'grooming_estimate'],true))<li><x-v7-icon name="layers"/><span>{{ $label }}</span></li>@endif
            @endforeach
        </ul>
    @endif
</div>
@endif
