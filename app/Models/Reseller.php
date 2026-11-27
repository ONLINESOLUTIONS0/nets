<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Reseller extends Model
{
    protected $fillable = ['user_id', 'company_name', 'phone', 'status', 'commission_percent', 'agreement_file'];
    public function user() { return $this->belongsTo(User::class); }
}
