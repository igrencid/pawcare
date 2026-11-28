<?php

namespace App\Notifications;

use App\Models\GroomingReminder;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class GroomingReminderNotification extends Notification
{
    use Queueable;
    public function __construct(public GroomingReminder $reminder) {}
    public function via(object $notifiable): array { return ['database', 'mail']; }
    public function toMail(object $notifiable): MailMessage
    {
        $pet = $this->reminder->pet; $history = $this->reminder->history;
        return (new MailMessage)->subject('Pengingat jadwal grooming PawCare')->greeting('Halo '.$notifiable->name.',')->line('Jadwal grooming '.$pet->name.' mendekat.')->line('Grooming terakhir: '.$history->completed_at->format('d M Y').'.')->line('Jadwal perawatan berikutnya: '.$this->reminder->due_at->format('d M Y').'.')->action('Buat booking grooming', route('customer.bookings.create', ['service' => $history->service_id]))->line('Pengingat ini hanya informasi jadwal perawatan, bukan diagnosis atau penilaian kesehatan hewan.');
    }
    public function toArray(object $notifiable): array
    {
        return ['title' => 'Pengingat grooming '.$this->reminder->pet->name, 'pet_name' => $this->reminder->pet->name, 'last_grooming_at' => $this->reminder->history->completed_at->toDateString(), 'due_at' => $this->reminder->due_at->toDateString(), 'message' => 'Jadwal grooming berikutnya sudah tiba. Pengingat ini berisi informasi jadwal saja.', 'booking_url' => route('customer.bookings.create', ['service' => $this->reminder->history->service_id])];
    }
}
