<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // For acs_parameters table
        Schema::table('acs_parameters', function (Blueprint $table) {
            $table->unsignedBigInteger('device_id')->nullable();
            $table->string('parameter', 500)->nullable();
            $table->text('value')->nullable();
        });

        // For acs_tasks (task_queue) table
        Schema::table('acs_tasks', function (Blueprint $table) {
            $table->unsignedBigInteger('device_id')->nullable();
            $table->string('command')->nullable();
            $table->string('parameter', 500)->nullable();
            $table->text('value')->nullable();
            $table->string('status')->default('pending');
        });

        // For acs_logs table
        Schema::table('acs_logs', function (Blueprint $table) {
            $table->unsignedBigInteger('device_id')->nullable();
            $table->text('request')->nullable();
            $table->text('response')->nullable();
            $table->timestamp('date')->nullable();
        });

        // Create firmwares table
        if (!Schema::hasTable('firmwares')) {
            Schema::create('firmwares', function (Blueprint $table) {
                $table->id();
                $table->string('vendor')->nullable();
                $table->string('model')->nullable();
                $table->string('version')->nullable();
                $table->string('filename')->nullable();
                $table->string('url')->nullable();
                $table->string('md5')->nullable();
                $table->text('logs')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('acs_parameters', function (Blueprint $table) {
            $table->dropColumn(['device_id', 'parameter', 'value']);
        });

        Schema::table('acs_tasks', function (Blueprint $table) {
            $table->dropColumn(['device_id', 'command', 'parameter', 'value', 'status']);
        });

        Schema::table('acs_logs', function (Blueprint $table) {
            $table->dropColumn(['device_id', 'request', 'response', 'date']);
        });

        Schema::dropIfExists('firmwares');
    }
};
