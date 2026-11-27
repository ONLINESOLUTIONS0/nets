<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OltDiscoveredOnu extends Model
{
    protected $fillable = [
        'olt_id',
        'pon_port',
        'serial_number',
        'mac_address',
        'vendor',
        'signal_strength',
        'status'
    ];

    public function olt()
    {
        return $this->belongsTo(Olt::class);
    }
}
