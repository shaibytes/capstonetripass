<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Passenger extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id','first_name','middle_name','last_name',
        'contact_number','address','sex','profile_photo_path',
    ];

    public function user()     { return $this->belongsTo(User::class); }
    public function bookings() { return $this->hasMany(Booking::class); }

    /**
     * Get all the feedback left by the passenger.
     */
    public function rideFeedbacks()
    {
        return $this->hasMany(RideFeedback::class);
    }
}