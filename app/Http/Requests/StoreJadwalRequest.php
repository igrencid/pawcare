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
        $this->service = Service::find($this->input('service_id'));
    }

    public function rules(): array
    {
        $capacityRules = ['required', 'integer', 'min:1', 'max:10000'];

        if ($this->service?->type === 'grooming') {
            $capacityRules = [
                'required',
                'integer',
                'min:1',
                'max:' . max((int) $this->service->capacity, 1),
            ];
        }

        return [
            'service_id' => ['required', 'exists:services,id'],
            'starts_at' => ['required', 'date', 'after:now'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'capacity' => $capacityRules,
            'is_available' => ['required', 'boolean'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty() || ! $this->service) {
                return;
            }

            if (! $this->service->is_active) {
                $validator->errors()->add(
                    'service_id',
                    'Layanan ini sudah tidak aktif.'
                );
                return;
            }

            if (! in_array($this->service->type, ['grooming', 'pet_hotel'], true)) {
                $validator->errors()->add(
                    'service_id',
                    'Jenis layanan ini tidak mendukung jadwal.'
                );
                return;
            }

            $timezone = config('app.timezone', 'Asia/Jakarta');
            $now = now($timezone);
            $start = Carbon::parse($this->input('starts_at'), $timezone);
            $end = Carbon::parse($this->input('ends_at'), $timezone);
            $isAvailable = $this->boolean('is_available');

            if ($start->greaterThan($now->copy()->addYear())
                || $end->greaterThan($now->copy()->addYear())) {
                $validator->errors()->add(
                    'starts_at',
                    'Jadwal maksimal satu tahun ke depan.'
                );
                return;
            }

            if ($this->service->type === 'grooming') {
                $duration = $start->diffInMinutes($end);

                if ($duration < 15 || $duration > 480) {
                    $validator->errors()->add(
                        'ends_at',
                        'Durasi slot grooming minimal 15 menit dan maksimal 8 jam.'
                    );
                    return;
                }

                if ($isAvailable) {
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

                return;
            }

            if ($this->service->type === 'pet_hotel' && ! $isAvailable) {
                $overlap = ServiceSchedule::where('service_id', $this->service->id)
                    ->where('is_available', false)
                    ->where('starts_at', '<', $end)
                    ->where('ends_at', '>', $start)
                    ->exists();

                if ($overlap) {
                    $validator->errors()->add(
                        'starts_at',
                        'Periode penutupan bertabrakan dengan jadwal tutup yang sudah ada.'
                    );
                    return;
                }

                $activeBookings = Booking::where('service_id', $this->service->id)
                    ->whereNotIn('status', ['cancelled', 'rejected'])
                    ->whereDate('check_in', '<=', $end->toDateString())
                    ->whereDate('check_out', '>', $start->toDateString())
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
            'exists' => ':attribute tidak valid.',
            'date' => 'Format :attribute tidak valid.',
            'after' => ':attribute harus berada setelah waktu mulai.',
            'integer' => ':attribute harus berupa angka bulat.',
            'boolean' => 'Pilihan :attribute tidak valid.',
            'min' => ':attribute minimal :min.',
            'max' => ':attribute melebihi batas :max.',
        ];
    }

    public function attributes(): array
    {
        return [
            'service_id' => 'Layanan',
            'starts_at' => 'Waktu mulai',
            'ends_at' => 'Waktu selesai',
            'capacity' => 'Kapasitas',
            'is_available' => 'Ketersediaan',
            'notes' => 'Catatan',
        ];
    }
}
