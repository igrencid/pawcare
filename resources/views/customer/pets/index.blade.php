@extends('layouts.app')

@section('title', 'Data hewan')

@section('content')
<link rel="stylesheet" href="/css/pet-avatar-3d.css?v=1">

<div class="page-heading">
    <div>
        <span class="eyebrow">Data pelanggan</span>
        <h1>Hewan peliharaan</h1>
        <p>Informasi ini dipakai untuk booking dan riwayat layananmu.</p>
    </div>

    <a class="button" href="{{ route('customer.pets.create') }}">
        + Tambah hewan
    </a>
</div>

<div class="pet-grid">
    @forelse ($pets as $pet)
        @php
            $avatarConfig = $pet->avatar_config ?? [];
            $avatarColor = data_get($avatarConfig, 'color', '#f4a259');
            $avatarAnimation = data_get($avatarConfig, 'animation', 'idle');
            $outfit = data_get($avatarConfig, 'outfit', []);

            $previewConfig = ['color' => $avatarColor, 'animation' => $avatarAnimation, 'species' => $pet->species, 'outfit' => $outfit];
        @endphp

        <article class="pet-card">
            <div class="pet-card-top">
                <div class="pc3d-profile-wrap">
                    <div class="pc3d-profile" data-avatar="{{ json_encode($previewConfig) }}">
                        <div class="pc3d-fallback" aria-label="Pratinjau sederhana">
                            <svg viewBox="0 0 100 100" role="img" aria-label="Avatar hewan">
                                <path d="M25 43 L23 12 L45 30 M55 30 L77 12 L75 43" fill="{{ $avatarColor }}"/>
                                <ellipse cx="50" cy="71" rx="25" ry="22" fill="{{ $avatarColor }}"/>
                                <ellipse cx="50" cy="43" rx="32" ry="28" fill="{{ $avatarColor }}"/>
                                <circle cx="39" cy="42" r="3.5" fill="#263b32"/><circle cx="61" cy="42" r="3.5" fill="#263b32"/>
                                <ellipse cx="50" cy="55" rx="12" ry="8" fill="#fff4e8"/>
                            </svg>
                        </div>
                    </div>
                    <button class="button button-quiet button-small" type="button" data-avatar-open>Lihat avatar 3D</button>
                </div>

                <span class="pill pill-soft">{{ $pet->species }}</span>
            </div>

            <h2>{{ $pet->name }}</h2>

            <p>
                {{ $pet->breed ?: 'Ras belum diisi' }}
                @if ($pet->age_years !== null)
                    · {{ $pet->age_years }} tahun
                @endif
            </p>

            @if ($pet->notes)
                <p class="pet-notes">{{ $pet->notes }}</p>
            @endif

            <div class="pet-card-actions">
                <a
                    class="button button-quiet button-small"
                    href="{{ route('customer.pets.edit', $pet) }}"
                >
                    Ubah data
                </a>

                <form
                    method="post"
                    action="{{ route('customer.pets.destroy', $pet) }}"
                    onsubmit="return confirm('Hapus data hewan ini?')"
                >
                    @csrf
                    @method('DELETE')

                    <button class="button button-danger-quiet button-small" type="submit">
                        Hapus
                    </button>
                </form>
            </div>
        </article>
    @empty
        <div class="empty-card v10-empty">
            <x-v7-icon name="paw"/><h3>Belum ada profil hewan</h3>
            <p>Tambahkan data hewan agar bisa memesan layanan PawCare.</p>
            <a class="button" href="{{ route('customer.pets.create') }}">Tambah hewan</a>
        </div>
    @endforelse
</div>
<script type="module" src="/js/avatar/pet-avatar.js?v=1"></script>
@endsection