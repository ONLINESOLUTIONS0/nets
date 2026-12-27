<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'designation')) {
                    $table->string('designation', 100)->nullable()->after('role');
                }
                if (!Schema::hasColumn('users', 'department')) {
                    $table->string('department', 100)->nullable()->after('designation');
                }
                if (!Schema::hasColumn('users', 'joining_date')) {
                    $table->date('joining_date')->nullable()->after('department');
                }
                if (!Schema::hasColumn('users', 'base_salary')) {
                    $table->decimal('base_salary', 10, 2)->nullable()->after('joining_date');
                }
                if (!Schema::hasColumn('users', 'duty_status')) {
                    $table->string('duty_status', 24)->default('off_duty')->after('base_salary');
                }
                if (!Schema::hasColumn('users', 'last_latitude')) {
                    $table->decimal('last_latitude', 10, 7)->nullable()->after('duty_status');
                }
                if (!Schema::hasColumn('users', 'last_longitude')) {
                    $table->decimal('last_longitude', 10, 7)->nullable()->after('last_latitude');
                }
                if (!Schema::hasColumn('users', 'last_gps_accuracy_m')) {
                    $table->decimal('last_gps_accuracy_m', 8, 2)->nullable()->after('last_longitude');
                }
                if (!Schema::hasColumn('users', 'last_location_at')) {
                    $table->timestamp('last_location_at')->nullable()->after('last_gps_accuracy_m');
                }
                if (!Schema::hasColumn('users', 'last_location_note')) {
                    $table->string('last_location_note', 255)->nullable()->after('last_location_at');
                }
            });
        }

        if (!Schema::hasTable('hr_attendances')) {
            Schema::create('hr_attendances', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->date('work_date')->index();
                $table->string('status', 24)->default('present'); // present, half_day, absent, on_leave
                $table->timestamp('check_in_at')->nullable();
                $table->timestamp('check_out_at')->nullable();
                $table->decimal('check_in_lat', 10, 7)->nullable();
                $table->decimal('check_in_lng', 10, 7)->nullable();
                $table->decimal('check_in_accuracy_m', 8, 2)->nullable();
                $table->decimal('check_out_lat', 10, 7)->nullable();
                $table->decimal('check_out_lng', 10, 7)->nullable();
                $table->decimal('check_out_accuracy_m', 8, 2)->nullable();
                $table->integer('work_minutes')->nullable();
                $table->string('notes', 500)->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'work_date']);
            });
        }

        if (!Schema::hasTable('employee_locations')) {
            Schema::create('employee_locations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->decimal('latitude', 10, 7);
                $table->decimal('longitude', 10, 7);
                $table->decimal('accuracy_m', 8, 2)->nullable();
                $table->decimal('speed_mps', 6, 2)->nullable();
                $table->string('event_type', 32)->default('ping'); // check_in, check_out, ping, fat_gps, customer_gps
                $table->string('note', 255)->nullable();
                $table->timestamp('recorded_at')->index();
                $table->timestamps();

                $table->index(['user_id', 'recorded_at']);
            });
        }

        if (!Schema::hasTable('hr_leaves')) {
            Schema::create('hr_leaves', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('leave_type', 32)->default('casual'); // casual, sick, earned, unpaid
                $table->date('start_date');
                $table->date('end_date');
                $table->integer('days_count')->default(1);
                $table->string('reason', 500);
                $table->string('status', 24)->default('pending'); // pending, approved, rejected
                $table->unsignedBigInteger('reviewed_by')->nullable();
                $table->timestamp('reviewed_at')->nullable();
                $table->string('review_note', 255)->nullable();
                $table->timestamps();

                $table->index(['user_id', 'status']);
            });
        }

        if (!Schema::hasTable('hr_payrolls')) {
            Schema::create('hr_payrolls', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->string('pay_month', 7)->index(); // YYYY-MM
                $table->decimal('base_salary', 10, 2)->default(0);
                $table->integer('working_days')->default(30);
                $table->integer('present_days')->default(0);
                $table->integer('leave_days')->default(0);
                $table->decimal('overtime_bonus', 10, 2)->default(0);
                $table->decimal('deductions', 10, 2)->default(0);
                $table->decimal('net_salary', 10, 2)->default(0);
                $table->string('status', 24)->default('draft'); // draft, approved, paid
                $table->timestamp('paid_at')->nullable();
                $table->string('payment_reference', 120)->nullable();
                $table->string('notes', 255)->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'pay_month']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_payrolls');
        Schema::dropIfExists('hr_leaves');
        Schema::dropIfExists('employee_locations');
        Schema::dropIfExists('hr_attendances');

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                foreach ([
                    'last_location_note', 'last_location_at', 'last_gps_accuracy_m',
                    'last_longitude', 'last_latitude', 'duty_status',
                    'base_salary', 'joining_date', 'department', 'designation',
                ] as $col) {
                    if (Schema::hasColumn('users', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
