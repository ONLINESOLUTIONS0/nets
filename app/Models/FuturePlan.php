<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FuturePlan extends Model
{
    protected $fillable = [
        'subscriber_id', 'plan_id', 'plan_name', 'monthly_price', 'start_date', 'end_date', 'status'
    ];

    public function subscriber()
    {
        return $this->belongsTo(Subscriber::class);
    }

    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }
}
