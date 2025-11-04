<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class QrScan extends Model
{
    use HasFactory;

    protected $fillable = [
        'driver_id','qr_token','scanned_by_user_id','scanned_by_role',
        'scanned_at','ip','user_agent','lat','lng','context',
    ];

    protected $casts = [
        'scanned_at' => 'datetime',
        'lat'        => 'float',
        'lng'        => 'float',
        'context'    => 'array',
    ];

    public function driver()    { return $this->belongsTo(Driver::class); }
    public function scannedBy() { return $this->belongsTo(User::class, 'scanned_by_user_id'); }
}
