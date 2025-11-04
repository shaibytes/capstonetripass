<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PermitInvoice extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'permit_id',
        'driver_id',
        'total_amount',
        'amount_paid',
        'status',
        'due_date',
    ];

    /**
     * Get the permit that this invoice belongs to.
     */
    public function permit()
    {
        return $this->belongsTo(Permit::class);
    }

    /**
     * Get the driver that this invoice belongs to.
     */
    public function driver()
    {
        return $this->belongsTo(Driver::class);
    }

    /**
     * Get all the line items for this invoice.
     */
    public function items()
    {
        return $this->hasMany(PermitInvoiceItem::class, 'invoice_id');
    }

    /**
     * Get all the payments made for this invoice.
     */
    public function payments()
    {
        return $this->hasMany(PermitPayment::class, 'invoice_id');
    }
}