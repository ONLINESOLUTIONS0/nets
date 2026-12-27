<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * GPON/EPON interface port on an OLT line card.
 */
class OltPort extends Model
{
    protected $fillable = [
        'olt_id',
        'name',
        'status',
        'admin_status',
        'description',
        'pon_type',
        'default_vlan',
        'autofind_enabled',
        'min_rx_threshold',
        'zone_id',
        'tx_power',
        'temperature',
        'voltage',
        'laser_bias_current',
        'authorized_onus',
        'offline_onus',
        'max_onus',
    ];

    protected $casts = [
        'autofind_enabled' => 'boolean',
        'min_rx_threshold' => 'float',
    ];

    public function olt()
    {
        return $this->belongsTo(Olt::class);
    }

    /** Port number shown to people: the custom label if set, else the OLT's own interface name. */
    public function getDisplayNameAttribute(): string
    {
        return $this->description ?: (string) $this->name;
    }

    /** Last numeric segment of the interface name (GPON 1/1/1/7 → 7). */
    public function getPortNumberAttribute(): string
    {
        return preg_match('/(\d+)\s*$/', (string) $this->name, $m) ? $m[1] : (string) $this->id;
    }

    public function zone()
    {
        return $this->belongsTo(OltZone::class, 'zone_id');
    }

    public function odbs()
    {
        return $this->hasMany(OltOdb::class, 'pon_port_id');
    }
}
