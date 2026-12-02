<?php
namespace App\Services;
use App\Models\Booking;
class BookingWorkflow {
    public function actions(Booking $booking): array {
        $hotel = $booking->service->type === 'pet_hotel';
        $paid = $booking->payment_status === 'paid';
        $canStart = $booking->payment_method === 'pay_at_store' || $paid;
        return match ($booking->status) {
            'pending' => ($canStart ? ['confirmed' => 'Konfirmasi booking'] : []) + ['cancelled' => 'Batalkan booking', 'rejected' => 'Tolak booking'],
            'confirmed' => ($canStart ? ($hotel ? ['checked_in' => 'Check-in penitipan'] : ['in_progress' => 'Mulai grooming']) : []) + ['cancelled' => 'Batalkan booking'],
            'checked_in', 'in_progress' => $paid ? ['completed' => 'Selesaikan setelah serah terima'] : [],
            default => [],
        };
    }
}
