<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_shift_schedules', function (Blueprint $table): void {
            $table->foreignId('company_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            $table->index('company_id');
        });

        DB::table('employee_shift_schedules')->orderBy('id')->each(function ($row): void {
            $companyId = DB::table('employees')->where('id', $row->employee_id)->value('company_id');
            DB::table('employee_shift_schedules')->where('id', $row->id)->update(['company_id' => $companyId]);
        });

        // Role "موظف" (viewer) must not open the company payroll sheets.
        if (Schema::hasTable('roles') && Schema::hasTable('permissions') && Schema::hasTable('role_has_permissions')) {
            $roleIds = DB::table('roles')->where('name', 'موظف')->pluck('id');
            $permissionId = DB::table('permissions')->where('name', 'payroll.view')->value('id');

            if ($permissionId && $roleIds->isNotEmpty()) {
                DB::table('role_has_permissions')
                    ->whereIn('role_id', $roleIds)
                    ->where('permission_id', $permissionId)
                    ->delete();
            }
        }
    }

    public function down(): void
    {
        Schema::table('employee_shift_schedules', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('company_id');
        });
    }
};
