<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('olt_zones')) {
            Schema::create('olt_zones', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('code')->nullable();
                $table->string('city')->nullable();
                $table->integer('default_vlan')->nullable();
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('olt_odbs')) {
            Schema::create('olt_odbs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('zone_id')->nullable()->constrained('olt_zones')->nullOnDelete();
                $table->foreignId('olt_id')->nullable()->constrained('olts')->nullOnDelete();
                $table->foreignId('pon_port_id')->nullable()->constrained('olt_ports')->nullOnDelete();
                $table->string('name');
                $table->string('splitter_type')->default('1:16');
                $table->integer('total_ports')->default(16);
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->string('location_notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('olt_onu_types')) {
            Schema::create('olt_onu_types', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('vendor')->default('Generic');
                $table->string('pon_type')->default('GPON');
                $table->integer('ethernet_ports')->default(4);
                $table->integer('wifi_ssids')->default(2);
                $table->integer('voip_ports')->default(1);
                $table->boolean('has_catv')->default(false);
                $table->string('capability')->default('Bridge/Route');
                $table->string('default_profile_hint')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('olt_tcont_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('olt_tcont_profiles', 'name')) {
                $table->string('name')->after('id');
                $table->string('direction')->default('both')->after('name');
                $table->string('traffic_type')->default('internet')->after('direction');
                $table->string('pon_type')->default('any')->after('traffic_type');
                $table->string('olt_profile_name')->nullable()->after('pon_type');
                $table->integer('cir_kbps')->default(0)->after('olt_profile_name');
                $table->integer('air_kbps')->default(0)->after('cir_kbps');
                $table->integer('eir_kbps')->default(51200)->after('air_kbps');
                $table->integer('tcont_type')->default(4)->after('eir_kbps');
                $table->boolean('is_default')->default(false)->after('tcont_type');
            }
        });

        Schema::table('olt_vlan_profiles', function (Blueprint $table) {
            if (!Schema::hasColumn('olt_vlan_profiles', 'vlan_id')) {
                $table->foreignId('olt_id')->nullable()->after('id')->constrained('olts')->nullOnDelete();
                $table->integer('vlan_id')->after('olt_id');
                $table->string('name')->after('vlan_id');
                $table->string('service_type')->default('internet')->after('name');
                $table->integer('svlan')->nullable()->after('service_type');
                $table->boolean('dhcp_snooping')->default(true)->after('svlan');
                $table->boolean('igmp_snooping')->default(false)->after('dhcp_snooping');
                $table->boolean('is_default')->default(false)->after('igmp_snooping');
            }
        });

        Schema::table('olts', function (Blueprint $table) {
            if (!Schema::hasColumn('olts', 'telnet_port')) {
                $table->integer('telnet_port')->default(23)->after('port');
                $table->string('protocol')->default('auto')->after('telnet_port');
                $table->string('snmp_write_community')->nullable()->after('snmp_read_community');
                $table->string('snmp_version')->default('2c')->after('snmp_write_community');
                $table->integer('snmp_port')->default(161)->after('snmp_version');
                $table->boolean('iptv_enabled')->default(false)->after('snmp_port');
                $table->string('tr069_profile')->nullable()->after('iptv_enabled');
                $table->string('vpn_tunnel_ip')->nullable()->after('tr069_profile');
                $table->string('cpu_usage')->nullable()->after('uptime');
                $table->string('memory_usage')->nullable()->after('cpu_usage');
                $table->string('temperature')->nullable()->after('memory_usage');
                $table->string('hostname')->nullable()->after('temperature');
                $table->string('sw_version')->nullable()->after('hostname');
                $table->timestamp('last_polled_at')->nullable()->after('sw_version');
                $table->string('last_poll_status')->nullable()->after('last_polled_at');
                $table->text('last_poll_error')->nullable()->after('last_poll_status');
            }
        });

        Schema::table('olt_ports', function (Blueprint $table) {
            if (!Schema::hasColumn('olt_ports', 'admin_status')) {
                $table->string('admin_status')->default('enabled')->after('status');
                $table->string('description')->nullable()->after('admin_status');
                $table->string('pon_type')->default('GPON')->after('description');
                $table->integer('default_vlan')->nullable()->after('pon_type');
                $table->boolean('autofind_enabled')->default(true)->after('default_vlan');
                $table->decimal('min_rx_threshold', 5, 2)->default(-27.00)->after('autofind_enabled');
                $table->foreignId('zone_id')->nullable()->after('min_rx_threshold')->constrained('olt_zones')->nullOnDelete();
                $table->integer('offline_onus')->default(0)->after('authorized_onus');
            }
        });

        Schema::table('olt_discovered_onus', function (Blueprint $table) {
            if (!Schema::hasColumn('olt_discovered_onus', 'zone_id')) {
                $table->foreignId('zone_id')->nullable()->after('subscriber_id')->constrained('olt_zones')->nullOnDelete();
                $table->foreignId('odb_id')->nullable()->after('zone_id')->constrained('olt_odbs')->nullOnDelete();
                $table->integer('odb_port')->nullable()->after('odb_id');
                $table->foreignId('onu_type_id')->nullable()->after('odb_port')->constrained('olt_onu_types')->nullOnDelete();
                $table->string('onu_model')->nullable()->after('onu_type_id');
                $table->string('pon_type')->default('GPON')->after('onu_model');
                $table->string('name')->nullable()->after('pon_type');
                $table->string('address_note')->nullable()->after('name');
                $table->string('wan_mode')->default('pppoe')->after('connection_mode');
                $table->string('download_profile')->nullable()->after('bandwidth_profile');
                $table->string('upload_profile')->nullable()->after('download_profile');
                $table->boolean('catv_enabled')->default(false)->after('upload_profile');
                $table->boolean('voip_enabled')->default(false)->after('catv_enabled');
                $table->boolean('tr069_enabled')->default(true)->after('voip_enabled');
                $table->string('oper_status')->default('online')->after('status');
                $table->timestamp('last_online_at')->nullable()->after('oper_status');
                $table->timestamp('last_offline_at')->nullable()->after('last_online_at');
                $table->string('offline_reason')->nullable()->after('last_offline_at');
                $table->json('eth_ports_json')->nullable()->after('offline_reason');
                $table->json('mac_table_json')->nullable()->after('eth_ports_json');
                $table->json('line_errors_json')->nullable()->after('mac_table_json');
                $table->string('mgmt_ip')->nullable()->after('line_errors_json');
                $table->timestamp('authorized_at')->nullable()->after('mgmt_ip');
            }
        });

        if (!Schema::hasTable('olt_onu_signal_logs')) {
            Schema::create('olt_onu_signal_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('olt_id')->constrained('olts')->cascadeOnDelete();
                $table->foreignId('onu_id')->constrained('olt_discovered_onus')->cascadeOnDelete();
                $table->decimal('rx_power', 6, 2)->nullable();
                $table->decimal('tx_power', 6, 2)->nullable();
                $table->decimal('olt_rx_power', 6, 2)->nullable();
                $table->decimal('temperature', 6, 2)->nullable();
                $table->string('oper_status')->default('online');
                $table->timestamp('recorded_at')->index();
            });
        }

        if (!Schema::hasTable('olt_backups')) {
            Schema::create('olt_backups', function (Blueprint $table) {
                $table->id();
                $table->foreignId('olt_id')->constrained('olts')->cascadeOnDelete();
                $table->string('filename');
                $table->integer('size_bytes')->default(0);
                $table->longText('content');
                $table->string('backup_type')->default('manual');
                $table->string('notes')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('olt_auth_presets')) {
            Schema::create('olt_auth_presets', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->foreignId('olt_id')->nullable()->constrained('olts')->nullOnDelete();
                $table->string('pon_port_pattern')->nullable();
                $table->string('vendor_prefix')->nullable();
                $table->foreignId('onu_type_id')->nullable()->constrained('olt_onu_types')->nullOnDelete();
                $table->foreignId('zone_id')->nullable()->constrained('olt_zones')->nullOnDelete();
                $table->string('connection_mode')->default('Route');
                $table->string('wan_mode')->default('pppoe');
                $table->integer('vlan_id')->default(100);
                $table->string('download_profile')->default('50M');
                $table->string('upload_profile')->default('50M');
                $table->boolean('tr069_enabled')->default(true);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        $this->seedDefaultsAndBackfill();
    }

    private function seedDefaultsAndBackfill(): void
    {
        $now = now();

        if (DB::table('olt_zones')->count() === 0) {
            DB::table('olt_zones')->insert([
                ['name' => 'Pulwama Core', 'code' => 'PUL-01', 'city' => 'Pulwama', 'default_vlan' => 4002, 'description' => 'Primary GPON coverage zone', 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'Main Town', 'code' => 'TWN-01', 'city' => 'Pulwama', 'default_vlan' => 100, 'description' => 'Commercial & FTTH town distribution', 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        if (DB::table('olt_onu_types')->count() === 0) {
            DB::table('olt_onu_types')->insert([
                ['name' => 'Nokia G-140W-F', 'vendor' => 'Nokia', 'pon_type' => 'GPON', 'ethernet_ports' => 4, 'wifi_ssids' => 2, 'voip_ports' => 1, 'has_catv' => false, 'capability' => 'Bridge/Route', 'default_profile_hint' => 'ALCL', 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'Nokia G-2425G-A', 'vendor' => 'Nokia', 'pon_type' => 'GPON', 'ethernet_ports' => 4, 'wifi_ssids' => 2, 'voip_ports' => 2, 'has_catv' => false, 'capability' => 'Bridge/Route', 'default_profile_hint' => 'ALCL', 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'Huawei HG8546M', 'vendor' => 'Huawei', 'pon_type' => 'GPON', 'ethernet_ports' => 4, 'wifi_ssids' => 1, 'voip_ports' => 1, 'has_catv' => false, 'capability' => 'Bridge/Route', 'default_profile_hint' => 'HWTC', 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'ZTE F670L Dual-Band', 'vendor' => 'ZTE', 'pon_type' => 'GPON', 'ethernet_ports' => 4, 'wifi_ssids' => 2, 'voip_ports' => 1, 'has_catv' => false, 'capability' => 'Bridge/Route', 'default_profile_hint' => 'ZXHN', 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'ZTE F601 Bridge', 'vendor' => 'ZTE', 'pon_type' => 'GPON', 'ethernet_ports' => 1, 'wifi_ssids' => 0, 'voip_ports' => 0, 'has_catv' => false, 'capability' => 'Bridge', 'default_profile_hint' => 'ZXHN', 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'Syrotech SY-GPON-1110', 'vendor' => 'Syrotech', 'pon_type' => 'GPON', 'ethernet_ports' => 1, 'wifi_ssids' => 0, 'voip_ports' => 0, 'has_catv' => false, 'capability' => 'Bridge/Route', 'default_profile_hint' => 'SYRO', 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'VSOL V2802RW', 'vendor' => 'VSOL', 'pon_type' => 'GPON', 'ethernet_ports' => 2, 'wifi_ssids' => 1, 'voip_ports' => 0, 'has_catv' => false, 'capability' => 'Bridge/Route', 'default_profile_hint' => 'VSOL', 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'Optilink OP-XONT-71110', 'vendor' => 'Optilink', 'pon_type' => 'GPON', 'ethernet_ports' => 1, 'wifi_ssids' => 0, 'voip_ports' => 0, 'has_catv' => false, 'capability' => 'Bridge/Route', 'default_profile_hint' => 'OPTI', 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        if (DB::table('olt_tcont_profiles')->count() === 0) {
            $speeds = [
                ['name' => '10M', 'kbps' => 10240, 'default' => false],
                ['name' => '25M', 'kbps' => 25600, 'default' => false],
                ['name' => '50M', 'kbps' => 51200, 'default' => true],
                ['name' => '100M', 'kbps' => 102400, 'default' => false],
                ['name' => '200M', 'kbps' => 204800, 'default' => false],
                ['name' => '300M', 'kbps' => 307200, 'default' => false],
                ['name' => '500M', 'kbps' => 512000, 'default' => false],
                ['name' => '1G', 'kbps' => 1024000, 'default' => false],
            ];
            foreach ($speeds as $s) {
                DB::table('olt_tcont_profiles')->insert([
                    'name' => $s['name'],
                    'direction' => 'both',
                    'traffic_type' => 'internet',
                    'pon_type' => 'any',
                    'olt_profile_name' => 'HSI_' . $s['name'],
                    'cir_kbps' => 1024,
                    'air_kbps' => (int) ($s['kbps'] * 0.25),
                    'eir_kbps' => $s['kbps'],
                    'tcont_type' => 4,
                    'is_default' => $s['default'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        if (DB::table('olt_vlan_profiles')->count() === 0) {
            DB::table('olt_vlan_profiles')->insert([
                ['olt_id' => null, 'vlan_id' => 4002, 'name' => 'FTTH-PPPoE-Main', 'service_type' => 'internet', 'svlan' => null, 'dhcp_snooping' => true, 'igmp_snooping' => false, 'is_default' => true, 'created_at' => $now, 'updated_at' => $now],
                ['olt_id' => null, 'vlan_id' => 100, 'name' => 'Default-Internet', 'service_type' => 'internet', 'svlan' => null, 'dhcp_snooping' => true, 'igmp_snooping' => false, 'is_default' => false, 'created_at' => $now, 'updated_at' => $now],
                ['olt_id' => null, 'vlan_id' => 200, 'name' => 'TR069-Management', 'service_type' => 'management', 'svlan' => null, 'dhcp_snooping' => false, 'igmp_snooping' => false, 'is_default' => false, 'created_at' => $now, 'updated_at' => $now],
                ['olt_id' => null, 'vlan_id' => 300, 'name' => 'IPTV-Multicast', 'service_type' => 'iptv', 'svlan' => null, 'dhcp_snooping' => false, 'igmp_snooping' => true, 'is_default' => false, 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        $defaultZoneId = DB::table('olt_zones')->value('id');
        $onuTypes = DB::table('olt_onu_types')->get();

        // Backfill existing ONUs so SmartOLT metrics and filters work immediately
        $onus = DB::table('olt_discovered_onus')->get();
        foreach ($onus as $onu) {
            $operStatus = 'online';
            $offlineReason = null;
            if (($onu->admin_status ?? 'enabled') === 'disabled') {
                $operStatus = 'disabled';
                $offlineReason = 'Administratively disabled';
            } elseif ($onu->dying_gasp) {
                $operStatus = 'power_fail';
                $offlineReason = 'Dying gasp (power failure)';
            } elseif ($onu->los_alarm || empty($onu->rx_power) || $onu->rx_power === 'N/A') {
                $operStatus = 'los';
                $offlineReason = 'Loss of Signal (LOS)';
            }

            $matchedType = $onuTypes->first(function ($t) use ($onu) {
                return $t->default_profile_hint && str_starts_with(strtoupper((string) $onu->serial_number), $t->default_profile_hint);
            });

            $profile = $onu->bandwidth_profile ?: '50M';

            DB::table('olt_discovered_onus')->where('id', $onu->id)->update([
                'zone_id' => $onu->zone_id ?? $defaultZoneId,
                'onu_type_id' => $onu->onu_type_id ?? ($matchedType->id ?? null),
                'onu_model' => $onu->onu_model ?? ($matchedType->name ?? ($onu->vendor . ' GPON ONT')),
                'download_profile' => $onu->download_profile ?? $profile,
                'upload_profile' => $onu->upload_profile ?? $profile,
                'oper_status' => $operStatus,
                'offline_reason' => $offlineReason,
                'last_online_at' => $operStatus === 'online' ? ($onu->updated_at ?? $now) : $onu->last_online_at,
                'last_offline_at' => $operStatus !== 'online' ? ($onu->updated_at ?? $now) : $onu->last_offline_at,
                'authorized_at' => ($onu->status === 'authorized' && !$onu->authorized_at) ? ($onu->created_at ?? $now) : $onu->authorized_at,
            ]);

            if ($onu->status === 'authorized' && DB::table('olt_onu_signal_logs')->where('onu_id', $onu->id)->count() === 0) {
                $rx = $this->parseDbm($onu->rx_power ?? $onu->signal_strength);
                $tx = $this->parseDbm($onu->tx_power ?? null);
                $oltRx = $this->parseDbm($onu->olt_rx_power ?? null);
                $temp = $this->parseDbm($onu->ont_temperature ?? null);
                DB::table('olt_onu_signal_logs')->insert([
                    'olt_id' => $onu->olt_id,
                    'onu_id' => $onu->id,
                    'rx_power' => $rx,
                    'tx_power' => $tx,
                    'olt_rx_power' => $oltRx,
                    'temperature' => $temp,
                    'oper_status' => $operStatus,
                    'recorded_at' => $onu->updated_at ?? $now,
                ]);
            }
        }
    }

    private function parseDbm(?string $raw): ?float
    {
        if (!$raw || strtoupper(trim($raw)) === 'N/A') {
            return null;
        }
        if (preg_match('/(-?\d+(?:\.\d+)?)/', $raw, $m)) {
            return (float) $m[1];
        }
        return null;
    }

    public function down(): void
    {
        Schema::dropIfExists('olt_auth_presets');
        Schema::dropIfExists('olt_backups');
        Schema::dropIfExists('olt_onu_signal_logs');
        Schema::dropIfExists('olt_odbs');
        Schema::dropIfExists('olt_onu_types');
        Schema::dropIfExists('olt_zones');
    }
};
