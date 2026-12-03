@extends('layouts.app')

@section('title', 'Daftar layanan')

@section('content')
<style>
    .service-catalog-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 22px;
    }

    .service-catalog-card {
        overflow: hidden;
        padding: 0;
        display: flex;
        flex-direction: column;
    }

    .service-catalog-image {
        display: block;
        width: 100%;
        height: 210px;
        object-fit: cover;
        background: #eaf3ee;
    }

    .service-catalog-body {
        display: flex;
        flex: 1;
        flex-direction: column;
        align-items: flex-start;
        padding: 20px;
    }

    .service-catalog-body h2 {
        margin: 12px 0 8px;
    }

    .service-catalog-description {
        flex: 1;
    }

    .service-catalog-price {
        margin: 12px 0 18px;
    }

    @media (max-width: 600px) {
        .service-catalog-image {
            height: 190px;
        }
    }
</style>

<div class="page-heading">
    <div>
        <span class="eyebrow">Katalog</span>
        <h1>Layanan PawCare</h1>
        <p>Bandingkan harga dan isi paket. Kamu bisa melihat layanan tanpa masuk; masuk atau daftar saat siap memesan.</p>
    </div>

    <a class="button button-quiet" href="{{ route('home') }}">
        Kembali ke beranda
    </a>
</div>

<nav class="hero-actions v10-category-tabs" aria-label="Kategori layanan"><a class="button button-quiet" href="{{ route('services.index') }}" @if(!request()->filled('type')) aria-current="page" @endif>Semua</a>@if(request('type')==='pet_hotel')<a class="button button-quiet" href="{{ route('services.index',['type'=>'pet_hotel']) }}" aria-current="page">Semua penitipan</a>@endif<a class="button button-quiet" href="{{ route('services.index',['type'=>'overnight']) }}" @if(request('type')==='overnight') aria-current="page" @endif>Pet Hotel (menginap)</a><a class="button button-quiet" href="{{ route('services.index',['type'=>'day_care']) }}" @if(request('type')==='day_care') aria-current="page" @endif>Day Care (tanpa menginap)</a><a class="button button-quiet" href="{{ route('services.index',['type'=>'grooming']) }}" @if(request('type')==='grooming') aria-current="page" @endif>Grooming</a></nav>
<div class="service-grid service-catalog-grid">
    @forelse ($services as $service)
        <article class="service-card service-catalog-card">
            <img
                class="service-catalog-image"
                src="{{ $service->image_url }}"
                alt="Ilustrasi {{ $service->name }}"
                loading="lazy"
            >

            <div class="service-catalog-body">
                <span class="pill">{{ $service->type_label }}</span>

                <h2>{{ $service->name }}</h2>
            @if(isset($ratings) && $ratings->has($service->id))<p class="v9-rating"><strong>{{ number_format($ratings[$service->id]->average,1,',','.') }} / 5</strong> · {{ $ratings[$service->id]->total }} ulasan terverifikasi berdasarkan booking selesai</p>@endif

                @if($service->allowed_species)<p>Untuk {{ $service->allowed_species }}</p>@endif

                <p class="service-catalog-description" style="white-space:pre-line">
                    {{ $service->description ?: 'Hubungi pengelola untuk informasi tambahan.' }}
                </p>

                @if($service->isDayCare())<p>Penitipan tanpa menginap, maksimal 10 jam pada jam operasional.</p>@elseif($service->type === 'grooming')<p>Estimasi {{ $service->duration_minutes ?: 60 }} menit per layanan. Jam tersedia dihitung berdasarkan durasi, jadwal dan jenis bulu.</p>@else<p>Check-in {{ config('booking.check_in_time') }} WIB · Check-out {{ config('booking.check_out_time') }} WIB</p>@endif
                <div class="service-price service-catalog-price">
                    Rp {{ number_format((float) $service->price, 0, ',', '.') }}
                    <small>{{ $service->unit_label }}</small>
                </div>

                @if (auth()->check() && ! auth()->user()->isAdmin())
                    <a
                        class="button button-small"
                        href="{{ route('customer.bookings.create', ['service' => $service->id]) }}"
                    >
                        Pilih layanan
                    </a>
                @elseif (! auth()->check())
                    <a class="button button-small" href="{{ route('customer.bookings.create',['service'=>$service->id]) }}">
                        Masuk untuk memesan →
                    </a>
                @endif
            </div>
        </article>
    @empty
        <div class="empty-card">
            Belum ada paket aktif dalam pilihan ini. <a href="{{ route('services.index') }}">Lihat semua layanan</a>.
        </div>
    @endforelse
</div>
@endsection