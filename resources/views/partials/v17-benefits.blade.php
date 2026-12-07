@if(count($facilities) || !empty($capabilities['premium_health']) || !empty($capabilities['monitoring_photo']) || !empty($capabilities['routine_email']))
<div class="v17-benefits"><strong>Fasilitas paket</strong><ul>
@foreach($facilities as $facility)<li><x-v7-icon :name="data_get($facility,'icon','layers')"/> {{ data_get($facility,'name') }} @if(data_get($facility,'description'))<small>— {{ data_get($facility,'description') }}</small>@endif</li>@endforeach
@if(!empty($capabilities['monitoring_photo']))<li>Foto perkembangan rutin</li>@endif
@if(!empty($capabilities['routine_email']))<li>Email pembaruan monitoring rutin</li>@endif
@if(!empty($capabilities['premium_health']))<li>Health Alert premium — pemberitahuan kondisi khusus paket, bukan diagnosis medis.</li>@endif
</ul></div>
@endif
