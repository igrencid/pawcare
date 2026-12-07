<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pet extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id',
        'name',
        'species',
        'breed',
        'cat_class', 'coat_type',
        'age_years', 'weight_kg',
        'notes',
        'grooming_interval_days',
        'avatar_config',
    ];

    protected function casts(): array
    {
        return [
            'age_years' => 'integer', 'weight_kg' => 'decimal:2',
            'grooming_interval_days' => 'integer',
            'avatar_config' => 'array',
        ];
    }

    public function owner()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function groomingHistories()
    {
        return $this->hasMany(GroomingHistory::class);
    }

    public function reminders()
    {
        return $this->hasMany(GroomingReminder::class);
    }
}