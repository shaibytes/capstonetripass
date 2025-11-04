<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class QrToken extends Model
{
    use HasFactory;

    protected $fillable = [
        'driver_id','token','payload','generated_at','revoked_at',
    ];

    protected $casts = [
        'generated_at' => 'datetime',
        'revoked_at'   => 'datetime',
    ];

    public function driver() { return $this->belongsTo(Driver::class); }
}
