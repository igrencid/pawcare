<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MonitoringUpdate extends Model
{
    protected $fillable = ['booking_id', 'user_id', 'condition', 'activity', 'meal_time', 'photo_path', 'recorded_at'];
    protected function casts(): array { return ['meal_time' => 'datetime:H:i', 'recorded_at' => 'datetime']; }
    public function booking() { return $this->belongsTo(Booking::class); }
    public function author() { return $this->belongsTo(User::class, 'user_id'); }
}
