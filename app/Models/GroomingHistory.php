<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GroomingHistory extends Model
{
    protected $fillable = ['booking_id', 'pet_id', 'service_id', 'completed_at', 'notes', 'interval_days', 'reminder_at'];
    protected function casts(): array { return ['completed_at' => 'datetime', 'reminder_at' => 'datetime', 'interval_days' => 'integer']; }
    public function booking() { return $this->belongsTo(Booking::class); }
    public function pet() { return $this->belongsTo(Pet::class); }
    public function service() { return $this->belongsTo(Service::class); }
    public function reminders() { return $this->hasMany(GroomingReminder::class, 'grooming_history_id'); }
}
