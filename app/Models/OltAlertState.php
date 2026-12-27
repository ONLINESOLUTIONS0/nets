<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OltAlertState extends Model
{
    protected $fillable = [
        'olt_id', 'alert_key', 'alert_type', 'active', 'message',
        'first_triggered_at', 'last_sent_at', 'resolved_at',
    ];

    protected $casts = [
        'active'             => 'boolean',
        'first_triggered_at' => 'datetime',
        'last_sent_at'       => 'datetime',
        'resolved_at'        => 'datetime',
    ];

    public function olt()
    {
        return $this->belongsTo(Olt::class);
    }
}
