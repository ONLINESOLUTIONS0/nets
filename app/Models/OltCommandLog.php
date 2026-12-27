<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OltCommandLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'olt_id', 'user_id', 'source', 'mode', 'risk', 'command', 'success', 'output', 'created_at',
    ];

    protected $casts = [
        'success'    => 'boolean',
        'created_at' => 'datetime',
    ];

    public function olt()
    {
        return $this->belongsTo(Olt::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
