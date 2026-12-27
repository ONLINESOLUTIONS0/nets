<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('olt_odbs', function (Blueprint $table) {
            if (!Schema::hasColumn('olt_odbs', 'splitter_role')) {
                // primary = first-level splitter right after the PON port; fat = splitter inside a FAT box fed by a primary
                $table->string('splitter_role', 12)->default('fat')->after('splitter_type');
                $table->foreignId('parent_id')->nullable()->after('splitter_role')->constrained('olt_odbs')->nullOnDelete();
                // custom names for the splitter's output ports: {"1":"Tasleem house","2":"Mosque lane", ...}
                $table->json('port_labels')->nullable()->after('parent_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('olt_odbs', function (Blueprint $table) {
            if (Schema::hasColumn('olt_odbs', 'parent_id')) {
                $table->dropConstrainedForeignId('parent_id');
            }
            foreach (['splitter_role', 'port_labels'] as $c) {
                if (Schema::hasColumn('olt_odbs', $c)) {
                    $table->dropColumn($c);
                }
            }
        });
    }
};
