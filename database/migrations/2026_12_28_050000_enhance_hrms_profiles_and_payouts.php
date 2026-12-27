<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'email')) {
                    $table->string('email', 150)->nullable()->after('phone');
                }
                if (!Schema::hasColumn('users', 'emergency_contact')) {
                    $table->string('emergency_contact', 60)->nullable()->after('email');
                }
                if (!Schema::hasColumn('users', 'blood_group')) {
                    $table->string('blood_group', 16)->nullable()->after('emergency_contact');
                }
                if (!Schema::hasColumn('users', 'address')) {
                    $table->string('address', 300)->nullable()->after('blood_group');
                }
                if (!Schema::hasColumn('users', 'id_proof_number')) {
                    $table->string('id_proof_number', 80)->nullable()->after('address');
                }
                if (!Schema::hasColumn('users', 'employment_type')) {
                    $table->string('employment_type', 32)->default('full_time')->after('department');
                }
                if (!Schema::hasColumn('users', 'shift_start')) {
                    $table->string('shift_start', 10)->nullable()->default('09:30')->after('joining_date');
                }
                if (!Schema::hasColumn('users', 'shift_end')) {
                    $table->string('shift_end', 10)->nullable()->default('18:30')->after('shift_start');
                }
                if (!Schema::hasColumn('users', 'bank_name')) {
                    $table->string('bank_name', 100)->nullable()->after('base_salary');
                }
                if (!Schema::hasColumn('users', 'bank_account')) {
                    $table->string('bank_account', 60)->nullable()->after('bank_name');
                }
                if (!Schema::hasColumn('users', 'ifsc_code')) {
                    $table->string('ifsc_code', 32)->nullable()->after('bank_account');
                }
                if (!Schema::hasColumn('users', 'upi_id')) {
                    $table->string('upi_id', 100)->nullable()->after('ifsc_code');
                }
                if (!Schema::hasColumn('users', 'casual_leave_quota')) {
                    $table->integer('casual_leave_quota')->default(12)->after('upi_id');
                }
                if (!Schema::hasColumn('users', 'sick_leave_quota')) {
                    $table->integer('sick_leave_quota')->default(8)->after('casual_leave_quota');
                }
            });
        }

        if (Schema::hasTable('hr_payrolls')) {
            Schema::table('hr_payrolls', function (Blueprint $table) {
                if (!Schema::hasColumn('hr_payrolls', 'allowances')) {
                    $table->decimal('allowances', 10, 2)->default(0)->after('overtime_bonus');
                }
                if (!Schema::hasColumn('hr_payrolls', 'advance_deduction')) {
                    $table->decimal('advance_deduction', 10, 2)->default(0)->after('deductions');
                }
                if (!Schema::hasColumn('hr_payrolls', 'payment_mode')) {
                    $table->string('payment_mode', 32)->nullable()->after('status');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('hr_payrolls')) {
            Schema::table('hr_payrolls', function (Blueprint $table) {
                foreach (['payment_mode', 'advance_deduction', 'allowances'] as $col) {
                    if (Schema::hasColumn('hr_payrolls', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                foreach ([
                    'sick_leave_quota', 'casual_leave_quota', 'upi_id', 'ifsc_code',
                    'bank_account', 'bank_name', 'shift_end', 'shift_start',
                    'employment_type', 'id_proof_number', 'address', 'blood_group',
                    'emergency_contact', 'email',
                ] as $col) {
                    if (Schema::hasColumn('users', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
