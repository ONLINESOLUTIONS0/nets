<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OltGePort extends Model
{
    protected $fillable = [
        'olt_id',
        'name',
        'speed',
        'status',
        'type'
    ];

    public function olt()
    {
        return $this->belongsTo(Olt::class);
    }
}
