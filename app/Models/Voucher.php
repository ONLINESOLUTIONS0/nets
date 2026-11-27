<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    protected $fillable = [
        'voucher_number',
        'date',
        'type',
        'total_amount',
        'reference',
        'narration',
        'is_posted',
    ];

    public function journalEntries()
    {
        return $this->hasMany(JournalEntry::class);
    }
}
