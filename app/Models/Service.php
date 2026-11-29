<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Service extends Model
{
    protected $fillable = [
        'name',
        'type',
        'description',
        'price',
        'capacity',
        'duration_minutes',
        'default_reminder_interval_days',
        'is_active',
        'image_path',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'capacity' => 'integer',
            'duration_minutes' => 'integer',
            'default_reminder_interval_days' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function schedules()
    {
        return $this->hasMany(ServiceSchedule::class);
    }

    public function getTypeLabelAttribute(): string
    {
        return $this->type === 'pet_hotel' ? 'Pet Hotel' : 'Grooming';
    }

    public function getUnitLabelAttribute(): string
    {
        return $this->type === 'pet_hotel' ? 'per malam' : 'per layanan';
    }

    public function getImageUrlAttribute(): ?string
    {
        if (! $this->image_path) {
            return null;
        }

        return Storage::disk(
            config('services.service_images_disk', 'public')
        )->url($this->image_path);
    }
}