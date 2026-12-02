<?php
namespace App\Notifications;

use App\Models\Booking;
use Illuminate\Notifications\Notification;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification as NotificationFacade;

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
        $ready = $event === 'pickup';
        $notice = new self([
            'booking_id' => $booking->id, 'event' => $event,
            'title' => $ready ? "$name siap dijemput" : "Layanan $name selesai",
            'message' => $ready ? "$service: $name sudah siap dijemput di PawCare. Silakan hubungi petugas jika perlu." : "$service telah selesai dicatat oleh petugas. Riwayat layanan tersedia di akun Anda.",
        ]);
        $customer->notify($notice);
        if (in_array(config('mail.default'), ['smtp', 'resend'], true)) {
            DB::afterCommit(function () use ($customer, $notice) {
                try { NotificationFacade::sendNow($customer, $notice, ['mail']); }
                catch (\Throwable $e) { report($e); }
            });
        }
        return true;
    }
}
