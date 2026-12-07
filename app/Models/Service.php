<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Service extends Model
{
    public const STATIC_IMAGES = [
        'hotel-standard.svg' => 'Pet hotel standar',
        'hotel-ac.svg' => 'Pet hotel dengan AC',
        'hotel-deluxe.svg' => 'Kamar deluxe',
        'hotel-vip.svg' => 'Kamar VIP',
        'daycare.svg' => 'Daycare',
        'grooming-bath.svg' => 'Grooming mandi',
        'grooming-nail-care.svg' => 'Perawatan kuku',
        'grooming-anti-flea.svg' => 'Perawatan anti kutu dan jamur',
        'grooming-haircut.svg' => 'Potong bulu',
        'grooming-spa.svg' => 'Grooming spa',
    ];

    protected $fillable = [
        'name',
        'type',
        'description',
        'price',
        'capacity',
        'allowed_species', 'allowed_cat_class', 'max_weight_kg',
        'duration_minutes',
        'default_reminder_interval_days',
        'is_active',
        'image_path',
        'package_capabilities',
        'service_mode',
    ];

    protected function casts(): array
    {
        return [
            'package_capabilities' => 'array',
            'price' => 'decimal:2', 'max_weight_kg' => 'decimal:2',
            'capacity' => 'integer',
            'duration_minutes' => 'integer',
            'default_reminder_interval_days' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function facilities()
    {
        return $this->belongsToMany(Facility::class)->withPivot('sort_order')->orderByPivot('sort_order')->orderBy('facilities.id');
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
        return $this->isDayCare() ? 'Day Care' : ($this->type === 'pet_hotel' ? 'Pet Hotel' : 'Grooming');
    }

    public function isDayCare(): bool
    {
        if ($this->service_mode !== null) return $this->type === 'pet_hotel' && $this->service_mode === 'day_care';
        return $this->type === 'pet_hotel' && Str::contains(Str::lower($this->name), ['daycare', 'day care', 'penitipan harian']);
    }

    public function getUnitLabelAttribute(): string
    {
        return $this->isDayCare() ? 'per sesi' : ($this->type === 'pet_hotel' ? 'per malam' : 'per layanan');
    }

    /** URL aset SVG yang ikut ter-deploy bersama aplikasi. */
    public function getImageUrlAttribute(): string
    {
        $filename = $this->image_path ? basename($this->image_path) : '';

        if (! array_key_exists($filename, self::STATIC_IMAGES)) {
            $filename = $this->suggestedStaticImage();
        }

        return asset('images/services/' . $filename);
    }

    public function getSuggestedImageFilenameAttribute(): string
    {
        return $this->suggestedStaticImage();
    }

    private function suggestedStaticImage(): string
    {
        $name = Str::lower($this->name ?? '');

        if ($this->type === 'pet_hotel') {
            if (Str::contains($name, ['daycare', 'day care', 'penitipan harian'])) return 'daycare.svg';
            if (Str::contains($name, 'vip')) return 'hotel-vip.svg';
            if (Str::contains($name, 'deluxe')) return 'hotel-deluxe.svg';
            if (Str::contains($name, ['ac', ' ber-ac', 'ac '])) return 'hotel-ac.svg';
            return 'hotel-standard.svg';
        }

        if (Str::contains($name, ['spa', 'relaks'])) return 'grooming-spa.svg';
        if (Str::contains($name, ['kutu', 'jamur', 'anti flea'])) return 'grooming-anti-flea.svg';
        if (Str::contains($name, ['potong', 'gunting', 'haircut'])) return 'grooming-haircut.svg';
        if (Str::contains($name, ['kuku', 'nail'])) return 'grooming-nail-care.svg';

        return 'grooming-bath.svg';
    }
}
