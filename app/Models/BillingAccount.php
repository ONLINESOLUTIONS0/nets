<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BillingAccount extends Model
{
    protected $fillable = [
        'subscriber_id',
        'name',
        'type',
        'balance',
        'currency',
        'status',
        'description',
    ];

    public function subscriber()
    {
        return $this->belongsTo(Subscriber::class);
    }

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }
}
