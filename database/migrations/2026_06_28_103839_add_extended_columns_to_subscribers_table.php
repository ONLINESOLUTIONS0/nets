<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscribers', function (Blueprint $table) {
            $table->string('full_name')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('national_id')->nullable();
            $table->string('package')->default('Basic');
            $table->foreignId('acs_device_id')->nullable()->constrained('acs_devices')->nullOnDelete();
            $table->text('notes')->nullable();
            $table->foreignId('plan_id')->nullable()->constrained('plans')->nullOnDelete();
            $table->string('pppoe_username')->nullable();
            $table->string('pppoe_password')->nullable();
            $table->string('connection_type')->default('PPPoE');
            $table->string('static_ip')->nullable();
            $table->string('mac_address')->nullable();
            $table->string('mikrotik_profile')->nullable();
            $table->string('mikrotik_queue')->nullable();
            $table->string('installation_date')->nullable();
            $table->string('expiry_date')->nullable();
            $table->decimal('monthly_price', 10, 2)->default(0);
            $table->integer('due_day')->default(1);
            $table->decimal('balance', 10, 2)->default(0);
            $table->string('area')->nullable();
            $table->string('building')->nullable();
            $table->integer('mikrotik_id')->nullable();
            $table->string('isp_route')->default('Auto');
            $table->string('public_ip')->nullable();
            $table->string('nat_out_interface')->nullable();
            $table->string('fathers_name')->nullable();
            $table->string('district')->nullable();
            $table->string('state')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('subscribers', function (Blueprint $table) {
            $table->dropColumn([
                'full_name', 'phone', 'email', 'address', 'national_id', 'package', 'acs_device_id', 'notes',
                'plan_id', 'pppoe_username', 'pppoe_password', 'connection_type', 'static_ip', 'mac_address',
                'mikrotik_profile', 'mikrotik_queue', 'installation_date', 'expiry_date', 'monthly_price',
                'due_day', 'balance', 'area', 'building', 'mikrotik_id', 'isp_route', 'public_ip',
                'nat_out_interface', 'fathers_name', 'district', 'state', 'user_id'
            ]);
        });
    }
};
