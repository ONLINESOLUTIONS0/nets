<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'full_name')) {
                    $table->string('full_name', 120)->nullable()->after('username');
                }
                if (!Schema::hasColumn('users', 'phone')) {
                    $table->string('phone', 40)->nullable()->after('full_name');
                }
                if (!Schema::hasColumn('users', 'employee_code')) {
                    $table->string('employee_code', 40)->nullable()->after('phone');
                }
                if (!Schema::hasColumn('users', 'is_active')) {
                    $table->boolean('is_active')->default(true)->after('is_admin');
                }
            });
        }

        if (!Schema::hasTable('olt_zone_user')) {
            Schema::create('olt_zone_user', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id')->index();
                $table->unsignedBigInteger('olt_zone_id')->index();
                $table->boolean('is_primary')->default(false);
                $table->timestamps();
                $table->unique(['user_id', 'olt_zone_id'], 'olt_zone_user_unique');
            });
        }

        if (Schema::hasTable('olts')) {
            Schema::table('olts', function (Blueprint $table) {
                if (!Schema::hasColumn('olts', 'zone_id')) {
                    $table->unsignedBigInteger('zone_id')->nullable()->after('id')->index();
                }
            });

            if (Schema::hasTable('olt_zones')) {
                $zones = DB::table('olt_zones')->orderBy('id')->get();
                $defaultZone = $zones->first();
                if ($defaultZone) {
                    $unassignedOlts = DB::table('olts')->whereNull('zone_id')->get();
                    foreach ($unassignedOlts as $olt) {
                        $matched = $zones->first(function ($zone) use ($olt) {
                            $haystack = strtolower(($olt->name ?? '') . ' ' . ($olt->hostname ?? ''));
                            $needle = strtolower(trim((string) ($zone->city ?? $zone->name ?? '')));
                            return $needle !== '' && str_contains($haystack, $needle);
                        });
                        DB::table('olts')
                            ->where('id', $olt->id)
                            ->update(['zone_id' => $matched ? $matched->id : $defaultZone->id]);
                    }
                }
            }
        }

        if (Schema::hasTable('devices')) {
            Schema::table('devices', function (Blueprint $table) {
                if (!Schema::hasColumn('devices', 'zone_id')) {
                    $table->unsignedBigInteger('zone_id')->nullable()->after('id')->index();
                }
                if (!Schema::hasColumn('devices', 'ssid')) {
                    $table->string('ssid', 100)->nullable()->after('location');
                }
                if (!Schema::hasColumn('devices', 'frequency')) {
                    $table->string('frequency', 40)->nullable()->after('ssid');
                }
            });
        }

        if (Schema::hasTable('subscribers')) {
            Schema::table('subscribers', function (Blueprint $table) {
                if (!Schema::hasColumn('subscribers', 'zone_id')) {
                    $table->unsignedBigInteger('zone_id')->nullable()->after('area')->index();
                }
                if (!Schema::hasColumn('subscribers', 'assigned_engineer_id')) {
                    $table->unsignedBigInteger('assigned_engineer_id')->nullable()->after('zone_id')->index();
                }
                if (!Schema::hasColumn('subscribers', 'installed_by')) {
                    $table->unsignedBigInteger('installed_by')->nullable()->after('assigned_engineer_id');
                }
                if (!Schema::hasColumn('subscribers', 'wireless_ap_id')) {
                    $table->unsignedBigInteger('wireless_ap_id')->nullable()->after('connection_type')->index();
                }
                if (!Schema::hasColumn('subscribers', 'wireless_cpe_mac')) {
                    $table->string('wireless_cpe_mac', 64)->nullable()->after('wireless_ap_id');
                }
                if (!Schema::hasColumn('subscribers', 'wireless_cpe_ip')) {
                    $table->string('wireless_cpe_ip', 64)->nullable()->after('wireless_cpe_mac');
                }
                if (!Schema::hasColumn('subscribers', 'wireless_signal')) {
                    $table->string('wireless_signal', 40)->nullable()->after('wireless_cpe_ip');
                }
                if (!Schema::hasColumn('subscribers', 'installation_notes')) {
                    $table->text('installation_notes')->nullable()->after('notes');
                }
                if (!Schema::hasColumn('subscribers', 'happy_code')) {
                    $table->string('happy_code', 12)->nullable()->after('installation_notes');
                }
                if (!Schema::hasColumn('subscribers', 'kyc_submitted_at')) {
                    $table->timestamp('kyc_submitted_at')->nullable()->after('created_at');
                }
                if (!Schema::hasColumn('subscribers', 'installed_at')) {
                    $table->timestamp('installed_at')->nullable()->after('kyc_submitted_at');
                }
            });
        }

        if (Schema::hasTable('tickets')) {
            Schema::table('tickets', function (Blueprint $table) {
                if (!Schema::hasColumn('tickets', 'assigned_to')) {
                    $table->unsignedBigInteger('assigned_to')->nullable()->after('subscriber_id')->index();
                }
                if (!Schema::hasColumn('tickets', 'zone_id')) {
                    $table->unsignedBigInteger('zone_id')->nullable()->after('assigned_to')->index();
                }
                if (!Schema::hasColumn('tickets', 'category')) {
                    $table->string('category', 40)->default('complaint')->after('subject');
                }
                if (!Schema::hasColumn('tickets', 'happy_code')) {
                    $table->string('happy_code', 12)->nullable()->after('priority');
                }
                if (!Schema::hasColumn('tickets', 'opm_dbm')) {
                    $table->decimal('opm_dbm', 6, 2)->nullable()->after('happy_code');
                }
                if (!Schema::hasColumn('tickets', 'proof_photo')) {
                    $table->string('proof_photo', 255)->nullable()->after('opm_dbm');
                }
                if (!Schema::hasColumn('tickets', 'closure_notes')) {
                    $table->text('closure_notes')->nullable()->after('proof_photo');
                }
                if (!Schema::hasColumn('tickets', 'started_at')) {
                    $table->timestamp('started_at')->nullable()->after('closure_notes');
                }
                if (!Schema::hasColumn('tickets', 'closed_at')) {
                    $table->timestamp('closed_at')->nullable()->after('started_at');
                }
            });
        }

        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $table) {
                if (!Schema::hasColumn('payments', 'collected_by')) {
                    $table->unsignedBigInteger('collected_by')->nullable()->after('subscriber_id')->index();
                }
                if (!Schema::hasColumn('payments', 'gateway')) {
                    $table->string('gateway', 40)->nullable()->after('payment_method');
                }
                if (!Schema::hasColumn('payments', 'gateway_order_id')) {
                    $table->string('gateway_order_id', 120)->nullable()->after('gateway')->index();
                }
                if (!Schema::hasColumn('payments', 'gateway_payment_id')) {
                    $table->string('gateway_payment_id', 120)->nullable()->after('gateway_order_id');
                }
                if (!Schema::hasColumn('payments', 'settlement_status')) {
                    $table->string('settlement_status', 40)->nullable()->after('gateway_payment_id');
                }
            });
        }

        if (Schema::hasTable('roles')) {
            $now = now();
            $defaultRoles = [
                'Field Engineer' => [
                    'view_subscribers',
                    'add_subscribers',
                    'edit_subscribers',
                    'manage_customer_kyc',
                    'renew_subscribers',
                    'sync_mikrotik_subscribers',
                    'view_devices',
                    'manage_devices',
                    'manage_acs_devices',
                    'manage_olts',
                    'support_tickets',
                ],
                'Collection Agent' => [
                    'view_subscribers',
                    'renew_subscribers',
                    'manage_billing',
                ],
            ];

            foreach ($defaultRoles as $roleName => $permissions) {
                $exists = DB::table('roles')->where('role_name', $roleName)->exists();
                if (!$exists) {
                    DB::table('roles')->insert([
                        'role_name' => $roleName,
                        'permissions' => json_encode($permissions),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $table) {
                foreach (['collected_by', 'gateway', 'gateway_order_id', 'gateway_payment_id', 'settlement_status'] as $col) {
                    if (Schema::hasColumn('payments', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('tickets')) {
            Schema::table('tickets', function (Blueprint $table) {
                foreach (['assigned_to', 'zone_id', 'category', 'happy_code', 'opm_dbm', 'proof_photo', 'closure_notes', 'started_at', 'closed_at'] as $col) {
                    if (Schema::hasColumn('tickets', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('subscribers')) {
            Schema::table('subscribers', function (Blueprint $table) {
                foreach ([
                    'zone_id', 'assigned_engineer_id', 'installed_by',
                    'wireless_ap_id', 'wireless_cpe_mac', 'wireless_cpe_ip', 'wireless_signal',
                    'installation_notes', 'happy_code', 'kyc_submitted_at', 'installed_at',
                ] as $col) {
                    if (Schema::hasColumn('subscribers', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('devices')) {
            Schema::table('devices', function (Blueprint $table) {
                foreach (['zone_id', 'ssid', 'frequency'] as $col) {
                    if (Schema::hasColumn('devices', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('olts') && Schema::hasColumn('olts', 'zone_id')) {
            Schema::table('olts', function (Blueprint $table) {
                $table->dropColumn('zone_id');
            });
        }

        Schema::dropIfExists('olt_zone_user');

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                foreach (['full_name', 'phone', 'employee_code', 'is_active'] as $col) {
                    if (Schema::hasColumn('users', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
