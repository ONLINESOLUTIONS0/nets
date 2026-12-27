<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Discovered or provisioned ONT/ONU attached to an OLT PON port.
 */
class OltDiscoveredOnu extends Model
{
    protected $fillable = [
        'olt_id',
        'pon_port',
        'serial_number',
        'mac_address',
        'vendor',
        'signal_strength',
        'rx_power',
        'tx_power',
        'olt_rx_power',
        'ont_temperature',
        'distance',
        'vlan',
        'bandwidth_profile',
        'download_profile',
        'upload_profile',
        'connection_mode',
        'wan_mode',
        'catv_enabled',
        'voip_enabled',
        'tr069_enabled',
        'los_alarm',
        'dying_gasp',
        'admin_status',
        'admin_source',
        'removal_pending',
        'removal_reason',
        'removed_subscriber_name',
        'removal_requested_at',
        'removal_attempts',
        'removal_last_error',
        'status',
        'oper_status',
        'last_online_at',
        'last_offline_at',
        'offline_reason',
        'eth_ports_json',
        'mac_table_json',
        'line_errors_json',
        'mgmt_ip',
        'authorized_at',
        'subscriber_id',
        'zone_id',
        'odb_id',
        'odb_port',
        'onu_type_id',
        'onu_model',
        'pon_type',
        'name',
        'address_note',
        'ont_id',
    ];

    protected $casts = [
        'los_alarm' => 'boolean',
        'dying_gasp' => 'boolean',
        'catv_enabled' => 'boolean',
        'voip_enabled' => 'boolean',
        'tr069_enabled' => 'boolean',
        'last_online_at' => 'datetime',
        'last_offline_at' => 'datetime',
        'authorized_at' => 'datetime',
        'removal_pending' => 'boolean',
        'removal_requested_at' => 'datetime',
        'eth_ports_json' => 'array',
        'mac_table_json' => 'array',
        'line_errors_json' => 'array',
    ];

    public function olt()
    {
        return $this->belongsTo(Olt::class);
    }

    public function subscriber()
    {
        return $this->belongsTo(Subscriber::class);
    }

    public function zone()
    {
        return $this->belongsTo(OltZone::class, 'zone_id');
    }

    public function odb()
    {
        return $this->belongsTo(OltOdb::class, 'odb_id');
    }

    public function onuType()
    {
        return $this->belongsTo(OltOnuType::class, 'onu_type_id');
    }

    public function signalLogs()
    {
        return $this->hasMany(OltOnuSignalLog::class, 'onu_id')->orderBy('recorded_at');
    }

    /**
     * Extract numeric Rx optical power in dBm, or null when unavailable.
     */
    public function rxDbm(): ?float
    {
        $raw = $this->rx_power ?: $this->signal_strength;
        if (!$raw || strtoupper(trim((string) $raw)) === 'N/A') {
            return null;
        }
        if (preg_match('/(-?\d+(?:\.\d+)?)/', (string) $raw, $m)) {
            return (float) $m[1];
        }
        return null;
    }

    /**
     * Classify SmartOLT optical health tier: good, warning, critical, or unknown.
     */
    public function signalHealth(): string
    {
        $rx = $this->rxDbm();
        if ($rx === null) {
            return 'unknown';
        }
        if ($rx >= -25.0 && $rx <= -8.0) {
            return 'good';
        }
        if ($rx >= -27.5) {
            return 'warning';
        }
        return 'critical';
    }
}
