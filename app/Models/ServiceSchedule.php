<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ServiceSchedule extends Model
{
    protected $fillable = ['service_id', 'starts_at', 'ends_at', 'capacity', 'is_available', 'notes'];
    protected function casts(): array { return ['starts_at' => 'datetime', 'ends_at' => 'datetime', 'capacity' => 'integer', 'is_available' => 'boolean']; }
    public function service() { return $this->belongsTo(Service::class); }
    public function bookings() { return $this->hasMany(Booking::class, 'schedule_id'); }
}
