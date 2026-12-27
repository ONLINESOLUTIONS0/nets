<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Service VLAN profile mapped globally or to a specific OLT.
 */
class OltVlanProfile extends Model
{
    protected $fillable = [
        'olt_id',
        'vlan_id',
        'name',
        'service_type',
        'svlan',
        'dhcp_snooping',
        'igmp_snooping',
        'is_default',
    ];

    protected $casts = [
        'dhcp_snooping' => 'boolean',
        'igmp_snooping' => 'boolean',
        'is_default' => 'boolean',
    ];

    public function olt()
    {
        return $this->belongsTo(Olt::class);
    }
}
