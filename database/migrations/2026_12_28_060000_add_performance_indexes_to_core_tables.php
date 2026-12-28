<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        $hasIndex = function (string $table, string $indexName) use ($driver): bool {
            try {
                if ($driver === 'mysql') {
                    return count(DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName])) > 0;
                }
                if ($driver === 'sqlite') {
                    $rows = DB::select("PRAGMA index_list('{$table}')");
                    foreach ($rows as $r) {
                        if (($r->name ?? '') === $indexName) {
                            return true;
                        }
                    }
                    return false;
                }
            } catch (\Throwable $e) {
                return false;
            }
            return false;
        };

        if (Schema::hasTable('subscriber_sessions')) {
            Schema::table('subscriber_sessions', function (Blueprint $table) use ($hasIndex) {
                if (Schema::hasColumn('subscriber_sessions', 'subscriber_id')
                    && Schema::hasColumn('subscriber_sessions', 'end_time')
                    && !$hasIndex('subscriber_sessions', 'idx_sub_sessions_sub_end')) {
                    $table->index(['subscriber_id', 'end_time'], 'idx_sub_sessions_sub_end');
                }
                if (Schema::hasColumn('subscriber_sessions', 'subscriber_id')
                    && Schema::hasColumn('subscriber_sessions', 'start_time')
                    && !$hasIndex('subscriber_sessions', 'idx_sub_sessions_sub_start')) {
                    $table->index(['subscriber_id', 'start_time'], 'idx_sub_sessions_sub_start');
                }
                if (Schema::hasColumn('subscriber_sessions', 'end_time')
                    && !$hasIndex('subscriber_sessions', 'idx_sub_sessions_end_time')) {
                    $table->index('end_time', 'idx_sub_sessions_end_time');
                }
            });
        }

        if (Schema::hasTable('acs_parameters')
            && Schema::hasColumn('acs_parameters', 'device_id')
            && Schema::hasColumn('acs_parameters', 'parameter')
            && !$hasIndex('acs_parameters', 'idx_acs_params_dev_param')) {
            if ($driver === 'mysql') {
                DB::statement('CREATE INDEX idx_acs_params_dev_param ON acs_parameters (device_id, parameter(191))');
            } else {
                Schema::table('acs_parameters', function (Blueprint $table) {
                    $table->index(['device_id', 'parameter'], 'idx_acs_params_dev_param');
                });
            }
        }

        if (Schema::hasTable('acs_tasks')
            && Schema::hasColumn('acs_tasks', 'device_id')
            && Schema::hasColumn('acs_tasks', 'status')
            && !$hasIndex('acs_tasks', 'idx_acs_tasks_dev_status')) {
            Schema::table('acs_tasks', function (Blueprint $table) {
                $table->index(['device_id', 'status'], 'idx_acs_tasks_dev_status');
            });
        }

        if (Schema::hasTable('acs_logs')
            && Schema::hasColumn('acs_logs', 'device_id')
            && Schema::hasColumn('acs_logs', 'created_at')
            && !$hasIndex('acs_logs', 'idx_acs_logs_dev_created')) {
            Schema::table('acs_logs', function (Blueprint $table) {
                $table->index(['device_id', 'created_at'], 'idx_acs_logs_dev_created');
            });
        }
    }

    public function down(): void
    {
        // Non-destructive performance indexes
    }
};
