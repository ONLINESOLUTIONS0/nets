<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Time-series optical power and status sample for an ONU.
 */
class OltOnuSignalLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'olt_id',
        'onu_id',
        'rx_power',
        'tx_power',
        'olt_rx_power',
        'temperature',
        'oper_status',
        'recorded_at',
    ];

    protected $casts = [
        'rx_power' => 'float',
        'tx_power' => 'float',
        'olt_rx_power' => 'float',
        'temperature' => 'float',
        'recorded_at' => 'datetime',
    ];

    public function onu()
    {
        return $this->belongsTo(OltDiscoveredOnu::class, 'onu_id');
    }
}
