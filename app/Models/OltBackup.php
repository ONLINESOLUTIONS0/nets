<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Stored running configuration snapshot for an OLT.
 */
class OltBackup extends Model
{
    protected $fillable = [
        'olt_id',
        'filename',
        'size_bytes',
        'content',
        'backup_type',
        'notes',
    ];

    public function olt()
    {
        return $this->belongsTo(Olt::class);
    }
}
