<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Inspector extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id','first_name','middle_name','last_name',
        'contact_number','address','profile_photo_path','sex'
    ];

    public function user()      { return $this->belongsTo(User::class); }
    public function schedules() { return $this->hasMany(InspectionSchedule::class, 'assigned_inspector_id'); }
    public function results()   { return $this->hasMany(InspectionResult::class); }
}
