<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class InspectionSchedule extends Model
{
    use HasFactory;

    protected $fillable = [
        'permit_id','driver_id','assigned_inspector_id','scheduled_at',
        'place','status','assigned_by','round','parent_id','notes',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
        'round'        => 'integer',
    ];

    public function permit()    { return $this->belongsTo(Permit::class); }
    public function driver()    { return $this->belongsTo(Driver::class); }
    public function inspector() { return $this->belongsTo(Inspector::class, 'assigned_inspector_id'); }
    public function result()    { return $this->hasOne(InspectionResult::class); }
    public function parent()    { return $this->belongsTo(InspectionSchedule::class, 'parent_id'); }
    public function children()  { return $this->hasMany(InspectionSchedule::class, 'parent_id'); }
    public function assigner()  { return $this->belongsTo(User::class, 'assigned_by'); }
}
