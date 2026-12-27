<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('olt_odbs', function (Blueprint $table) {
            if (!Schema::hasColumn('olt_odbs', 'parent_port')) {
                // Output port (1..N) of the upstream Primary splitter feeding this FAT box via F2 fiber
                $table->unsignedTinyInteger('parent_port')->nullable()->after('parent_id');
            }
            if (!Schema::hasColumn('olt_odbs', 'feeder_cable')) {
                // Optional F1/F2 cable & core identifier (e.g. "F2-12F / Blue Core 3")
                $table->string('feeder_cable', 80)->nullable()->after('parent_port');
            }
            if (!Schema::hasColumn('olt_odbs', 'port_meta')) {
                // Per-port metadata keyed by 1-based port number: {"3":{"state":"reserved|faulty|free","note":"..."}}
                $table->json('port_meta')->nullable()->after('port_labels');
            }
        });
    }

    public function down(): void
    {
        Schema::table('olt_odbs', function (Blueprint $table) {
            foreach (['parent_port', 'feeder_cable', 'port_meta'] as $col) {
                if (Schema::hasColumn('olt_odbs', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
