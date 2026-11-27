<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubscriberDataUsage extends Model
{
    use HasFactory;

    protected $fillable = [
        'subscriber_id',
        'date',
        'download_bytes',
        'upload_bytes',
        'total_bytes',
    ];

    public function subscriber()
    {
        return $this->belongsTo(Subscriber::class);
    }
}
