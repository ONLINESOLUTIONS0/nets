<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Geographic FTTH distribution zone for SmartOLT grouping.
 */
class OltZone extends Model
{
    protected $fillable = [
        'name',
        'code',
        'city',
        'district',
        'default_vlan',
        'description',
    ];

    public function getDistrictLabelAttribute(): string
    {
        return (string) ($this->district ?: ($this->city ?: $this->name));
    }

    public function odbs()
    {
        return $this->hasMany(OltOdb::class, 'zone_id');
    }

    public function onus()
    {
        return $this->hasMany(OltDiscoveredOnu::class, 'zone_id');
    }

    public function olts()
    {
        return $this->hasMany(Olt::class, 'zone_id');
    }

    public function devices()
    {
        return $this->hasMany(Device::class, 'zone_id');
    }

    public function engineers()
    {
        return $this->belongsToMany(User::class, 'olt_zone_user', 'olt_zone_id', 'user_id')
            ->withPivot('is_primary')
            ->withTimestamps();
    }

    public function subscribers()
    {
        return $this->hasMany(Subscriber::class, 'zone_id');
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class, 'zone_id');
    }

    public function leads()
    {
        return $this->hasMany(ConnectionLead::class, 'zone_id');
    }
}
