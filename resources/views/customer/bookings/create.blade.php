@extends('layouts.app')

@section('title', 'Buat booking')

@section('content')
<style>
    .payment-methods {
        grid-column: 1 / -1;
        border: 0;
        padding: 0;
        margin: 0;
        min-width: 0;
    }

    .payment-methods legend {
        padding: 0;
        margin-bottom: 12px;
        font-size: 20px;
        font-weight: 700;
        color: #1f3a30;
    }

    .payment-options {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .payment-option {
        display: flex !important;
        align-items: flex-start;
        gap: 12px;
        padding: 16px;
        border: 1px solid #dce4df;
        border-radius: 14px;
        background: #fff;
        cursor: pointer;
    }

    .payment-option:has(input:checked) {
        border-color: #2b7355;
        background: #f1f8f4;
        box-shadow: 0 0 0 2px rgba(43, 115, 85, .12);
    }

    .payment-option input[type="radio"] {
        flex: 0 0 18px;
        width: 18px !important;
        height: 18px !important;
        margin: 3px 0 0 !important;
        padding: 0 !important;
    }

    .payment-option-copy {
        display: grid;
        gap: 5px;
    }

    .payment-option-copy strong {
        color: #1f3a30;
    }

    .payment-option-copy small {
        color: #6b7a72;
        line-height: 1.45;
    }

    .payment-error {
        display: block;
        margin-top: 8px;
        color: #a3423a;
    }

    @media (max-width: 650px) {
        .payment-options {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="page-heading">
    <div>
        <span class="eyebrow">Reservasi</span>
        <h1>Buat booking</h1>
        <p>Pilih hewan, layanan, jadwal, dan cara pembayaran.</p>
    </div>
</div>

@if ($pets->isEmpty())
    <div class="empty-card">
        <h2>Tambahkan data hewan dulu</h2>
        <p>Profil hewan dibutuhkan untuk menyimpan booking.</p>
        <a class="button" href="{{ route('customer.pets.create') }}">Tambah hewan</a>
    </div>
@elseif ($services->isEmpty())
    <div class="empty-card">
        <h2>Belum ada layanan aktif</h2>
        <p>Pengelola belum menambahkan katalog layanan.</p>
    </div>
@else
    <form
        class="form-card form-wide"
        method="POST"
        action="{{ route('customer.bookings.store') }}"
        id="booking-form"
    >
        @csrf

        <div class="form-grid">
            <label>
                Hewan
                <select name="pet_id" required>
                    <option value="">Pilih hewan</option>
                    @foreach ($pets as $pet)
                        <option value="{{ $pet->id }}" @selected(old('pet_id') == $pet->id)>
                            {{ $pet->name }} — {{ $pet->species }}
                        </option>
                    @endforeach
                </select>

                <small>
                    Belum ada hewan lain?
                    <a href="{{ route('customer.pets.create') }}">Tambah data hewan</a>
                </small>

                @error('pet_id')
                    <small role="alert">{{ $message }}</small>
                @enderror
            </label>

            <label>
                Layanan
                <select name="service_id" id="service-select" required>
                    <option value="">Pilih layanan</option>
                    @foreach ($services as $service)
                        <option
                            value="{{ $service->id }}"
                            data-type="{{ $service->type }}"
                            data-price="{{ $service->price }}"
                            data-capacity="{{ $service->capacity }}"
                            @selected(old('service_id', $selectedService ?? '') == $service->id)
                        >
                            {{ $service->name }} — {{ $service->type_label }}
                            (Rp {{ number_format((float) $service->price, 0, ',', '.') }}
                            {{ $service->unit_label }})
                        </option>
                    @endforeach
                </select>

                @error('service_id')
                    <small role="alert">{{ $message }}</small>
                @enderror
            </label>

            <div class="form-section span-2">
                <h3>Jadwal layanan</h3>
                <p id="service-hint" class="muted">
                    Pilih layanan untuk melihat jadwal yang tersedia.
                </p>

                <div class="form-grid">
                    <label id="check-in-wrap">
                        Tanggal masuk
                        <input
                            type="date"
                            name="check_in"
                            id="check-in"
                            min="{{ now()->toDateString() }}"
                            value="{{ old('check_in') }}"
                        >
                        @error('check_in')
                            <small role="alert">{{ $message }}</small>
                        @enderror
                    </label>

                    <label id="check-out-wrap">
                        Tanggal keluar
                        <input
                            type="date"
                            name="check_out"
                            id="check-out"
                            min="{{ now()->addDay()->toDateString() }}"
                            value="{{ old('check_out') }}"
                        >
                        @error('check_out')
                            <small role="alert">{{ $message }}</small>
                        @enderror
                    </label>

                    <label id="schedule-wrap" class="span-2">
                        Pilih slot grooming
                        <select name="schedule_id" id="schedule-select">
                            <option value="">Pilih jadwal tersedia</option>
                            @foreach ($schedules as $schedule)
                                <option
                                    value="{{ $schedule->id }}"
                                    data-service="{{ $schedule->service_id }}"
                                    data-capacity="{{ $schedule->capacity }}"
                                    data-used="{{ $schedule->active_bookings_count }}"
                                    @selected(old('schedule_id') == $schedule->id)
                                >
                                    {{ $schedule->starts_at->format('d M Y, H:i') }}–{{ $schedule->ends_at->format('H:i') }}
                                    · sisa {{ max(0, $schedule->capacity - $schedule->active_bookings_count) }} slot
                                </option>
                            @endforeach
                        </select>

                        @error('schedule_id')
                            <small role="alert">{{ $message }}</small>
                        @enderror
                    </label>
                </div>
            </div>

            <label class="span-2">
                Catatan untuk pengelola
                <span class="muted">(opsional)</span>
                <textarea
                    name="customer_note"
                    rows="4"
                    maxlength="1500"
                    placeholder="Informasi yang perlu diketahui pengelola"
                >{{ old('customer_note') }}</textarea>

                @error('customer_note')
                    <small role="alert">{{ $message }}</small>
                @enderror
            </label>

            <div class="booking-summary span-2">
                <span>Perkiraan tarif</span>
                <strong id="price-summary">Pilih layanan</strong>
                <small id="price-detail">
                    Total pet hotel dihitung dari jumlah malam.
                </small>
            </div>

            <fieldset class="payment-methods">
                <legend>Metode pembayaran</legend>

                <div class="payment-options">
                    <label class="payment-option">
                        <input
                            type="radio"
                            name="payment_method"
                            value="midtrans"
                            @checked(old('payment_method', 'midtrans') === 'midtrans')
                            required
                        >
                        <span class="payment-option-copy">
                            <strong>Bayar online via Midtrans</strong>
                            <small>
                                Pilih e-wallet, QRIS, atau transfer bank di halaman pembayaran Midtrans.
                            </small>
                        </span>
                    </label>

                    <label class="payment-option">
                        <input
                            type="radio"
                            name="payment_method"
                            value="pay_at_store"
                            @checked(old('payment_method') === 'pay_at_store')
                            required
                        >
                        <span class="payment-option-copy">
                            <strong>Bayar langsung di toko</strong>
                            <small>Bayar kepada petugas PawCare saat datang.</small>
                        </span>
                    </label>
                </div>

                @error('payment_method')
                    <small class="payment-error" role="alert">{{ $message }}</small>
                @enderror
            </fieldset>
        </div>

        <div class="form-actions">
            <button class="button" type="submit">Lanjutkan booking</button>
            <a class="button button-quiet" href="{{ route('customer.dashboard') }}">Batal</a>
        </div>
    </form>
@endif

@push('scripts')
<script>
(() => {
    const service = document.getElementById('service-select');
    if (!service) return;

    const inWrap = document.getElementById('check-in-wrap');
    const outWrap = document.getElementById('check-out-wrap');
    const slotWrap = document.getElementById('schedule-wrap');
    const checkIn = document.getElementById('check-in');
    const checkOut = document.getElementById('check-out');
    const slots = document.getElementById('schedule-select');
    const hint = document.getElementById('service-hint');
    const summary = document.getElementById('price-summary');
    const detail = document.getElementById('price-detail');

    function updateForm() {
        const option = service.selectedOptions[0];
        const type = option?.dataset.type || '';
        const serviceId = option?.value || '';

        inWrap.hidden = outWrap.hidden = type !== 'pet_hotel';
        slotWrap.hidden = type !== 'grooming';

        checkIn.required = checkOut.required = type === 'pet_hotel';
        slots.required = type === 'grooming';

        if (type === 'pet_hotel') {
            hint.textContent = 'Pilih tanggal masuk dan keluar.';
        } else if (type === 'grooming') {
            hint.textContent = 'Pilih slot grooming yang masih tersedia.';
        } else {
            hint.textContent = 'Pilih layanan untuk melihat jadwal yang tersedia.';
        }

        let selectedSlotValid = false;

        for (const slot of slots.options) {
            if (!slot.value) continue;

            const remaining = Number(slot.dataset.capacity) - Number(slot.dataset.used);
            slot.hidden = slot.dataset.service !== serviceId || remaining <= 0;
            slot.disabled = slot.hidden;

            if (slot.selected && !slot.hidden) {
                selectedSlotValid = true;
            }
        }

        if (!selectedSlotValid) {
            slots.value = '';
        }

        if (serviceId) {
            const price = Number(option.dataset.price).toLocaleString('id-ID');
            summary.textContent = 'Rp ' + price
                + (type === 'pet_hotel' ? ' / malam' : ' / layanan');
        } else {
            summary.textContent = 'Pilih layanan';
        }

        detail.textContent = type === 'pet_hotel'
            ? 'Total dihitung dari tarif per malam × jumlah malam.'
            : 'Slot grooming menampilkan kapasitas yang masih tersedia.';
    }

    service.addEventListener('change', updateForm);

    checkIn.addEventListener('change', () => {
        if (!checkIn.value) return;

        const date = new Date(checkIn.value + 'T00:00:00');
        date.setDate(date.getDate() + 1);
        checkOut.min = date.toISOString().slice(0, 10);

        if (checkOut.value && checkOut.value <= checkIn.value) {
            checkOut.value = '';
        }
    });

    updateForm();
})();
</script>
@endpush
@endsection