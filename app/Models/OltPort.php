<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * GPON/EPON interface port on an OLT line card.
 */
class OltPort extends Model
{
    protected $fillable = [
        'olt_id',
        'name',
        'status',
        'admin_status',
        'description',
        'pon_type',
        'default_vlan',
        'autofind_enabled',
        'min_rx_threshold',
        'zone_id',
        'tx_power',
        'temperature',
        'voltage',
        'laser_bias_current',
        'authorized_onus',
        'offline_onus',
        'max_onus',
    ];

    protected $casts = [
        'autofind_enabled' => 'boolean',
        'min_rx_threshold' => 'float',
    ];

    public function olt()
    {
        return $this->belongsTo(Olt::class);
    }

    /** Port number shown to people: the custom label if set, else the OLT's own interface name. */
    public function getDisplayNameAttribute(): string
    {
        return $this->description ?: (string) $this->name;
    }

    /** Numerical PON port number across Nokia/Huawei/ZTE/VSOL interface formats. */
    public function getPortNumberAttribute(): string
    {
        $rawName = trim((string) $this->name);
        if (!preg_match_all('/\d+/', $rawName, $allMatches) || empty($allMatches[0])) {
            return (string) $this->id;
        }
        $parts = $allMatches[0];
        $segCount = count($parts);
        $last = end($parts);

        // Load sibling port names for the same OLT once per state signature so formats like
        // GPON 1/1/1/1 .. GPON 1/1/8/1 resolve to 1..8 while GPON 1/1/1/1 .. GPON 1/1/1/16 resolve to 1..16.
        if ($segCount >= 2 && $this->olt_id) {
            static $oltPortsCache = [];
            $oltId = (int) $this->olt_id;

            if ($this->relationLoaded('olt') && $this->olt && $this->olt->relationLoaded('ports')) {
                $siblingNames = $this->olt->ports->pluck('name')->all();
            } else {
                $sig = static::where('olt_id', $oltId)->count() . ':' . (int) static::where('olt_id', $oltId)->max('id');
                if (!isset($oltPortsCache[$oltId]) || $oltPortsCache[$oltId]['sig'] !== $sig) {
                    $oltPortsCache[$oltId] = [
                        'sig' => $sig,
                        'names' => static::where('olt_id', $oltId)->orderBy('id')->pluck('name')->all(),
                    ];
                }
                $siblingNames = $oltPortsCache[$oltId]['names'];
            }

            if (count($siblingNames) >= 2) {
                $lastIdx = $segCount - 1;
                $sameLenParts = [];
                foreach ($siblingNames as $sn) {
                    if (preg_match_all('/\d+/', trim((string) $sn), $sm) && count($sm[0]) === $segCount) {
                        $sameLenParts[] = $sm[0];
                    }
                }
                if (count($sameLenParts) >= 2) {
                    $lastVals = array_values(array_unique(array_column($sameLenParts, $lastIdx)));
                    $penultIdx = $segCount - 2;
                    $penultVals = array_values(array_unique(array_column($sameLenParts, $penultIdx)));

                    if (count($lastVals) === 1 && count($penultVals) >= 2) {
                        return $parts[$penultIdx];
                    }
                    if ($last === '1' && count($penultVals) > count($lastVals)) {
                        $onesPenult = [];
                        foreach ($sameLenParts as $sp) {
                            if ($sp[$lastIdx] === '1') {
                                $onesPenult[] = $sp[$penultIdx];
                            }
                        }
                        if (count(array_unique($onesPenult)) >= 2) {
                            return $parts[$penultIdx];
                        }
                    }
                }
            }
        }

        return (string) $last;
    }

    public function zone()
    {
        return $this->belongsTo(OltZone::class, 'zone_id');
    }

    public function odbs()
    {
        return $this->hasMany(OltOdb::class, 'pon_port_id');
    }
}
