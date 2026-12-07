<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Booking extends Model
{
    use \Illuminate\Database\Eloquent\SoftDeletes;

    protected $fillable = [
        'package_snapshot','service_started_at','no_show_at',
        'payment_consented_at','payment_consent_version',
        'user_id',
        'pet_id',
        'service_id',
        'schedule_id',
        'check_in',
        'check_out',
        'scheduled_at',
        'estimated_finish_at', 'reserved_until',
        'status',
        'total_price',
        'payment_method',
        'payment_status',
        'payment_order_id',
        'payment_snap_token',
        'paid_at',
        'customer_note',
        'admin_note',
        'completed_at',
        'invoice_email_status', 'invoice_email_sent_at',
        'ready_for_pickup_at','payment_checked_at','provider_status','payment_review_required',
    ];

    protected function casts(): array
    {
        return [
            'package_snapshot' => 'array','service_started_at'=>'datetime','no_show_at'=>'datetime',
            'check_in' => 'date',
            'check_out' => 'date',
            'scheduled_at' => 'datetime',
            'estimated_finish_at' => 'datetime', 'reserved_until' => 'datetime',
            'completed_at' => 'datetime',
            'paid_at' => 'datetime',
            'ready_for_pickup_at'=>'datetime','payment_checked_at'=>'datetime','payment_review_required'=>'boolean',
            'total_price' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::created(fn(self $b)=>\App\Services\BookingAudit::record($b,'Booking dibuat'));
        static::updated(function(self $b){
            if($b->wasChanged('status')) \App\Services\BookingAudit::record($b,$b->status_label);
            if($b->wasChanged('payment_status')) \App\Services\BookingAudit::record($b,'Pembayaran: '.$b->payment_status);
            if($b->wasChanged('ready_for_pickup_at') && $b->ready_for_pickup_at) \App\Services\BookingAudit::record($b,'Siap dijemput');
        });
    }
    public function hasPackageCapability(string $key): bool
    {
        // Never revoke benefits from legacy bookings without a historical snapshot.
        return (bool) ($this->package_snapshot['capabilities'][$key] ?? \App\Services\PackageBenefits::defaults()[$key] ?? false);
    }
    public function canReschedule(): bool
    {
        return $this->payment_method==='pay_at_store' && $this->payment_status==='unpaid' && $this->status==='confirmed'
            && !$this->ready_for_pickup_at && ($this->scheduled_at ? $this->scheduled_at->isFuture() : ($this->check_in?->isFuture() ?? false));
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pet()
    {
        return $this->belongsTo(Pet::class)->withTrashed();
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    public function schedule()
    {
        return $this->belongsTo(ServiceSchedule::class);
    }

    public function monitoringUpdates()
    {
        return $this->hasMany(MonitoringUpdate::class);
    }

    public function groomingHistory()
    {
        return $this->hasOne(GroomingHistory::class);
    }

    public function isDayCare(): bool
    {
        return $this->check_in && $this->check_out && $this->scheduled_at && $this->check_in->equalTo($this->check_out);
    }

    public function getScheduleLabelAttribute(): string
    {
        if ($this->isDayCare()) return $this->scheduled_at->format('d M Y H:i').($this->reserved_until ? ' – '.$this->reserved_until->format('H:i') : '').' WIB';
        if ($this->check_in && $this->check_out) return $this->check_in->format('d M Y').' – '.$this->check_out->format('d M Y');
        return $this->scheduled_at ? $this->scheduled_at->format('d M Y H:i').' WIB' : 'Jadwal belum tercatat';
    }

    /** Overnight occupancy uses an exclusive checkout date, regardless of DATE storage format. */
    public function scopeOvernightOn($query, \Illuminate\Support\Carbon $day)
    {
        $nextDay = $day->copy()->addDay()->toDateString();
        return $query->whereNull('scheduled_at')
            ->where('check_in', '<', $nextDay)
            ->where('check_out', '>=', $nextDay);
    }

    public function activeForCapacity(): bool
    {
        return ! in_array($this->status, ['cancelled', 'rejected'], true);
    }

    public function canBeCancelledByCustomer(): bool
    {
        if ($this->status === 'pending') {
            return true;
        }

        if ($this->status !== 'confirmed') {
            return false;
        }

        if ($this->scheduled_at) {
            return $this->scheduled_at->isFuture();
        }

        return $this->check_in?->greaterThanOrEqualTo(today()) ?? false;
    }

    public function getStatusLabelAttribute(): string
    {
        if ($this->ready_for_pickup_at && in_array($this->status,['checked_in','in_progress'],true)) return 'Siap dijemput';
        return [
            'pending' => 'Menunggu Konfirmasi',
            'confirmed' => 'Dikonfirmasi',
            'checked_in' => $this->isDayCare() ? 'Sedang Dititipkan' : 'Sedang Menginap',
            'in_progress' => 'Sedang Diproses',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            'rejected' => 'Ditolak',
        ][$this->status] ?? $this->status;
    }
}