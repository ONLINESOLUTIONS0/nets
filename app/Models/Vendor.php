<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vendor extends Model
{
    protected $fillable = [
        'name',
        'contact_person',
        'email',
        'phone',
        'address',
        'gst_number'
    ];

    public function expenses()
    {
        return $this->hasMany(Expense::class);
    }
}
