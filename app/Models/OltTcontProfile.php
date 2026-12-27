<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * SmartOLT Speed / DBA / T-CONT bandwidth profile definition.
 */
class OltTcontProfile extends Model
{
    protected $fillable = [
        'name',
        'direction',
        'traffic_type',
        'pon_type',
        'olt_profile_name',
        'cir_kbps',
        'air_kbps',
        'eir_kbps',
        'tcont_type',
        'is_default',
    ];

    protected $casts = [
        'is_default' => 'boolean',
    ];
}
