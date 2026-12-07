@php
    $useOld = $errors->any() && (string)old('editing_facility') === (string)($facility->id ?? '');
@endphp
<div class="v9-grid">
    <label>Nama fasilitas<input name="name" required maxlength="100" value="{{ $useOld ? old('name') : ($facility->name ?? '') }}"></label>
    <label>Jenis<select name="kind">
        @foreach(['physical'=>'Fasilitas fisik','service'=>'Pelayanan'] as $key=>$label)
            <option value="{{ $key }}" @selected(($useOld ? old('kind') : ($facility->kind ?? 'physical')) === $key)>{{ $label }}</option>
        @endforeach
    </select></label>
</div>
<label>Deskripsi<textarea name="description" maxlength="500">{{ $useOld ? old('description') : ($facility->description ?? '') }}</textarea></label>
<div class="v9-grid">
    <label>Ikon<select name="icon">
        @foreach(\App\Models\Facility::ICONS as $key=>$label)
            <option value="{{ $key }}" @selected(($useOld ? old('icon') : ($facility->icon ?? 'layers')) === $key)>{{ $label }}</option>
        @endforeach
    </select></label>
    <label>Status<select name="is_active"><option value="1" @selected((bool)($useOld ? old('is_active',1) : ($facility->is_active ?? true)))>Aktif</option><option value="0" @selected(!(bool)($useOld ? old('is_active',1) : ($facility->is_active ?? true)))>Nonaktif</option></select></label>
</div>
