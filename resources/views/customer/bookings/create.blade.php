@extends('layouts.app')

@section('title', 'Buat booking')

@section('content')
<div class="page-heading">
    <div>
        <span class="eyebrow">Reservasi</span>
        <h1>Buat booking</h1>
        <p>Pilih hewan, layanan, jadwal, dan metode pembayaran.</p>
    </div>
</div>

@if($pets->isEmpty())
    <div class="empty-card">
        <h2>Tambahkan data hewan dulu</h2>
        <p>Profil hewan dibutuhkan untuk menyimpan booking.</p>
        <a class="button" href="{{ route('customer.pets.create') }}">Tambah hewan</a>
    </div>
@elseif($services->isEmpty())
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
                    @foreach($pets as $pet)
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
                    @foreach($services as $service)
                        <option
                            value="{{ $service->id }}"
                            data-type="{{ $service->type }}"
                            data-price="{{ $service->price }}"
                            data-capacity="{{ $service->capacity }}"
                            @selected(old('service_id', $selectedService) == $service->id)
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
                            @foreach($schedules as $schedule)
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

            <fieldset class="form-section span-2" style="border:0;padding:0">
                <legend><h3>Metode pembayaran</h3></legend>

                <div style="display:grid;gap:12px">
                    <label style="display:flex;align-items:center;gap:10px">
                        <input
                            type="radio"
                            name="payment_method"
                            value="ewallet"
                            @checked(old('payment_method', 'ewallet') === 'ewallet')
                            required
                        >
                        <span>E-wallet</span>
                    </label>

                    <label style="display:flex;align-items:center;gap:10px">
                        <input
                            type="radio"
                            name="payment_method"
                            value="qris"
                            @checked(old('payment_method') === 'qris')
                        >
                        <span>QRIS</span>
                    </label>

                    <label style="display:flex;align-items:center;gap:10px">
                        <input
                            type="radio"
                            name="payment_method"
                            value="bank_transfer"
                            @checked(old('payment_method') === 'bank_transfer')
                        >
                        <span>Transfer bank / Virtual Account</span>
                    </label>

                    <label style="display:flex;align-items:center;gap:10px">
                        <input
                            type="radio"
                            name="payment_method"
                            value="pay_at_store"
                            @checked(old('payment_method') === 'pay_at_store')
                        >
                        <span>Bayar langsung di toko</span>
                    </label>
                </div>

                @error('payment_method')
                    <small role="alert">{{ $message }}</small>
                @enderror

                <p class="muted" style="margin-top:12px">
                    Pembayaran online dibuka melalui Midtrans Sandbox.
                    Booking online dikonfirmasi setelah pembayaran berhasil.
                </p>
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
        const selectedServiceId = option?.value || '';

        inWrap.hidden = outWrap.hidden = type !== 'pet_hotel';
        slotWrap.hidden = type !== 'grooming';

        checkIn.required = checkOut.required = type === 'pet_hotel';
        slots.required = type === 'grooming';

        if (type === 'pet_hotel') {
            hint.textContent =
                'Pilih tanggal masuk dan keluar. Booking online dikonfirmasi setelah pembayaran berhasil.';
        } else if (type === 'grooming') {
            hint.textContent =
                'Pilih slot grooming yang masih tersedia. Booking online dikonfirmasi setelah pembayaran berhasil.';
        } else {
            hint.textContent = 'Pilih layanan untuk melihat jadwal yang tersedia.';
        }

        let selectedSlotValid = false;

        for (const slot of slots.options) {
            if (!slot.value) continue;

            const remaining = Number(slot.dataset.capacity) - Number(slot.dataset.used);
            slot.hidden = slot.dataset.service !== selectedServiceId || remaining <= 0;
            slot.disabled = slot.hidden;

            if (slot.selected && !slot.hidden) {
                selectedSlotValid = true;
            }
        }

        if (!selectedSlotValid) {
            slots.value = '';
        }

        if (selectedServiceId) {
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
