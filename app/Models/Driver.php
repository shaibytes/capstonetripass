<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Spatie\Activitylog\Traits\LogsActivity; // <-- 1. Import Trait
use Spatie\Activitylog\LogOptions;       
use Illuminate\Support\Facades\Storage;   // <-- 2. Import LogOptions

class Driver extends Model
{
    use HasFactory, LogsActivity; // <-- 3. Use the Trait

    protected $fillable = [
        'user_id','first_name','middle_name','last_name',
        'contact_number','address','sex','available','profile_photo_path',
        'last_known_lat',
        'last_known_lng',
        'location_updated_at',
    ];

    protected $casts = [
        'available' => 'boolean',
        'last_known_lat' => 'decimal:7',
        'last_known_lng' => 'decimal:7',
        'location_updated_at' => 'datetime',
    ];

    // --- Start Spatie Activitylog Configuration ---


    /**
     * ✅ ADD THIS
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = [
        'profile_photo_url',
    ];

    // 4. Define attributes to track (only availability for now)
    protected static $logAttributes = [
        'available'
        // Add other fields like 'contact_number' or 'address' if you want to track profile updates
    ];

    // 5. Customize Log Options
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly(self::$logAttributes)
            ->logOnlyDirty()
            // Customize description based on the 'available' status
            ->setDescriptionForEvent(function(string $eventName) {
                // Check if the 'available' attribute was actually changed for 'updated' events
                if ($eventName === 'updated' && $this->isDirty('available')) {
                    $statusText = $this->available ? 'Online' : 'Offline';
                    return "Driver {$this->first_name} (ID: {$this->id}) went {$statusText}";
                }
                // For 'created' or other events, provide a generic description
                return "Driver {$this->first_name} (ID: {$this->id}) record was {$eventName}";
            })
            ->dontSubmitEmptyLogs(); // Important to avoid logs when only location changes
    }

    // --- End Spatie Activitylog Configuration ---


    public function user()     { return $this->belongsTo(User::class); }
    public function permits()    { return $this->hasMany(Permit::class); }
    // Consider adding cycle_year check for truly active permit
    public function activePermit() { return $this->hasOne(Permit::class)->where('status','active'); }
    public function qrToken()    { return $this->hasOne(QrToken::class); }
    public function qrScans()    { return $this->hasMany(QrScan::class); } // Make sure QrScan model exists

    /**
     * Get all the bookings for the driver.
     */
    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    /**
     * Get all the feedback received by the driver.
     */
    public function rideFeedbacks()
    {
        return $this->hasMany(RideFeedback::class);
    }


    public function getTripsCompletedAttribute(): int
    {
        // This counts all bookings for this driver where the
        // status is 'completed', based on your BookingController.
        return $this->bookings()->where('status', 'completed')->count();
    }

    /**
     * Accessor for 'rating'.
     * Automatically calculates the average rating from completed bookings.
     *
     * @return float|null
     */
    public function getRatingAttribute(): ?float
    {
        // This averages the 'rating' column from bookings that are
        // 'completed' and have a rating (which your FeedbackController
        // validates as min:1).
        $average = $this->bookings()
                        ->where('status', 'completed')
                        ->where('rating', '>', 0) // Only average actual ratings (1-5 stars)
                        ->avg('rating');

        // Return the rounded average, or null if no ratings exist
        return $average ? round($average, 1) : null;
    }


    public function getProfilePhotoUrlAttribute(): ?string // <-- Made nullable
    {
     // Check if a path is saved and the file exists
        if ($this->profile_photo_path && Storage::disk('public')->exists($this->profile_photo_path)) {
            // Return the full URL from the 'public' disk
            return Storage::disk('public')->url($this->profile_photo_path);
        }

        // Return null if no photo is found.
        return null;
    }
    /**
     * Get the driver's first initial.
     *
     * ✅ ADDED: New accessor for the fallback initial.
     *
     * @return string
     */
    public function getInitialAttribute(): string
    {
        // Return the first letter of the first_name, or 'D' as a final fallback.
        return strtoupper(substr($this->first_name, 0, 1)) ?: 'D';
    }
}
