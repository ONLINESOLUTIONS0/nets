<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Plan extends Model
{
    public const CUSTOMER_CATEGORIES = ['Domestic', 'Commercial', 'Enterprise'];
    public const CONNECTION_TYPES = ['Optical Fiber', 'Wireless'];

    protected $fillable = [
        'plan_name', 'category', 'customer_category', 'connection_type', 'download_mbps', 'upload_mbps', 'data_cap_gb',
        'monthly_price', 'gst_percentage', 'duration_months', 'burst_download', 'burst_upload', 
        'burst_threshold_dl', 'burst_threshold_ul', 'burst_time', 'priority',
        'address_pool', 'is_active', 'show_on_portal'
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'show_on_portal' => 'boolean',
    ];

    public function subscribers()
    {
        return $this->hasMany(Subscriber::class);
    }
}
