<?php

namespace App\Http\Requests;

use App\Models\Booking;
use App\Models\Service;
use App\Models\ServiceSchedule;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreJadwalRequest extends FormRequest
{
    private ?Service $service = null;

    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    protected function prepareForValidation(): void
    {
        $serviceId = $this->input('service_id');

        $this->service = is_numeric($serviceId)
            ? Service::find((int) $serviceId)
            : null;
    }

    public function rules(): array
    {
        $capacityMax = 10000;

        if ($this->service?->type === 'grooming') {
            $capacityMax = max((int) $this->service->capacity, 1);
        }

        return [
            'service_id' => ['required', 'integer', 'exists:services,id'],
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'capacity' => ['required', 'integer', 'min:1', 'max:' . $capacityMax],
            'is_available' => ['required', 'boolean'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            if (! $this->service) {
                return;
            }

            if (! $this->service->is_active) {
                $validator->errors()->add(
                    'service_id',
                    'Layanan ini sedang tidak aktif.'
                );

                return;
            }

            if (! in_array($this->service->type, ['grooming', 'pet_hotel'], true)) {
                $validator->errors()->add(
                    'service_id',
                    'Jenis layanan ini belum mendukung pengaturan jadwal.'
                );

                return;
            }

            $timezone = config('app.timezone', 'Asia/Jakarta');
            $start = Carbon::parse($this->input('starts_at'), $timezone);
            $end = Carbon::parse($this->input('ends_at'), $timezone);

            if ($this->service->type === 'grooming') {
                $duration = $start->diffInMinutes($end);

                if ($duration < 15 || $duration > 480) {
                    $validator->errors()->add(
                        'ends_at',
                        'Durasi slot grooming minimal 15 menit dan maksimal 8 jam.'
                    );

                    return;
                }

                if ($this->boolean('is_available')) {
                    $overlap = ServiceSchedule::where('service_id', $this->service->id)
                        ->where('is_available', true)
                        ->where('starts_at', '<', $end)
                        ->where('ends_at', '>', $start)
                        ->exists();

                    if ($overlap) {
                        $validator->errors()->add(
                            'starts_at',
                            'Jadwal grooming bertabrakan dengan slot tersedia lainnya.'
                        );
                    }
                }
            }

            if (
                $this->service->type === 'pet_hotel'
                && ! $this->boolean('is_available')
            ) {
                $startDate = $start->toDateString();
                $endDate = $end->toDateString();

                $activeBookings = Booking::where('service_id', $this->service->id)
                    ->whereNotIn('status', ['cancelled', 'rejected'])
                    ->whereDate('check_in', '<=', $endDate)
                    ->whereDate('check_out', '>', $startDate)
                    ->count();

                if ($activeBookings > 0) {
                    $validator->errors()->add(
                        'starts_at',
                        "Ada {$activeBookings} booking aktif pada periode tersebut. Selesaikan atau batalkan booking dulu."
                    );
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'integer' => ':attribute harus berupa angka.',
            'exists' => ':attribute tidak ditemukan.',
            'date' => 'Format :attribute tidak valid.',
            'after' => ':attribute harus setelah waktu mulai.',
            'boolean' => 'Pilihan :attribute tidak valid.',
            'min' => ':attribute minimal :min.',
            'max' => ':attribute maksimal :max.',
        ];
    }

    public function attributes(): array
    {
        return [
            'service_id' => 'Layanan',
            'starts_at' => 'Waktu mulai',
            'ends_at' => 'Waktu selesai',
            'capacity' => 'Kapasitas',
            'is_available' => 'Status ketersediaan',
            'notes' => 'Catatan',
        ];
    }
}
