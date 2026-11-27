<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OltPort extends Model
{
    protected $fillable = [
        'olt_id',
        'name',
        'status',
        'authorized_onus',
        'max_onus'
    ];

    public function olt()
    {
        return $this->belongsTo(Olt::class);
    }
}
