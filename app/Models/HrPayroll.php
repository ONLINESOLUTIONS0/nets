<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HrPayroll extends Model
{
    protected $fillable = [
        'user_id',
        'pay_month',
        'base_salary',
        'working_days',
        'present_days',
        'leave_days',
        'overtime_bonus',
        'deductions',
        'net_salary',
        'status',
        'paid_at',
        'payment_reference',
        'notes',
    ];

    protected $casts = [
        'base_salary' => 'float',
        'overtime_bonus' => 'float',
        'deductions' => 'float',
        'net_salary' => 'float',
        'paid_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
