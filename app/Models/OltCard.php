<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Chassis line or control card slot inside an OLT.
 */
class OltCard extends Model
{
    protected $fillable = [
        'olt_id',
        'slot_number',
        'card_type',
        'status',
        'temperature',
        'serial_number',
    ];

    public function olt()
    {
        return $this->belongsTo(Olt::class);
    }
}
