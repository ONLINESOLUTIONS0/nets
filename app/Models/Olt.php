<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Optical Line Terminal (OLT) chassis and connection configuration.
 */
class Olt extends Model
{
    protected $fillable = [
        'zone_id', 'name',
        'ip_address',
        'vendor',
        'hardware_model',
        'pon_port_capacity',
        'snmp_read_community',
        'snmp_write_community',
        'snmp_version',
        'snmp_port',
        'status',
        'uptime',
        'username',
        'password',
        'port',
        'telnet_port',
        'protocol',
        'iptv_enabled',
        'tr069_profile',
        'vpn_tunnel_ip',
        'cpu_usage',
        'memory_usage',
        'temperature',
        'hostname',
        'sw_version',
        'last_polled_at',
        'last_poll_status',
        'last_poll_error',
        'consecutive_failures',
        'qos_push',
        'default_qos_profile',
    ];

    public function zone()
    {
        return $this->belongsTo(OltZone::class, 'zone_id');
    }

    public function engineers()
    {
        return $this->belongsToMany(User::class, 'olt_user', 'olt_id', 'user_id')
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    protected $casts = [
        'password' => 'encrypted',
        'iptv_enabled' => 'boolean',
        'qos_push' => 'boolean',
        'last_polled_at' => 'datetime',
    ];

    public function ports()
    {
        return $this->hasMany(OltPort::class);
    }

    public function cards()
    {
        return $this->hasMany(OltCard::class);
    }

    public function gePorts()
    {
        return $this->hasMany(OltGePort::class);
    }

    public function onus()
    {
        return $this->hasMany(OltDiscoveredOnu::class);
    }

    public function backups()
    {
        return $this->hasMany(OltBackup::class)->latest();
    }

    public function vlanProfiles()
    {
        return $this->hasMany(OltVlanProfile::class);
    }
}
