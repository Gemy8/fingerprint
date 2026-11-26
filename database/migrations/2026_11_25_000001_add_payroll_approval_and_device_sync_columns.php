<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payroll_runs', function (Blueprint $table): void {
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedBigInteger('paid_by')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->unsignedBigInteger('reopened_by')->nullable();
            $table->timestamp('reopened_at')->nullable();
        });

        if (! Schema::hasColumn('payroll_items', 'early_leave_minutes')) {
            Schema::table('payroll_items', function (Blueprint $table): void {
                $table->unsignedInteger('early_leave_minutes')->default(0);
            });
        }

        Schema::table('devices', function (Blueprint $table): void {
            $table->timestamp('last_synced_at')->nullable();
            $table->string('last_sync_status', 20)->nullable();
            $table->string('last_sync_message')->nullable();
        });

        // New permissions: approve / mark paid, and reopen an approved (not paid) payroll.
        if (Schema::hasTable('permissions') && Schema::hasTable('roles') && Schema::hasTable('role_has_permissions')) {
            $now = now();
            foreach (['payroll.approve' => 'اعتماد وصرف كشف المرتبات', 'payroll.reopen' => 'إعادة فتح كشف مرتبات معتمد'] as $name => $display) {
                $id = DB::table('permissions')->where('name', $name)->where('guard_name', 'web')->value('id');
                if (! $id) {
                    $id = DB::table('permissions')->insertGetId([
                        'name' => $name, 'guard_name' => 'web', 'display_name' => $display,
                        'created_at' => $now, 'updated_at' => $now,
                    ]);
                }

                // Default: company manager (المدير) and super_admin only. The accountant calculates, the manager approves.
                foreach (DB::table('roles')->whereIn('name', ['super_admin', 'المدير'])->pluck('id') as $roleId) {
                    DB::table('role_has_permissions')->insertOrIgnore(['permission_id' => $id, 'role_id' => $roleId]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::table('payroll_runs', function (Blueprint $table): void {
            $table->dropColumn(['approved_by', 'approved_at', 'paid_by', 'paid_at', 'reopened_by', 'reopened_at']);
        });
        if (Schema::hasColumn('payroll_items', 'early_leave_minutes')) {
            Schema::table('payroll_items', fn (Blueprint $table) => $table->dropColumn('early_leave_minutes'));
        }
        Schema::table('devices', function (Blueprint $table): void {
            $table->dropColumn(['last_synced_at', 'last_sync_status', 'last_sync_message']);
        });
    }
};
