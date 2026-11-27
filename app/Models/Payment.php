<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'subscriber_id',
        'invoice_id',
        'receipt_number',
        'amount',
        'payment_method',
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
}
