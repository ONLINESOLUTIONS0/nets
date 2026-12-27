<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Device extends Model
{
    use HasFactory;

    protected $fillable = [
        'zone_id',
        'connection_type',
        'name',
        'location',
        'ssid',
        'frequency',
        'ip_address',
        'mac_address',
        'vendor',
        'status',
        'last_seen',
        'ping_interval',
        'port_speed',
        'port_count',
        'upstream_speed',
        'downstream_speed',
        'device_type',
        'monitoring_protocol',
        'monitoring_port',
        'snmp_community',
        'enable_alerts'
    ];

    public function zone()
    {
        return $this->belongsTo(OltZone::class, 'zone_id');
    }
}
