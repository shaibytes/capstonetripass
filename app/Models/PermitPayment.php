<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PermitPayment extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'invoice_id',
        'driver_id',
        'amount',
        'payment_method',
        'official_receipt_number',
        'notes',
        'paid_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'paid_at' => 'datetime',
    ];

    /**
     * Get the invoice that this payment is for.
     */
    public function invoice()
    {
        return $this->belongsTo(PermitInvoice::class, 'invoice_id');
    }

    /**
     * Get the driver who made the payment.
     */
    public function driver()
    {
        return $this->belongsTo(Driver::class);
    }
}