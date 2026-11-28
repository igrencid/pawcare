<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pet extends Model
{
    protected $fillable = ['user_id', 'name', 'species', 'breed', 'age_years', 'notes', 'grooming_interval_days'];
    protected function casts(): array { return ['age_years' => 'integer', 'grooming_interval_days' => 'integer']; }
    public function owner() { return $this->belongsTo(User::class, 'user_id'); }
    public function bookings() { return $this->hasMany(Booking::class); }
    public function groomingHistories() { return $this->hasMany(GroomingHistory::class); }
    public function reminders() { return $this->hasMany(GroomingReminder::class); }
}
