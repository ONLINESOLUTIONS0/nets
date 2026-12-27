<?php

namespace App\Models;

use App\Services\AirtelFibreArchitecture;
use Illuminate\Database\Eloquent\Model;

/**
 * Optical Distribution Box (ODB / Splitter) tracking splitter ports.
 */
class OltOdb extends Model
{
    protected $fillable = [
        'zone_id',
        'olt_id',
        'pon_port_id',
        'name',
        'fat_name',
        'fat_location',
        'install_status',
        'installed_on',
        'splitter_type',
        'splitter_role',
        'parent_id',
        'parent_port',
        'feeder_cable',
        'port_labels',
        'port_meta',
        'total_ports',
        'latitude',
        'longitude',
        'gps_accuracy_m',
        'gps_locked_at',
        'gps_locked_by',
        'location_notes',
    ];

    protected $casts = [
        'port_labels'    => 'array',
        'port_meta'      => 'array',
        'installed_on'   => 'date',
        'gps_locked_at'  => 'datetime',
        'gps_accuracy_m' => 'float',
    ];

    public function parent()
    {
        return $this->belongsTo(OltOdb::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(OltOdb::class, 'parent_id');
    }

    /** Custom name of one output port (1-based), or null when none was given. */
    public function portLabel(int $n): ?string
    {
        $labels = $this->port_labels ?: [];
        $v = $labels[(string) $n] ?? $labels[$n] ?? null;
        return ($v !== null && trim((string) $v) !== '') ? (string) $v : null;
    }

    /** Hierarchical drop-port code (custom label or <FAT_CODE><01..NN>, e.g. ABS01010101). */
    public function portCode(int $n): string
    {
        $custom = $this->portLabel($n);
        if ($custom !== null) {
            return $custom;
        }
        $base = trim((string) ($this->name ?: $this->fat_name ?: 'PORT'));
        return $base . str_pad((string) $n, 2, '0', STR_PAD_LEFT);
    }

    /** Operational condition of a drop port: 'free', 'reserved', or 'faulty'. */
    public function portState(int $n): string
    {
        $meta = $this->port_meta ?: [];
        $s = $meta[(string) $n]['state'] ?? $meta[$n]['state'] ?? 'free';
        return in_array($s, ['free', 'reserved', 'faulty'], true) ? $s : 'free';
    }

    /** Optional field note / drop length on a splitter port (1-based). */
    public function portNote(int $n): ?string
    {
        $meta = $this->port_meta ?: [];
        $v = $meta[(string) $n]['note'] ?? $meta[$n]['note'] ?? null;
        return ($v !== null && trim((string) $v) !== '') ? (string) $v : null;
    }

    /** Count available drop ports excluding active ONUs, reserved ports, and faulty ports. */
    public function feasibilitySummary(): array
    {
        $onus = $this->relationLoaded('onus')
            ? $this->onus
            : $this->onus()->get(['id', 'odb_id', 'odb_port', 'removal_pending']);
        $usedPorts = $onus
            ->filter(fn ($o) => empty($o->removal_pending))
            ->pluck('odb_port')
            ->filter()
            ->map(fn ($v) => (int) $v)
            ->unique()
            ->flip();
        $used = 0;
        $reserved = 0;
        $faulty = 0;
        for ($i = 1; $i <= (int) $this->total_ports; $i++) {
            if ($usedPorts->has($i)) {
                $used++;
                continue;
            }
            $st = $this->portState($i);
            if ($st === 'reserved') $reserved++;
            elseif ($st === 'faulty') $faulty++;
        }
        $free = max(0, (int) $this->total_ports - $used - $reserved - $faulty);
        return compact('used', 'reserved', 'faulty', 'free');
    }

    /** Calculate Airtel cascade optical budget & actual average signal for this splitter. */
    public function opticalBudget(): array
    {
        return AirtelFibreArchitecture::opticalBudget($this);
    }

    public function zone()
    {
        return $this->belongsTo(OltZone::class, 'zone_id');
    }

    public function olt()
    {
        return $this->belongsTo(Olt::class);
    }

    public function ponPort()
    {
        return $this->belongsTo(OltPort::class, 'pon_port_id');
    }

    public function onus()
    {
        return $this->hasMany(OltDiscoveredOnu::class, 'odb_id');
    }
}
