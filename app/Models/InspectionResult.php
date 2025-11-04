<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class InspectionResult extends Model
{
    use HasFactory;

    protected $fillable = [
        'inspection_schedule_id','inspector_id','result','notes','checklist','submitted_at',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'checklist'    => 'array',
    ];

    /**
     * ✅ THIS IS THE CORRECTED RELATIONSHIP
     * We must specify the foreign key 'inspection_schedule_id'
     */
    public function schedule()
    {
        return $this->belongsTo(InspectionSchedule::class, 'inspection_schedule_id');
    }
    
    public function inspector()
    { 
        return $this->belongsTo(Inspector::class); 
    }
}