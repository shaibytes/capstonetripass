<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PermitDocument extends Model
{
    use HasFactory;

    protected $fillable = [
        'permit_id','doc_type','path','mime','size','uploaded_by','uploaded_at',
    ];

    protected $casts = [
        'uploaded_at' => 'datetime',
        'size'        => 'integer',
    ];

    public function permit() { return $this->belongsTo(Permit::class); }
    public function uploader(){ return $this->belongsTo(User::class, 'uploaded_by'); }
}
