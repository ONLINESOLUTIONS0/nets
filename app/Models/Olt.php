<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Olt extends Model
{
    protected $fillable = [
        'name',
        'ip_address',
        'vendor',
        'hardware_model',
        'snmp_read_community',
        'status',
        'uptime',
        'username',
        'password',
        'port'
    ];

    protected $casts = [
        'password' => 'encrypted',
    ];
}
