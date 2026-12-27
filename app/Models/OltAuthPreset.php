<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Reusable SmartOLT auto-authorization preset rule.
 */
class OltAuthPreset extends Model
{
    protected $fillable = [
        'name',
        'olt_id',
        'pon_port_pattern',
        'vendor_prefix',
        'onu_type_id',
        'zone_id',
        'connection_mode',
        'wan_mode',
        'vlan_id',
        'download_profile',
        'upload_profile',
        'tr069_enabled',
        'is_active',
    ];

    protected $casts = [
        'tr069_enabled' => 'boolean',
        'is_active' => 'boolean',
    ];

    public function olt()
    {
        return $this->belongsTo(Olt::class);
    }

    public function onuType()
    {
        return $this->belongsTo(OltOnuType::class, 'onu_type_id');
    }

    public function zone()
    {
        return $this->belongsTo(OltZone::class, 'zone_id');
    }
}
