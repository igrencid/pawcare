<?php

namespace App\Http\Requests;

use App\Models\Booking;
use App\Models\Service;
use App\Models\ServiceSchedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLayananRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $service = $this->route('service');
        $jenis = $this->input('jenis');

        if ($service instanceof Service) {
            $used = Booking::withTrashed()->where('service_id', $service->id)->exists()
                || ServiceSchedule::where('service_id', $service->id)->exists();
            if ($used) $jenis = $service->type;
        }

        $tarif = $this->input('tarif');
        if (is_string($tarif) || is_int($tarif)) {
            $tarif = trim((string)$tarif);
            $tarif = preg_replace('/^Rp\s*/i', '', $tarif);
            // Whole rupiah: accept grouped IDR and the database's .00 decimal representation.
            if (preg_match('/^\d+(?:[.,]0{1,2})?$/D', $tarif)) {
                $tarif = preg_replace('/[.,]0{1,2}$/', '', $tarif);
            } elseif (preg_match('/^\d{1,3}(?:\.\d{3})+(?:,0{1,2})?$/D', $tarif)) {
                $tarif = str_replace('.', '', preg_replace('/,0{1,2}$/', '', $tarif));
            }
        }

        $this->merge([
            'jenis' => $jenis,
            'nama' => is_string($this->input('nama'))
                ? trim(preg_replace('/\s+/', ' ', $this->input('nama')))
                : $this->input('nama'),
            'tarif' => $tarif,
            'deskripsi' => is_string($this->input('deskripsi'))
                ? trim($this->input('deskripsi'))
                : $this->input('deskripsi'),
            'aktif' => $this->boolean('aktif'),
        ]);
    }

    public function authorize(): bool
    {
        return $this->user()?->can('manage-staff') ?? false;
    }

    public function rules(): array
    {
        $service = $this->route('service');
        $id = $service instanceof Service ? $service->id : null;
        $jenis = $this->input('jenis');

        $uniqueName = Rule::unique('services', 'name')->where('type', $jenis);
        if ($id) $uniqueName->ignore($id);

        $rules = [
            'benefits_present' => ['sometimes','in:1'],
            'facility_ids' => ['nullable','array','max:100'],
            'facility_ids.*' => ['integer','distinct','exists:facilities,id'],
            'facility_order' => ['nullable','array','max:1000'],
            'facility_order.*' => ['nullable','integer','min:0','max:9999'],
            'capabilities' => ['nullable','array','max:20'],
            'capabilities.*' => [Rule::in(array_keys(\App\Services\PackageBenefits::LABELS)),'distinct'],
            'service_mode' => ['nullable', Rule::in(['overnight','day_care','grooming'])],
            'jenis' => ['required', Rule::in(['pet_hotel', 'grooming'])],
            'nama' => ['required', 'string', 'min:3', 'max:100', $uniqueName],
            'tarif' => ['required', 'integer', 'min:1000', 'max:100000000'],

            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'aktif' => ['sometimes', 'boolean'],
            'allowed_cat_class' => ['nullable', Rule::in(['ras','nonras']), 'prohibited_if:allowed_species,Anjing,Lainnya'],
            'max_weight_kg' => ['nullable','numeric','decimal:0,2','between:0.1,200'],
            'allowed_species' => ['nullable', Rule::in(['Kucing','Anjing','Lainnya'])],
            'kapasitas' => $jenis === 'pet_hotel' ? ['required','integer','min:1','max:1000'] : ['nullable','integer','min:1','max:1000'],
            'gambar' => ['required', 'string', Rule::in(array_keys(Service::STATIC_IMAGES))],
        ];

        if ($jenis === 'grooming') {
            $rules['durasi'] = ['required', 'integer', 'min:15', 'max:480'];
            $rules['interval_pengingat'] = ['nullable', 'integer', 'min:1', 'max:365'];
        }

        return $rules;
    }

    public function payload(): array
    {
        $grooming = $this->input('jenis') === 'grooming';

        return [
            'name' => $this->input('nama'),
            'type' => $this->input('jenis'),
            'service_mode' => $grooming ? 'grooming' : ($this->input('service_mode') === 'day_care' ? 'day_care' : ($this->input('service_mode') === 'overnight' ? 'overnight' : ($this->route('service')?->service_mode === 'day_care' || preg_match('/daycare|day care|penitipan harian/i',$this->input('nama')) ? 'day_care' : 'overnight'))),
            'price' => (int) $this->input('tarif'),
            'capacity' => $grooming ? config('booking.groomers') : (int) $this->input('kapasitas'),
            'allowed_species' => $this->input('allowed_species') ?: null,
            'allowed_cat_class' => $this->input('allowed_cat_class') ?: null,
            'max_weight_kg' => $this->input('max_weight_kg') ?: null,
            'duration_minutes' => $grooming ? (int) $this->input('durasi') : null,
            'default_reminder_interval_days' => $grooming && $this->filled('interval_pengingat')
                ? (int) $this->input('interval_pengingat')
                : null,
            'description' => $this->input('deskripsi') ?: null,
            'is_active' => $this->boolean('aktif'),
            'image_path' => 'images/services/' . basename($this->input('gambar')),
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'integer' => ':attribute harus berupa angka bulat.',
            'in' => ':attribute tidak valid.',
            'unique' => 'Nama layanan sudah digunakan untuk jenis yang sama.',
            'nama.min' => 'Nama layanan minimal :min karakter.',
            'nama.max' => 'Nama layanan maksimal :max karakter.',
            'tarif.min' => 'Tarif minimal Rp1.000.',
            'tarif.max' => 'Tarif maksimal Rp100.000.000.',
            'kapasitas.min' => 'Kapasitas minimal 1.',
            'kapasitas.max' => 'Kapasitas melewati batas untuk jenis layanan ini.',
            'durasi.min' => 'Durasi minimal 15 menit.',
            'durasi.max' => 'Durasi maksimal 480 menit.',
            'interval_pengingat.min' => 'Interval pengingat minimal 1 hari.',
            'interval_pengingat.max' => 'Interval pengingat maksimal 365 hari.',
            'deskripsi.max' => 'Deskripsi maksimal :max karakter.',
            'gambar.required' => 'Pilih ilustrasi untuk layanan ini.',
            'gambar.in' => 'Ilustrasi layanan tidak valid.',
        ];
    }

    public function attributes(): array
    {
        return [
            'jenis' => 'Jenis layanan',
            'nama' => 'Nama layanan',
            'tarif' => 'Tarif',
            'kapasitas' => 'Kapasitas',
            'durasi' => 'Durasi grooming',
            'interval_pengingat' => 'Interval pengingat',
            'deskripsi' => 'Deskripsi',
            'gambar' => 'Animasi layanan',
        ];
    }
}
