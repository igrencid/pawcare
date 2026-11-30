<?php

namespace App\Models;

use App\Services\GoogleCalendarSyncService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class GroomingReminder extends Model
{
    protected $fillable = [
        'pet_id',
        'grooming_history_id',
        'due_at',
        'sent_at',
        'cancelled_at',
        'calendar_event_id',
        'calendar_sync_status',
        'calendar_synced_at',
        'calendar_sync_error',
    ];

    protected function casts(): array
    {
        return [
            'due_at' => 'datetime',
            'sent_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'calendar_synced_at' => 'datetime',
        ];
    }

    public function pet(): BelongsTo
    {
        return $this->belongsTo(Pet::class);
    }

    public function groomingHistory(): BelongsTo
    {
        return $this->belongsTo(GroomingHistory::class);
    }

    protected static function booted(): void
    {
        static::created(function (GroomingReminder $reminder): void {
            $reminderId = (int) $reminder->id;

            DB::afterCommit(function () use ($reminderId): void {
                app(GoogleCalendarSyncService::class)
                    ->syncById($reminderId);
            });
        });

        static::updated(function (GroomingReminder $reminder): void {
            if (! $reminder->wasChanged(['due_at', 'cancelled_at'])) {
                return;
            }

            $reminderId = (int) $reminder->id;

            DB::afterCommit(function () use ($reminderId): void {
                app(GoogleCalendarSyncService::class)
                    ->syncById($reminderId);
            });
        });
    }
}