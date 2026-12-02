<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MonitoringUpdate extends Model
{
    protected $fillable = ['booking_id', 'user_id', 'condition', 'activity', 'meal_time', 'photo_path', 'photo_disk', 'recorded_at', 'appetite', 'hydration', 'energy', 'severity', 'action_note', 'resolved_at', 'resolved_by', 'resolution_note'];
    protected function casts(): array { return ['meal_time' => 'datetime:H:i', 'recorded_at' => 'datetime', 'resolved_at' => 'datetime']; }
    public function scopeOpenAlerts($query) {
        return $query->whereIn('severity', ['attention','urgent'])->whereNull('resolved_at');
    }
    public function getSeverityLabelAttribute(): string {
        return ['normal'=>'Normal','attention'=>'Perlu perhatian','urgent'=>'Mendesak'][$this->severity] ?? 'Catatan sebelumnya';
    }
    public function booking() { return $this->belongsTo(Booking::class); }
    public function author() { return $this->belongsTo(User::class, 'user_id'); }
}
