<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'subscriber_id',
        'collected_by',
        'invoice_id',
        'receipt_number',
        'amount',
        'payment_method',
        'gateway',
        'gateway_order_id',
        'gateway_payment_id',
        'settlement_status',
        'reference_number',
        'date',
        'notes',
    ];

    public function subscriber()
    {
        return $this->belongsTo(Subscriber::class);
    }

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function collector()
    {
        return $this->belongsTo(User::class, 'collected_by');
    }
}
