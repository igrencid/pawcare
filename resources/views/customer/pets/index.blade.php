@extends('layouts.app')

@section('title', 'Data hewan')

@section('content')
<style>
    .pet-avatar-custom {
        --fur-color: #f4a259;
        position: relative;
        width: 112px;
        height: 112px;
        overflow: hidden;
        flex: 0 0 112px;
        border-radius: 1rem;
        background: #f1f8f3;
    }

    .pet-avatar-custom[data-animation="happy"] {
        animation: pet-avatar-bounce .7s ease-in-out infinite alternate;
    }

    .pet-avatar-custom[data-animation="sleep"] {
        animation: pet-avatar-float 2s ease-in-out infinite;
    }

    .pet-avatar-custom[data-animation="dance"] {
        animation: pet-avatar-dance .55s ease-in-out infinite alternate;
    }

    .pet-avatar-custom[data-animation="eat"] {
        animation: pet-avatar-eat .35s ease-in-out infinite alternate;
    }

    .pet-avatar-body {
        position: absolute;
        z-index: 1;
        bottom: -7px;
        left: 25px;
        width: 62px;
        height: 48px;
        border-radius: 45% 45% 20% 20%;
        background: var(--fur-color);
    }

    .pet-avatar-ear {
        position: absolute;
        z-index: 1;
        top: 15px;
        width: 32px;
        height: 42px;
        background: var(--fur-color);
    }

    .pet-avatar-ear--left {
        left: 22px;
        border-radius: 70% 20% 20% 20%;
        transform: rotate(-18deg);
    }

    .pet-avatar-ear--right {
        right: 22px;
        border-radius: 20% 70% 20% 20%;
        transform: rotate(18deg);
    }

    .pet-avatar-custom.is-dog .pet-avatar-ear {
        top: 23px;
        width: 27px;
        height: 46px;
        border-radius: 45% 45% 55% 55%;
    }

    .pet-avatar-custom.is-dog .pet-avatar-ear--left {
        left: 12px;
        transform: rotate(-28deg);
    }

    .pet-avatar-custom.is-dog .pet-avatar-ear--right {
        right: 12px;
        transform: rotate(28deg);
    }

    .pet-avatar-head {
        position: absolute;
        z-index: 2;
        top: 21px;
        left: 20px;
        width: 72px;
        height: 66px;
        border-radius: 48% 48% 46% 46%;
        background: var(--fur-color);
    }

    .pet-avatar-eye {
        position: absolute;
        top: 28px;
        width: 6px;
        height: 8px;
        border-radius: 50%;
        background: #263b32;
    }

    .pet-avatar-eye--left {
        left: 20px;
    }

    .pet-avatar-eye--right {
        right: 20px;
    }

    .pet-avatar-muzzle {
        position: absolute;
        top: 42px;
        left: 22px;
        width: 28px;
        height: 18px;
        border-radius: 50%;
        background: #fff4e8;
    }

    .pet-avatar-nose {
        position: absolute;
        z-index: 1;
        top: 46px;
        left: 33px;
        width: 7px;
        height: 6px;
        border-radius: 50% 50% 60% 60%;
        background: #634b48;
    }

    .pet-avatar-layer {
        position: absolute;
        z-index: 4;
        line-height: 1;
        pointer-events: none;
    }

    .pet-avatar-layer--head {
        top: 1px;
        left: 39px;
        font-size: 1.6rem;
    }

    .pet-avatar-layer--eyes {
        top: 43px;
        left: 36px;
        font-size: 1.3rem;
    }

    .pet-avatar-layer--neck {
        top: 72px;
        left: 39px;
        font-size: 1.25rem;
    }

    .pet-avatar-layer--body {
        right: 0;
        bottom: 3px;
        left: 0;
        text-align: center;
        font-size: 1.3rem;
    }

    @keyframes pet-avatar-bounce {
        from { transform: translateY(0); }
        to { transform: translateY(-5px); }
    }

    @keyframes pet-avatar-float {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(4px); }
    }

    @keyframes pet-avatar-dance {
        from { transform: rotate(-4deg); }
        to { transform: rotate(4deg); }
    }

    @keyframes pet-avatar-eat {
        from { transform: scale(1); }
        to { transform: scale(1.04); }
    }
</style>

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

            $headItems = [
                'party_hat' => '🎉',
                'crown' => '👑',
                'santa' => '🎅',
                'bow' => '🎀',
            ];

            $eyeItems = [
                'sunglasses' => '😎',
                'round_glasses' => '🤓',
            ];

            $neckItems = [
                'scarf' => '🧣',
                'bowtie' => '🎀',
            ];

            $bodyItems = [
                'shirt' => '👕',
                'cape' => '🦸',
            ];

            $headItem = $headItems[data_get($outfit, 'head')] ?? '';
            $eyeItem = $eyeItems[data_get($outfit, 'eyes')] ?? '';
            $neckItem = $neckItems[data_get($outfit, 'neck')] ?? '';
            $bodyItem = $bodyItems[data_get($outfit, 'body')] ?? '';
        @endphp

        <article class="pet-card">
            <div class="pet-card-top">
                <div
                    class="pet-avatar-custom {{ $pet->species === 'Anjing' ? 'is-dog' : '' }}"
                    style="--fur-color: {{ $avatarColor }}"
                    data-animation="{{ $avatarAnimation }}"
                    role="img"
                    aria-label="Avatar {{ $pet->name }}"
                >
                    <span class="pet-avatar-ear pet-avatar-ear--left"></span>
                    <span class="pet-avatar-ear pet-avatar-ear--right"></span>
                    <span class="pet-avatar-body"></span>

                    <span class="pet-avatar-head">
                        <span class="pet-avatar-eye pet-avatar-eye--left"></span>
                        <span class="pet-avatar-eye pet-avatar-eye--right"></span>
                        <span class="pet-avatar-muzzle"></span>
                        <span class="pet-avatar-nose"></span>
                    </span>

                    <span class="pet-avatar-layer pet-avatar-layer--head">{{ $headItem }}</span>
                    <span class="pet-avatar-layer pet-avatar-layer--eyes">{{ $eyeItem }}</span>
                    <span class="pet-avatar-layer pet-avatar-layer--neck">{{ $neckItem }}</span>
                    <span class="pet-avatar-layer pet-avatar-layer--body">{{ $bodyItem }}</span>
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
        <div class="empty-card">
            <h3>Belum ada profil hewan</h3>
            <p>Tambahkan data hewan agar bisa memesan layanan PawCare.</p>
        </div>
    @endforelse
</div>
@endsection