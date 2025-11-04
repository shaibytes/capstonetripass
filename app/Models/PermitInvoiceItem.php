<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PermitInvoiceItem extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'invoice_id',
        'description',
        'amount',
    ];

    /**
     * Get the invoice that this item belongs to.
     */
    public function invoice()
    {
        return $this->belongsTo(PermitInvoice::class, 'invoice_id');
    }
}