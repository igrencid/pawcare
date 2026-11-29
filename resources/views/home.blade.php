@extends('layouts.app')

@section('title', 'Pet care lebih tertata')

@section('content')
<section class="hero">
    <div class="hero-copy">
        <span class="eyebrow">PawCare · Smart Pet Care Management</span>
        <h1>Rawat dan titipkan hewan dengan lebih tenang.</h1>
        <p>
            Pesan pet hotel atau grooming, simpan profil hewan, pantau pembaruan
            selama penitipan, lalu lihat riwayat dan jadwal perawatan berikutnya.
        </p>

        <div class="hero-actions">
            <a class="button" href="{{ auth()->check()
                ? (auth()->user()->isAdmin() ? route('admin.dashboard') : route('customer.dashboard'))
                : route('register') }}">
                {{ auth()->check() ? 'Buka dashboard' : 'Mulai sekarang' }}
            </a>

            <a class="button button-quiet" href="{{ route('services.index') }}">
                Lihat layanan
            </a>
        </div>

        <div class="hero-note">
            <span class="dot"></span>
            Data dan jadwal tersimpan dalam satu akun.
        </div>
    </div>

    <div class="hero-art">
        <img
            class="hero-illustration"
            src="{{ asset('images/pawcare-reminders.svg') }}"
            alt="Ilustrasi pengingat perawatan hewan"
        >
    </div>
</section>

<section class="section">
    <div class="section-heading">
        <div>
            <span class="eyebrow">Satu platform</span>
            <h2>Semua hal penting tentang hewanmu</h2>
        </div>
        <p>PawCare menghubungkan kebutuhan pelanggan dengan pekerjaan harian pengelola.</p>
    </div>

    <div class="feature-grid">
        <article class="feature-card">
            <div class="feature-icon">⌂</div>
            <h3>Booking terpusat</h3>
            <p>Pilih layanan dan jadwal yang tersedia. Status booking bisa dipantau dari akunmu.</p>
        </article>

        <article class="feature-card">
            <div class="feature-icon">◉</div>
            <h3>Monitoring penitipan</h3>
            <p>Lihat pembaruan kondisi, aktivitas, waktu makan, dan foto dari petugas.</p>
        </article>

        <article class="feature-card">
            <div class="feature-icon">↻</div>
            <h3>Riwayat & pengingat</h3>
            <p>Riwayat grooming dan pengingat berikutnya tersimpan untuk setiap hewan.</p>
        </article>
    </div>
</section>

<section class="section service-preview">
    <div class="section-heading">
        <div>
            <span class="eyebrow">Layanan PawCare</span>
            <h2>Pilih perawatan yang dibutuhkan</h2>
        </div>

        <a class="text-link" href="{{ route('services.index') }}">Lihat semua layanan →</a>
    </div>

    <div class="service-grid">
        @forelse ($services->take(3) as $service)
            <article class="service-card">
                @if ($service->image_url)
                    <img
                        class="service-card-image"
                        src="{{ $service->image_url }}"
                        alt="{{ $service->name }}"
                        loading="lazy"
                    >
                @else
                    <div class="service-card-placeholder" aria-hidden="true">🐾</div>
                @endif

                <div class="service-card-body">
                    <span class="pill">{{ $service->type_label }}</span>
                    <h3>{{ $service->name }}</h3>
                    <p>
                        {{ $service->description ?: 'Informasi layanan dan tarif tersedia di halaman layanan.' }}
                    </p>

                    <div class="service-price">
                        Rp {{ number_format((float) $service->price, 0, ',', '.') }}
                        <small>{{ $service->unit_label }}</small>
                    </div>

                    <a
                        class="text-link"
                        href="{{ auth()->check() && ! auth()->user()->isAdmin()
                            ? route('customer.bookings.create', ['service' => $service->id])
                            : route('services.index') }}"
                    >
                        Pesan layanan →
                    </a>
                </div>
            </article>
        @empty
            <div class="empty-card">
                Katalog layanan sedang disiapkan oleh pengelola. Silakan cek kembali nanti.
            </div>
        @endforelse
    </div>
</section>

<section class="cta-panel">
    <div>
        <span class="eyebrow">Pelanggan baru?</span>
        <h2>Buat profil hewan sekali, gunakan saat booking berikutnya.</h2>
        <p>Catatan hewan dan riwayat layanan akan tersimpan di akunmu.</p>
    </div>

    <a class="button button-light" href="{{ auth()->check()
        ? route('customer.pets.index')
        : route('register') }}">
        {{ auth()->check() ? 'Kelola hewan' : 'Buat akun pelanggan' }}
    </a>
</section>

<style>
    .service-card {
        overflow: hidden;
        padding: 0;
    }

    .service-card-image,
    .service-card-placeholder {
        display: block;
        width: 100%;
        height: 210px;
        object-fit: cover;
    }

    .service-card-placeholder {
        display: grid;
        place-items: center;
        background: #eaf3ee;
        font-size: 54px;
    }

    .service-card-body {
        padding: 20px;
    }

    .service-card-body h3 {
        margin-top: 12px;
    }
</style>
@endsection