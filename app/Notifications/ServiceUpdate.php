<?php
namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\DB;

class ServiceUpdate extends Notification
{
    public function __construct(public array $payload) {}
    public function via(object $notifiable): array { return ['database']; }
    public function toArray(object $notifiable): array { return $this->payload; }
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)->subject($this->payload['title'])
            ->line($this->payload['message'])
            ->action('Lihat booking', route('customer.bookings.show', $this->payload['booking_id']));
    }
    // Caller must hold the booking row lock inside a transaction.
    public static function deliver(Booking $booking, string $event): bool
    {
        $customer = $booking->customer;
        if ($customer->notifications()->where('type', self::class)
            ->where('data->booking_id', $booking->id)->where('data->event', $event)->exists()) {
            return false;
        }
        $name = $booking->pet?->name ?? 'Hewan Anda';
        $service = $booking->service?->name ?? 'PawCare';
        [$title,$message] = match($event) {
            'pickup' => ["$name siap dijemput", "$service: petugas telah menandai $name siap dijemput. Lihat status terbaru di PawCare."],
            'completed' => ["Layanan $name selesai", "$service telah selesai dicatat oleh petugas. Riwayat layanan tersedia di akun Anda."],
            'confirmed' => ["Booking $name dikonfirmasi", "Reservasi $service telah dikonfirmasi. Periksa jadwal dan instruksi pada detail booking."],
            'checked_in' => ["$name sudah check-in", "Petugas telah mencatat kedatangan $name untuk $service."],
            'in_progress' => ["Perawatan $name dimulai", "Petugas telah memulai layanan $service."],
            'cancelled' => ["Booking $name dibatalkan", "Reservasi $service dibatalkan. Jika telah melakukan pembayaran, hubungi petugas untuk pemeriksaan transaksi."],
            'rejected' => ["Booking $name ditolak", "Reservasi $service tidak dapat dilanjutkan. Hubungi PawCare jika memerlukan bantuan."],
            'cash_paid' => ["Pembayaran $name tercatat lunas", "Petugas telah mencatat pelunasan pembayaran $service di toko."],
            default => throw new \InvalidArgumentException('Unknown service event'),
        };
        $notice = new self(['booking_id'=>$booking->id,'event'=>$event,'title'=>$title,'message'=>$message]);
        $customer->notify($notice);
        app(\App\Services\NotificationOutbox::class)->enqueue($booking,$event,$notice->payload);
        return true;
    }
}
