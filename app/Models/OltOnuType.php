<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * ONU/ONT hardware model capabilities template (ports, WiFi, CATV, VoIP).
 */
class OltOnuType extends Model
{
    protected $fillable = [
        'name',
        'vendor',
        'pon_type',
        'ethernet_ports',
        'wifi_ssids',
        'voip_ports',
        'has_catv',
        'capability',
        'default_profile_hint',
    ];

    protected $casts = [
        'has_catv' => 'boolean',
    ];

    public function onus()
    {
        return $this->hasMany(OltDiscoveredOnu::class, 'onu_type_id');
    }
}
