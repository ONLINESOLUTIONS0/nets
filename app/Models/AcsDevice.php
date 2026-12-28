<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AcsDevice extends Model
{
    protected $fillable = [
        'serial_number',
        'mac_address',
        'ip_address',
        'connection_request_url',
        'manufacturer',
        'model_name',
        'software_version',
        'status',
        'last_inform',
        'subscriber_id'
    ];

    protected $casts = [
        'last_inform' => 'datetime',
    ];

    public function subscriber()
    {
        return $this->belongsTo(Subscriber::class);
    }
}
