@php
    $facilityHours = config('booking.opening').'–'.config('booking.closing').' WIB';
    $facilities = [
        ['hotel', 'Pet Hotel', 'Penitipan menginap sesuai paket, jenis hewan dan jadwal.', 'Menginap', 'overnight'],
        ['daycare', 'Day Care', 'Penitipan harian, hewan tetap aktif bermain dan terpantau selama perawatan.', $facilityHours, 'day_care'],
        ['grooming', 'Grooming', 'Mandi dan perawatan hewan sesuai persyaratan paket dan jadwal.', $facilityHours, 'grooming'],
        ['monitoring', 'Pantau & Pengingat', 'Lihat makan, minum, aktivitas, dan pengingat perawatan berikutnya dari akunmu.', 'Akun · Email', null],
    ];
@endphp
<div class="v15-facility-grid">
    @foreach($facilities as [$art, $name, $description, $label, $type])
        <article class="v15-card v15-facility-card" data-facility="{{ $art }}">
            @include('partials.v15-art', ['art' => $art])
            <h3>{{ $name }}</h3>
            <p>{{ $description }}</p>
            @if($type)
                <a class="v15-chip" href="{{ route('services.index', ['type' => $type]) }}" aria-label="Lihat paket {{ $name }}">{{ $label }}</a>
            @else
                <span class="v15-chip">{{ $label }}</span>
            @endif
        </article>
    @endforeach
</div>
<div class="v15-feature-strip">
    <div><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 10h18m-13 5 3 3 5-5"/></svg><div><strong>Booking terpusat</strong><p>Pilih layanan dan jadwal, pantau status di satu akun.</p></div></div>
    <div><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12h5l3-7 4 14 3-7h5"/></svg><div><strong>Pembaruan kondisi</strong><p>Makan, minum, aktivitas, dan tindak lanjut petugas.</p></div></div>
    <div><svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l4 3"/></svg><div><strong>Riwayat &amp; pengingat</strong><p>Riwayat grooming per hewan, pengingat dihitung otomatis.</p></div></div>
</div>
<p class="v15-facility-note">Ilustrasi layanan, bukan foto fasilitas. Peringatan kondisi bukan diagnosis medis.</p>
