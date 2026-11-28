<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Service;
use App\Models\ServiceSchedule;
use Illuminate\Validation\ValidationException;

class BookingAvailability
{
    public function assertAvailable(Service $service, array $data): ?ServiceSchedule
    {
        if (! $service->is_active) throw ValidationException::withMessages(['service_id' => 'Layanan sudah tidak tersedia.']);
        if ($service->type === 'grooming') {
            $slot = ServiceSchedule::where('service_id', $service->id)->whereKey($data['schedule_id'] ?? 0)->lockForUpdate()->first();
            if (! $slot || ! $slot->is_available || $slot->starts_at->isPast()) throw ValidationException::withMessages(['schedule_id' => 'Jadwal grooming tidak tersedia. Pilih jadwal lain.']);
            $used = Booking::where('schedule_id', $slot->id)->whereNotIn('status', ['cancelled', 'rejected'])->count();
            if ($used >= $slot->capacity) throw ValidationException::withMessages(['schedule_id' => 'Kapasitas jadwal tersebut sudah penuh.']);
            return $slot;
        }
        $checkIn = $data['check_in']; $checkOut = $data['check_out'];
        $blocked = ServiceSchedule::where('service_id', $service->id)->where('is_available', false)->where('starts_at', '<', $checkOut)->where('ends_at', '>', $checkIn)->exists();
        if ($blocked) throw ValidationException::withMessages(['check_in' => 'Tanggal tersebut ditutup oleh pengelola. Silakan pilih tanggal lain.']);
        $busy = Booking::where('service_id', $service->id)->whereNotIn('status', ['cancelled', 'rejected'])->where('check_in', '<', $checkOut)->where('check_out', '>', $checkIn)->count();
        if ($busy >= $service->capacity) throw ValidationException::withMessages(['check_in' => 'Kapasitas pet hotel penuh pada rentang tanggal tersebut.']);
        return null;
    }
}
