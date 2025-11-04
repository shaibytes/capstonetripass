<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity; // <-- 1. Import Trait
use Spatie\Activitylog\LogOptions;          // <-- 2. Import LogOptions

class Booking extends Model
{
    use HasFactory, LogsActivity; // <-- 3. Use the Trait

    /**
     * The attributes that should have a default value.
     * @var array
     */
    protected $attributes = [
        'payment_method' => 'cash',
    ];

    /**
     * The table associated with the model.
     * @var string
     */
    protected $table = 'bookings';

    /**
     * The attributes that are mass assignable.
     * @var array<int, string>
     */
    // Using guarded instead might be simpler if most fields are fillable
    protected $guarded = ['id']; // Allow mass assignment for all fields except 'id'
    /* // OR keep your explicit fillable list:
    protected $fillable = [
        'passenger_id', 'driver_id', 'offered_driver_id', 'status',
        'pickup_lat', 'pickup_lng', 'pickup_address',
        'dropoff_lat', 'dropoff_lng', 'dropoff_address',
        'distance_km', 'scheduled_at', 'fare', 'seats', 'notes',
        'payment_method', 'booked_at', 'offered_at', 'accepted_at',
        'ongoing_at', 'completed_at', 'cancelled_at', 'cancellation_reason',
        'rating', 'complaint_id',
        'en_route_pickup_at', 'arrived_pickup_at', 'arrived_destination_at',
    ];
    */


    /**
     * The attributes that should be cast.
     * @var array<string, string>
     */
    protected $casts = [
        'pickup_lat' => 'decimal:7',
        'pickup_lng' => 'decimal:7',
        'dropoff_lat' => 'decimal:7',
        'dropoff_lng' => 'decimal:7',
        'distance_km' => 'decimal:2',
        'scheduled_at' => 'datetime',
        'fare' => 'decimal:2',
        'seats' => 'integer',
        'rating' => 'integer',
        'booked_at' => 'datetime',
        'offered_at' => 'datetime',
        'accepted_at' => 'datetime',
        'ongoing_at' => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'en_route_pickup_at' => 'datetime',
        'arrived_pickup_at' => 'datetime',
        'arrived_destination_at' => 'datetime',
    ];

    // --- Start Spatie Activitylog Configuration ---

    // 4. Define attributes to track
    protected static $logAttributes = [
        'driver_id',
        'offered_driver_id',
        'status',
        'fare', // Track fare changes (e.g., adjustments)
        'cancellation_reason',
        'rating' // Track when rating is added/changed
    ];

    // 5. Customize Log Options
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(self::$logAttributes)
            ->logOnlyDirty()
            ->setDescriptionForEvent(fn(string $eventName) => "Booking ID {$this->id} for Passenger ID {$this->passenger_id} was {$eventName}")
            ->dontSubmitEmptyLogs();
    }

    // --- End Spatie Activitylog Configuration ---

    /**
     * Get the passenger who made the booking.
     */
    public function passenger()
    {
        return $this->belongsTo(Passenger::class);
    }

    /**
     * Get the driver assigned to the booking.
     */
    public function driver()
    {
        return $this->belongsTo(Driver::class);
    }

    /**
     * Get the driver who was offered the booking.
     */
    public function offeredDriver()
    {
        return $this->belongsTo(Driver::class, 'offered_driver_id');
    }

    /**
     * Get the feedback for this booking.
     */
    public function feedback()
    {
        return $this->hasOne(RideFeedback::class);
    }

    /**
     * Get the complaint associated with this booking.
     */
    public function complaint()
    {
        // Assuming 'complaint_id' links to 'complaints' table id
        return $this->belongsTo(Complaint::class); // Make sure Complaint model exists
    }
}