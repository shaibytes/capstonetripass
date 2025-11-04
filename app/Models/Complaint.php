<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Complaint extends Model
{
    use HasFactory;

    protected $fillable = [
        'booking_id','driver_id','passenger_id','description',
        'status','resolved_at','resolution_notes',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
    ];

    public function booking()   { return $this->belongsTo(Booking::class); }
    public function driver()    { return $this->belongsTo(Driver::class); }
    public function passenger() { return $this->belongsTo(Passenger::class); }
}
