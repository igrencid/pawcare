@extends('layouts.app')

@section('title', 'Daftar layanan')

@section('content')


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
        <article class="service-card service-catalog-card v15-card">
            @php
                $art = ['hotel-standard.svg'=>'hotel', 'daycare.svg'=>'daycare', 'grooming-bath.svg'=>'grooming'][basename($service->image_url)] ?? null;
            @endphp
            @if($art)
                @include('partials.v15-art', ['art' => $art])
            @else
                <img class="service-catalog-image" src="{{ $service->image_url }}" alt="" loading="lazy">
            @endif

            <div class="service-catalog-body">
                <span class="pill">{{ $service->type_label }}</span>

                <h2>{{ $service->name }}</h2>
            @if(isset($ratings) && $ratings->has($service->id))<p class="v9-rating"><strong>{{ number_format($ratings[$service->id]->average,1,',','.') }} / 5</strong> · {{ $ratings[$service->id]->total }} ulasan terverifikasi berdasarkan booking selesai</p>@endif

                @if($service->allowed_species)<p>Untuk {{ $service->allowed_species }}</p>@endif

                <p class="service-catalog-description" style="white-space:pre-line">
                    {{ $service->description ?: 'Hubungi pengelola untuk informasi tambahan.' }}
                </p>

                @include('partials.v17-benefits',['facilities'=>$service->facilities,'capabilities'=>\App\Services\PackageBenefits::capabilities($service)])
                @if($service->isDayCare())<p>Penitipan tanpa menginap, maksimal 10 jam pada jam operasional.</p>@elseif($service->type === 'grooming')<p>@if(\App\Services\PackageBenefits::capabilities($service)['grooming_estimate'])Estimasi {{ $service->duration_minutes ?: 60 }} menit. @endif Pilih waktu yang tersedia saat memesan.</p>@else<p>Masuk {{ config('booking.check_in_time') }} WIB · Jemput {{ config('booking.check_out_time') }} WIB</p>@endif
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