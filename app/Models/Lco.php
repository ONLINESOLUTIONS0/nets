<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Lco extends Model
{
    protected $fillable = ['user_id', 'reseller_id', 'company_name', 'coverage_area', 'phone', 'status', 'commission_percent', 'agreement_file'];
    public function user() { return $this->belongsTo(User::class); }
    public function reseller() { return $this->belongsTo(User::class, 'reseller_id'); }
}
