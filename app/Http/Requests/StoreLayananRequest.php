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

        // Kunci jenis layanan jika sudah dipakai booking atau jadwal.
        if ($service instanceof Service) {
            $used = Booking::where('service_id', $service->id)->exists()
                || ServiceSchedule::where('service_id', $service->id)->exists();

            if ($used) {
                $jenis = $service->type;
            }
        }

        $tarif = trim((string) $this->input('tarif', ''));
        $tarif = preg_replace('/[.,]\d{1,2}$/', '', $tarif);
        $tarif = preg_replace('/\D/', '', $tarif);

        $nama = $this->input('nama');

        $this->merge([
            'jenis' => $jenis,
            'nama' => is_string($nama)
                ? trim(preg_replace('/\s+/', ' ', $nama))
                : $nama,
            'tarif' => $tarif,
            'deskripsi' => is_string($this->input('deskripsi'))
                ? trim($this->input('deskripsi'))
                : $this->input('deskripsi'),
            'aktif' => $this->boolean('aktif'),
        ]);
    }

    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        $service = $this->route('service');
        $id = $service instanceof Service ? $service->id : null;
        $jenis = $this->input('jenis');

        $uniqueName = Rule::unique('services', 'name')
            ->where('type', $jenis);

        if ($id) {
            $uniqueName->ignore($id);
        }

        $rules = [
            'jenis' => ['required', Rule::in(['pet_hotel', 'grooming'])],
            'nama' => [
                'required',
                'string',
                'min:3',
                'max:100',
                $uniqueName,
            ],
            'tarif' => [
                'required',
                'integer',
                'min:1000',
                'max:100000000',
            ],
            'kapasitas' => [
                'required',
                'integer',
                'min:1',
                'max:' . ($jenis === 'pet_hotel' ? 200 : 20),
            ],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'aktif' => ['sometimes', 'boolean'],
            'gambar' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ];

        if ($jenis === 'grooming') {
            $rules['durasi'] = [
                'required',
                'integer',
                'min:15',
                'max:480',
            ];

            $rules['interval_pengingat'] = [
                'nullable',
                'integer',
                'min:1',
                'max:365',
            ];
        }

        return $rules;
    }

    /**
     * Data layanan yang siap disimpan ke tabel services.
     * File gambar diproses di ServiceController.
     */
    public function payload(): array
    {
        $grooming = $this->input('jenis') === 'grooming';

        return [
            'name' => $this->input('nama'),
            'type' => $this->input('jenis'),
            'price' => (int) $this->input('tarif'),
            'capacity' => (int) $this->input('kapasitas'),
            'duration_minutes' => $grooming
                ? (int) $this->input('durasi')
                : null,
            'default_reminder_interval_days' => $grooming
                && $this->filled('interval_pengingat')
                    ? (int) $this->input('interval_pengingat')
                    : null,
            'description' => $this->input('deskripsi') ?: null,
            'is_active' => $this->boolean('aktif'),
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
            'durasi.min' => 'Durasi grooming minimal 15 menit.',
            'durasi.max' => 'Durasi grooming maksimal 480 menit.',
            'interval_pengingat.min' => 'Interval pengingat minimal 1 hari.',
            'interval_pengingat.max' => 'Interval pengingat maksimal 365 hari.',
            'deskripsi.max' => 'Deskripsi maksimal :max karakter.',
            'gambar.image' => 'File gambar harus berupa gambar.',
            'gambar.mimes' => 'Gambar harus berformat JPG, JPEG, PNG, atau WEBP.',
            'gambar.max' => 'Ukuran gambar maksimal 5 MB.',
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
            'gambar' => 'Gambar layanan',
        ];
    }
}