@extends('layouts.app')

@section('title', $pet->exists ? 'Ubah data hewan' : 'Tambah hewan')

@section('content')
@php
    $avatarConfig = old('avatar_config', $pet->avatar_config ?? []);
    $avatarColor = data_get($avatarConfig, 'color', '#f4a259');
    $avatarAnimation = data_get($avatarConfig, 'animation', 'idle');
    $avatarOutfit = data_get($avatarConfig, 'outfit', []);
@endphp

<style>
    .avatar-editor {
        margin-top: 1.5rem;
        padding: 1.25rem;
        border: 1px solid #dce7df;
        border-radius: 1rem;
        background: #fbfdfb;
    }

    .avatar-editor h2 {
        margin: 0 0 .35rem;
        color: #183b30;
        font-size: 1.35rem;
    }

    .avatar-intro {
        margin: 0 0 1rem;
        color: #687b72;
    }

    .avatar-layout {
        display: grid;
        grid-template-columns: minmax(220px, .8fr) minmax(280px, 1.2fr);
        gap: 1.25rem;
        align-items: start;
    }

    .avatar-preview-card,
    .avatar-options {
        padding: 1rem;
        border: 1px solid #e1e9e3;
        border-radius: .9rem;
        background: #fff;
    }

    .avatar-preview-card {
        text-align: center;
    }

    .avatar-stage {
        position: relative;
        display: grid;
        width: min(100%, 260px);
        height: 250px;
        margin: 0 auto .75rem;
        overflow: hidden;
        place-items: center;
        border-radius: 1rem;
        background: #f1f8f3;
    }

    .avatar-stage svg {
        width: 230px;
        max-width: 100%;
        height: 230px;
    }

    .avatar-fur {
        fill: var(--fur-color, #f4a259);
    }

    .avatar-layer {
        position: absolute;
        left: 50%;
        z-index: 2;
        display: none;
        transform: translateX(-50%);
        font-size: 2.2rem;
        line-height: 1;
        pointer-events: none;
    }

    .avatar-layer.is-visible {
        display: block;
    }

    .avatar-layer--head {
        top: 5px;
    }

    .avatar-layer--eyes {
        top: 82px;
        font-size: 1.8rem;
    }

    .avatar-layer--neck {
        top: 133px;
    }

    .avatar-layer--body {
        top: 168px;
        font-size: 2rem;
    }

    .avatar-greeting {
        margin: 0;
        color: #29483d;
        font-weight: 700;
    }

    .avatar-species-label {
        margin: .25rem 0 0;
        color: #718178;
        font-size: .9rem;
    }

    .avatar-controls {
        display: grid;
        gap: 1rem;
    }

    .avatar-control label,
    .avatar-control-title {
        display: block;
        margin-bottom: .4rem;
        color: #29483d;
        font-weight: 700;
    }

    .avatar-control select,
    .avatar-control input[type="color"] {
        width: 100%;
        min-height: 2.8rem;
        padding: .5rem .7rem;
        border: 1px solid #d6e1d9;
        border-radius: .65rem;
        background: #fff;
        color: #263b32;
    }

    .avatar-control input[type="color"] {
        padding: .25rem;
        cursor: pointer;
    }

    .avatar-outfit-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: .8rem;
    }

    .avatar-buttons {
        display: flex;
        flex-wrap: wrap;
        gap: .6rem;
    }

    .avatar-buttons button {
        min-height: 2.6rem;
        padding: .55rem .85rem;
        border: 1px solid #d6e1d9;
        border-radius: .65rem;
        background: #fff;
        color: #276b51;
        font: inherit;
        font-weight: 700;
        cursor: pointer;
    }

    .avatar-buttons button:hover {
        background: #f1f8f3;
    }

    .avatar-stage[data-animation="happy"] {
        animation: avatar-bounce .7s ease-in-out infinite alternate;
    }

    .avatar-stage[data-animation="sleep"] {
        animation: avatar-float 2s ease-in-out infinite;
    }

    .avatar-stage[data-animation="dance"] {
        animation: avatar-dance .55s ease-in-out infinite alternate;
    }

    .avatar-stage[data-animation="eat"] {
        animation: avatar-eat .35s ease-in-out infinite alternate;
    }

    @keyframes avatar-bounce {
        from { transform: translateY(0); }
        to { transform: translateY(-7px); }
    }

    @keyframes avatar-float {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(5px); }
    }

    @keyframes avatar-dance {
        from { transform: rotate(-5deg); }
        to { transform: rotate(5deg); }
    }

    @keyframes avatar-eat {
        from { transform: scale(1); }
        to { transform: scale(1.025); }
    }

    @media (max-width: 700px) {
        .avatar-layout {
            grid-template-columns: 1fr;
        }

        .avatar-outfit-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="page-heading">
    <div>
        <span class="eyebrow">Profil hewan</span>
        <h1>{{ $pet->exists ? 'Ubah data hewan' : 'Tambah hewan' }}</h1>
        <p>Isi informasi dasar dan atur avatar hewan peliharaan.</p>
    </div>
</div>

<form
    class="form-card form-wide"
    method="post"
    action="{{ $pet->exists ? route('customer.pets.update', $pet) : route('customer.pets.store') }}"
>
    @csrf

    @if ($pet->exists)
        @method('PUT')
    @endif

    <div class="form-grid">
        <label>
            Nama hewan
            <input
                id="pet-name"
                name="name"
                value="{{ old('name', $pet->name) }}"
                maxlength="100"
                required
            >
        </label>

        <label>
            Jenis
            <select id="pet-species" name="species" required>
                <option value="">Pilih jenis</option>
                @foreach (['Kucing', 'Anjing', 'Lainnya'] as $species)
                    <option
                        value="{{ $species }}"
                        @selected(old('species', $pet->species) === $species)
                    >
                        {{ $species }}
                    </option>
                @endforeach
            </select>
        </label>

        <label>Kategori kucing
            <select name="cat_class"><option value="">Pilih kategori (khusus kucing)</option>
                <option value="ras" @selected(old('cat_class',$pet->cat_class)==='ras')>Kucing ras</option>
                <option value="nonras" @selected(old('cat_class',$pet->cat_class)==='nonras')>Kucing nonras / domestik</option>
            </select>
        </label>
        <label>Jenis bulu
            <select name="coat_type"><option value="">Pilih jenis bulu</option>
                <option value="short" @selected(old('coat_type',$pet->coat_type)==='short')>Pendek</option>
                <option value="long" @selected(old('coat_type',$pet->coat_type)==='long')>Panjang</option>
            </select>
        </label>
        <label>
            Ras <span class="muted">(opsional)</span>
            <input
                name="breed"
                value="{{ old('breed', $pet->breed) }}"
                maxlength="100"
            >
        </label>

        <label>
            Usia dalam tahun <span class="muted">(opsional)</span>
            <input
                type="number"
                min="0"
                max="30"
                name="age_years"
                value="{{ old('age_years', $pet->age_years) }}"
            >
        </label>

        <label>
            Interval grooming yang disarankan
            <span class="muted">(hari, opsional)</span>
            <input
                type="number"
                min="1"
                max="365"
                name="grooming_interval_days"
                value="{{ old('grooming_interval_days', $pet->grooming_interval_days) }}"
            >
            <small>Jika diisi, nilai ini dipakai sebagai interval pengingat hewan.</small>
        </label>

        <label class="span-2">
            Catatan <span class="muted">(opsional)</span>
            <textarea name="notes" rows="4" maxlength="2000">{{ old('notes', $pet->notes) }}</textarea>
        </label>
    </div>

    <section class="avatar-editor" aria-labelledby="avatar-editor-title">
        <h2 id="avatar-editor-title">Avatar hewan</h2>
        <p class="avatar-intro">
            Pilih warna, animasi, dan outfit. Perubahannya terlihat langsung di pratinjau.
        </p>

        <div class="avatar-layout">
            <div class="avatar-preview-card">
                <div
                    class="avatar-stage"
                    id="avatar-stage"
                    data-animation="{{ $avatarAnimation }}"
                    style="--fur-color: {{ $avatarColor }}"
                >
                    <svg
                        id="pet-avatar-svg"
                        viewBox="0 0 240 240"
                        role="img"
                        aria-label="Pratinjau avatar hewan"
                    >
                        <circle cx="120" cy="120" r="108" fill="#e6f2e9" />

                        <path
                            class="avatar-fur"
                            d="M165 157 C207 148 205 190 179 188 C194 179 181 171 162 177 Z"
                        />

                        <ellipse class="avatar-fur" cx="120" cy="169" rx="56" ry="53" />
                        <ellipse class="avatar-fur" cx="83" cy="205" rx="20" ry="13" />
                        <ellipse class="avatar-fur" cx="157" cy="205" rx="20" ry="13" />

                        <g id="cat-ears">
                            <path class="avatar-fur" d="M69 82 L72 24 L111 60 Z" />
                            <path class="avatar-fur" d="M129 60 L168 24 L171 82 Z" />
                            <path d="M80 63 L82 40 L99 60 Z" fill="#ee9a9c" />
                            <path d="M141 60 L158 40 L160 63 Z" fill="#ee9a9c" />
                        </g>

                        <g id="dog-ears" style="display: none">
                            <path class="avatar-fur" d="M67 61 C34 39 34 95 61 119 L79 91 Z" />
                            <path class="avatar-fur" d="M161 91 L181 119 C208 95 206 39 173 61 Z" />
                        </g>

                        <ellipse class="avatar-fur" cx="120" cy="91" rx="67" ry="58" />

                        <ellipse cx="95" cy="96" rx="6" ry="8" fill="#263b32" />
                        <ellipse cx="145" cy="96" rx="6" ry="8" fill="#263b32" />

                        <ellipse cx="120" cy="117" rx="25" ry="18" fill="#fff4e8" />
                        <path d="M115 113 Q120 108 125 113 Q120 120 115 113" fill="#634b48" />
                        <path
                            d="M120 120 Q114 128 108 123 M120 120 Q126 128 132 123"
                            fill="none"
                            stroke="#634b48"
                            stroke-width="2.5"
                            stroke-linecap="round"
                        />
                    </svg>

                    <span class="avatar-layer avatar-layer--head" data-layer="head"></span>
                    <span class="avatar-layer avatar-layer--eyes" data-layer="eyes"></span>
                    <span class="avatar-layer avatar-layer--neck" data-layer="neck"></span>
                    <span class="avatar-layer avatar-layer--body" data-layer="body"></span>
                </div>

                <p class="avatar-greeting">
                    Halo, aku <span id="avatar-name">{{ old('name', $pet->name ?: 'Mochi') }}</span>!
                </p>
                <p class="avatar-species-label" id="avatar-species-label">
                    {{ old('species', $pet->species) ?: 'Pilih jenis hewan' }}
                </p>
            </div>

            <div class="avatar-options">
                <div class="avatar-controls">
                    <div class="avatar-control">
                        <label for="avatar-color">Warna bulu</label>
                        <input
                            id="avatar-color"
                            type="color"
                            name="avatar_config[color]"
                            value="{{ $avatarColor }}"
                        >
                    </div>

                    <div class="avatar-control">
                        <label for="avatar-animation">Animasi</label>
                        <select id="avatar-animation" name="avatar_config[animation]">
                            <option value="idle" @selected($avatarAnimation === 'idle')>😊 Santai</option>
                            <option value="happy" @selected($avatarAnimation === 'happy')>🥳 Senang</option>
                            <option value="sleep" @selected($avatarAnimation === 'sleep')>😴 Tidur</option>
                            <option value="dance" @selected($avatarAnimation === 'dance')>💃 Joget</option>
                            <option value="eat" @selected($avatarAnimation === 'eat')>🍖 Makan</option>
                        </select>
                    </div>

                    <div>
                        <span class="avatar-control-title">Outfit</span>

                        <div class="avatar-outfit-grid">
                            <div class="avatar-control">
                                <label for="outfit-head">Kepala</label>
                                <select id="outfit-head" name="avatar_config[outfit][head]">
                                    <option value="none" @selected(data_get($avatarOutfit, 'head', 'none') === 'none')>Tanpa</option>
                                    <option value="party_hat" @selected(data_get($avatarOutfit, 'head') === 'party_hat')>🎉 Topi pesta</option>
                                    <option value="crown" @selected(data_get($avatarOutfit, 'head') === 'crown')>👑 Mahkota</option>
                                    <option value="santa" @selected(data_get($avatarOutfit, 'head') === 'santa')>🎅 Santa</option>
                                    <option value="bow" @selected(data_get($avatarOutfit, 'head') === 'bow')>🎀 Pita</option>
                                </select>
                            </div>

                            <div class="avatar-control">
                                <label for="outfit-eyes">Mata</label>
                                <select id="outfit-eyes" name="avatar_config[outfit][eyes]">
                                    <option value="none" @selected(data_get($avatarOutfit, 'eyes', 'none') === 'none')>Tanpa</option>
                                    <option value="sunglasses" @selected(data_get($avatarOutfit, 'eyes') === 'sunglasses')>😎 Kacamata hitam</option>
                                    <option value="round_glasses" @selected(data_get($avatarOutfit, 'eyes') === 'round_glasses')>🤓 Kacamata bulat</option>
                                </select>
                            </div>

                            <div class="avatar-control">
                                <label for="outfit-neck">Leher</label>
                                <select id="outfit-neck" name="avatar_config[outfit][neck]">
                                    <option value="none" @selected(data_get($avatarOutfit, 'neck', 'none') === 'none')>Tanpa</option>
                                    <option value="scarf" @selected(data_get($avatarOutfit, 'neck') === 'scarf')>🧣 Syal</option>
                                    <option value="bowtie" @selected(data_get($avatarOutfit, 'neck') === 'bowtie')>🎀 Dasi kupu</option>
                                </select>
                            </div>

                            <div class="avatar-control">
                                <label for="outfit-body">Badan</label>
                                <select id="outfit-body" name="avatar_config[outfit][body]">
                                    <option value="none" @selected(data_get($avatarOutfit, 'body', 'none') === 'none')>Tanpa</option>
                                    <option value="shirt" @selected(data_get($avatarOutfit, 'body') === 'shirt')>👕 Kaos</option>
                                    <option value="cape" @selected(data_get($avatarOutfit, 'body') === 'cape')>🦸 Jubah</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div class="avatar-buttons">
                        <button type="button" id="random-outfit">🎲 Acak outfit</button>
                        <button type="button" id="clear-outfit">↺ Lepas semua</button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <div class="form-actions">
        <button class="button" type="submit">Simpan data</button>
        <a class="button button-quiet" href="{{ route('customer.pets.index') }}">Batal</a>
    </div>
</form>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const nameInput = document.getElementById('pet-name');
        const speciesInput = document.getElementById('pet-species');
        const colorInput = document.getElementById('avatar-color');
        const animationInput = document.getElementById('avatar-animation');
        const stage = document.getElementById('avatar-stage');

        const layerSelects = {
            head: document.getElementById('outfit-head'),
            eyes: document.getElementById('outfit-eyes'),
            neck: document.getElementById('outfit-neck'),
            body: document.getElementById('outfit-body'),
        };

        const outfitEmojis = {
            head: {
                none: '',
                party_hat: '🎉',
                crown: '👑',
                santa: '🎅',
                bow: '🎀',
            },
            eyes: {
                none: '',
                sunglasses: '😎',
                round_glasses: '🤓',
            },
            neck: {
                none: '',
                scarf: '🧣',
                bowtie: '🎀',
            },
            body: {
                none: '',
                shirt: '👕',
                cape: '🦸',
            },
        };

        function updateAvatar() {
            const name = nameInput.value.trim() || 'Mochi';
            const species = speciesInput.value;
            const color = colorInput.value;

            document.getElementById('avatar-name').textContent = name;
            document.getElementById('avatar-species-label').textContent =
                species || 'Pilih jenis hewan';

            stage.style.setProperty('--fur-color', color);
            stage.dataset.animation = animationInput.value;

            document.querySelectorAll('.avatar-fur').forEach((part) => {
                part.setAttribute('fill', color);
            });

            const isDog = species === 'Anjing';
            document.getElementById('cat-ears').style.display = isDog ? 'none' : '';
            document.getElementById('dog-ears').style.display = isDog ? '' : 'none';

            Object.entries(layerSelects).forEach(([layer, select]) => {
                const element = document.querySelector(`[data-layer="${layer}"]`);
                element.textContent = outfitEmojis[layer][select.value] || '';
                element.classList.toggle('is-visible', Boolean(element.textContent));
            });
        }

        nameInput.addEventListener('input', updateAvatar);
        speciesInput.addEventListener('change', updateAvatar);
        colorInput.addEventListener('input', updateAvatar);
        animationInput.addEventListener('change', updateAvatar);

        Object.values(layerSelects).forEach((select) => {
            select.addEventListener('change', updateAvatar);
        });

        document.getElementById('clear-outfit').addEventListener('click', () => {
            Object.values(layerSelects).forEach((select) => {
                select.value = 'none';
            });
            updateAvatar();
        });

        document.getElementById('random-outfit').addEventListener('click', () => {
            Object.entries(layerSelects).forEach(([layer, select]) => {
                const choices = Object.keys(outfitEmojis[layer]);
                select.value = choices[Math.floor(Math.random() * choices.length)];
            });
            updateAvatar();
        });

        updateAvatar();
    });
</script>
@endsection