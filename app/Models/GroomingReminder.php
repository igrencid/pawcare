<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GroomingReminder extends Model
{
    protected $fillable = ['pet_id', 'grooming_history_id', 'due_at', 'sent_at', 'cancelled_at'];
    protected function casts(): array { return ['due_at' => 'datetime', 'sent_at' => 'datetime', 'cancelled_at' => 'datetime']; }
    public function pet() { return $this->belongsTo(Pet::class); }
    public function history() { return $this->belongsTo(GroomingHistory::class, 'grooming_history_id'); }
}
