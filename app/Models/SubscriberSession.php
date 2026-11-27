<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubscriberSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'subscriber_id',
        'start_time',
        'end_time',
        'ip_address',
        'mac_address',
    ];

    public function subscriber()
    {
        return $this->belongsTo(Subscriber::class);
    }
}
