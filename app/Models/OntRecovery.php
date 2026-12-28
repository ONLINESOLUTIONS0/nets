<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OntRecovery extends Model
{
    protected $guarded = [];

    protected $casts = [
        'recover_ont'          => 'boolean',
        'recover_adapter'      => 'boolean',
        'recover_patch_cord'   => 'boolean',
        'recover_router'       => 'boolean',
        'recovered_items_json' => 'array',
        'requested_at'         => 'datetime',
        'recovered_at'         => 'datetime',
    ];

    public function subscriber()
    {
        return $this->belongsTo(Subscriber::class);
    }

    public function onu()
    {
        return $this->belongsTo(OltDiscoveredOnu::class, 'onu_id');
    }

    public function olt()
    {
        return $this->belongsTo(Olt::class);
    }

    public function odb()
    {
        return $this->belongsTo(OltOdb::class, 'odb_id');
    }

    public function zone()
    {
        return $this->belongsTo(OltZone::class, 'zone_id');
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function requester()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /** Human-readable equipment items to collect from subscriber premises. */
    public function requestedItemsList(): array
    {
        $items = [];
        if ($this->recover_ont) {
            $items[] = 'ONT Device' . ($this->ont_serial ? " ({$this->ont_serial})" : '');
        }
        if ($this->recover_adapter) {
            $items[] = 'Power Adapter (12V)';
        }
        if ($this->recover_patch_cord) {
            $items[] = 'Fiber Patch Cord / Drop Wire';
        }
        if ($this->recover_router) {
            $items[] = 'Wi-Fi Router / CPE';
        }
        if (!empty($this->other_accessories)) {
            $items[] = trim((string) $this->other_accessories);
        }
        return $items;
    }
}
