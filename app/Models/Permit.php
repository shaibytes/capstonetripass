<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity; // <-- 1. Import Trait
use Spatie\Activitylog\LogOptions;          // <-- 2. Import LogOptions

class Permit extends Model
{
    use HasFactory, LogsActivity; // <-- 3. Use the Trait

    /**
     * The attributes that are mass assignable.
     * @var array<int, string>
     */
    protected $fillable = [
        'driver_id',
        'type',
        'status',
        'cycle_year',
        'permit_number',
        'expiry_date',
        'submitted_at',
        'decided_at',
        'rejection_reason',
        'verified_at',
        'verified_by',
        'is_open',
        'previous_number', // Make sure this is in your DB schema if used
        'payment_status',
    ];

    /**
     * The attributes that should be cast to native types.
     * @var array<string, string>
     */
    protected $casts = [
        'expiry_date' => 'date',
        'submitted_at' => 'datetime',
        'decided_at' => 'datetime',
        'verified_at' => 'datetime',
        'is_open' => 'boolean',
    ];

    // --- Start Spatie Activitylog Configuration ---

    // 4. Define which attributes changes should be tracked
    protected static $logAttributes = [
        'status',
        'payment_status',
        'permit_number',
        'expiry_date',
        'rejection_reason',
        'verified_at', // Also log verification timestamp change
        'verified_by', // Also log who verified
    ];

    // 5. Customize Log Options
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(self::$logAttributes) // Log only specified attributes
            ->logOnlyDirty()                // Log only if attributes actually changed
            ->setDescriptionForEvent(fn(string $eventName) => "Permit ID {$this->id} belonging to Driver ID {$this->driver_id} was {$eventName}") // More descriptive log
            ->dontSubmitEmptyLogs();       // Don't save logs if no tracked attributes changed
            // Optional: Log fillable attributes too if needed, but logOnly is usually preferred
            // ->logFillable()
    }

    // --- End Spatie Activitylog Configuration ---

    /**
     * Get the driver that owns the permit.
     */
    public function driver()
    {
        return $this->belongsTo(Driver::class);
    }

    /**
     * Get the documents for the permit.
     */
    public function documents()
    {
        return $this->hasMany(PermitDocument::class);
    }

    /**
     * Get the inspection schedules for the permit.
     */
    public function schedules()
    {
        return $this->hasMany(InspectionSchedule::class);
    }

    /**
     * Get the invoice for the permit.
     */
    public function invoice()
    {
        return $this->hasOne(PermitInvoice::class);
    }

    // helpful scopes
    public function scopeOpen($q)   { return $q->where('is_open', true); }
    public function scopeActive($q) { return $q->where('status', 'active'); }
}