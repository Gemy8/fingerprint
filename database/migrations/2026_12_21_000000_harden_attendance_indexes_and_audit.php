<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * فهارس التقارير + سجل التعديلات + تتبّع مصدر البصمات.
 *
 * لا يغيّر أي بيانات ولا أي عمود قائم؛ كل الإضافات nullable
 * أو جداول/فهارس جديدة، فيمكن التراجع عنها بأمان.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ---------- 1) فهارس الاستعلامات الثقيلة ----------
        Schema::table('fingerprint_logs', function (Blueprint $table): void {
            if (! Schema::hasIndex('fingerprint_logs', 'fingerprint_logs_company_id_punch_time_index')) {
                $table->index(['company_id', 'punch_time'], 'fingerprint_logs_company_id_punch_time_index');
            }

            if (! Schema::hasIndex('fingerprint_logs', 'fingerprint_logs_company_code_time_index')) {
                $table->index(['company_id', 'punch_code', 'punch_time'], 'fingerprint_logs_company_code_time_index');
            }
        });

        Schema::table('attendances', function (Blueprint $table): void {
            if (! Schema::hasIndex('attendances', 'attendances_company_id_work_date_index')) {
                $table->index(['company_id', 'work_date'], 'attendances_company_id_work_date_index');
            }
        });

        Schema::table('employees', function (Blueprint $table): void {
            if (! Schema::hasIndex('employees', 'employees_company_id_biometric_code_index')) {
                $table->index(['company_id', 'biometric_code'], 'employees_company_id_biometric_code_index');
            }
        });

        // ---------- 2) فهرس مكرر على official_holidays ----------
        // unique(company_id, holiday_date) بيغطي نفس الاستعلامات، فالفهرس الزيادة بيتشال.
        if (Schema::hasIndex('official_holidays', 'official_holidays_company_id_holiday_date_index')) {
            Schema::table('official_holidays', function (Blueprint $table): void {
                $table->dropIndex('official_holidays_company_id_holiday_date_index');
            });
        }

        // ---------- 3) تتبّع مصدر البصمات ----------
        Schema::table('fingerprint_logs', function (Blueprint $table): void {
            if (! Schema::hasColumn('fingerprint_logs', 'imported_by')) {
                $table->foreignId('imported_by')->nullable()->after('source')->constrained('users')->nullOnDelete();
            }

            if (! Schema::hasColumn('fingerprint_logs', 'imported_at')) {
                $table->timestamp('imported_at')->nullable()->after('imported_by');
            }
        });

        Schema::table('devices', function (Blueprint $table): void {
            if (! Schema::hasColumn('devices', 'synced_by')) {
                $table->foreignId('synced_by')->nullable()->after('status')->constrained('users')->nullOnDelete();
            }

            if (! Schema::hasColumn('devices', 'synced_at')) {
                $table->timestamp('synced_at')->nullable()->after('synced_by');
            }
        });

        // ---------- 4) سجل التعديلات ----------
        if (! Schema::hasTable('attendance_audit')) {
            Schema::create('attendance_audit', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('company_id')->constrained()->cascadeOnDelete();
                $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('action', 20);
                $table->string('auditable_type', 120)->nullable();
                $table->unsignedBigInteger('auditable_id')->nullable();
                $table->foreignId('employee_id')->nullable()->constrained('employees')->nullOnDelete();
                $table->string('employee_name', 190)->nullable();
                $table->json('old_values')->nullable();
                $table->json('new_values')->nullable();
                $table->string('ip', 45)->nullable();
                $table->timestamp('created_at')->nullable();

                $table->index(['company_id', 'created_at'], 'attendance_audit_company_created_index');
                $table->index(['auditable_type', 'auditable_id'], 'attendance_audit_auditable_index');
                $table->index(['company_id', 'employee_id'], 'attendance_audit_company_employee_index');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_audit');

        Schema::table('devices', function (Blueprint $table): void {
            if (Schema::hasColumn('devices', 'synced_by')) {
                $table->dropConstrainedForeignId('synced_by');
            }

            if (Schema::hasColumn('devices', 'synced_at')) {
                $table->dropColumn('synced_at');
            }
        });

        Schema::table('fingerprint_logs', function (Blueprint $table): void {
            if (Schema::hasColumn('fingerprint_logs', 'imported_by')) {
                $table->dropConstrainedForeignId('imported_by');
            }

            if (Schema::hasColumn('fingerprint_logs', 'imported_at')) {
                $table->dropColumn('imported_at');
            }
        });

        Schema::table('employees', function (Blueprint $table): void {
            if (Schema::hasIndex('employees', 'employees_company_id_biometric_code_index')) {
                $table->dropIndex('employees_company_id_biometric_code_index');
            }
        });

        Schema::table('attendances', function (Blueprint $table): void {
            if (Schema::hasIndex('attendances', 'attendances_company_id_work_date_index')) {
                $table->dropIndex('attendances_company_id_work_date_index');
            }
        });

        Schema::table('fingerprint_logs', function (Blueprint $table): void {
            if (Schema::hasIndex('fingerprint_logs', 'fingerprint_logs_company_id_punch_time_index')) {
                $table->dropIndex('fingerprint_logs_company_id_punch_time_index');
            }

            if (Schema::hasIndex('fingerprint_logs', 'fingerprint_logs_company_code_time_index')) {
                $table->dropIndex('fingerprint_logs_company_code_time_index');
            }
        });
    }
};
