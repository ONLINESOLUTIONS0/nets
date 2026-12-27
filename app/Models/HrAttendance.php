<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HrAttendance extends Model
{
    protected $fillable = [
        'user_id',
        'work_date',
        'status',
        'check_in_at',
        'check_out_at',
        'check_in_lat',
        'check_in_lng',
        'check_in_accuracy_m',
        'check_out_lat',
        'check_out_lng',
        'check_out_accuracy_m',
        'work_minutes',
        'notes',
    ];

    protected $casts = [
        'work_date' => 'date',
        'check_in_at' => 'datetime',
        'check_out_at' => 'datetime',
        'check_in_lat' => 'float',
        'check_in_lng' => 'float',
        'check_in_accuracy_m' => 'float',
        'check_out_lat' => 'float',
        'check_out_lng' => 'float',
        'check_out_accuracy_m' => 'float',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
