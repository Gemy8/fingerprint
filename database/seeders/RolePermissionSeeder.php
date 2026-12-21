<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'users.view' => 'عرض المستخدمين',
            'users.manage' => 'إدارة المستخدمين',
            'roles.view' => 'عرض الأدوار',
            'roles.manage' => 'إدارة الأدوار',
            'permissions.view' => 'عرض الصلاحيات',
            'permissions.manage' => 'إدارة الصلاحيات',
            'companies.view' => 'عرض الشركات',
            'companies.manage' => 'إدارة الشركات',
            'employees.view' => 'عرض الموظفين',
            'employees.manage' => 'إدارة الموظفين',
            'departments.view' => 'عرض الأقسام',
            'departments.manage' => 'إدارة الأقسام',
            'shifts.view' => 'عرض الورديات',
            'shifts.manage' => 'إدارة الورديات',
            'devices.view' => 'عرض الأجهزة',
            'devices.manage' => 'إدارة الأجهزة',
            'devices.sync' => 'مزامنة الأجهزة',
            'attendance.view' => 'عرض الحضور والانصراف',
            'attendance.manage' => 'إدارة الحضور والانصراف',
            'leave.view' => 'عرض الإجازات',
            'leave.manage' => 'إدارة الإجازات',
            'leave.approve' => 'اعتماد/رفض الإجازات',
            'official_holidays.view' => 'عرض الإجازات الرسمية',
            'official_holidays.manage' => 'إدارة الإجازات الرسمية',
            'payroll.view' => 'عرض كشوف المرتبات',
            'payroll.calculate' => 'حساب كشف المرتبات',
            'payroll.approve' => 'اعتماد وصرف كشف المرتبات',
            'payroll.reopen' => 'إعادة فتح كشف مرتبات معتمد',
            'payroll_settings.manage' => 'إدارة إعدادات المرتبات',
            'adjustments.manage' => 'إدارة المكافآت والخصومات',
            'loans.manage' => 'إدارة السلف',
            'locations.view' => 'عرض مواقع البصمة',
            'locations.manage' => 'إدارة مواقع البصمة',
        ];

        foreach ($permissions as $permission => $displayName) {
            Permission::updateOrCreate(
                ['name' => $permission, 'guard_name' => 'web'],
                ['display_name' => $displayName]
            );
        }

        $superAdmin = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $companyAdmin = Role::firstOrCreate(['name' => 'المدير', 'guard_name' => 'web']);
        $hrManager = Role::firstOrCreate(['name' => 'الموارد البشرية', 'guard_name' => 'web']);
        $payrollOfficer = Role::firstOrCreate(['name' => 'المحاسب', 'guard_name' => 'web']);
        $viewer = Role::firstOrCreate(['name' => 'موظف', 'guard_name' => 'web']);

        $superAdmin->syncPermissions(Permission::all());

        $companyAdmin->syncPermissions([
            'companies.view', 'employees.view', 'employees.manage', 'departments.view', 'departments.manage',
            'shifts.view', 'shifts.manage', 'devices.view', 'devices.manage', 'devices.sync',
            'locations.view', 'locations.manage',
            'attendance.view', 'attendance.manage', 'leave.view', 'leave.manage', 'leave.approve',
            'official_holidays.view', 'official_holidays.manage',
            'payroll.view', 'payroll.calculate', 'payroll.approve', 'payroll.reopen', 'payroll_settings.manage', 'adjustments.manage', 'loans.manage',
            'users.view', 'users.manage',
        ]);

        $hrManager->syncPermissions([
            'employees.view', 'employees.manage', 'departments.view', 'departments.manage',
            'attendance.view', 'attendance.manage', 'leave.view', 'leave.manage', 'leave.approve',
            'official_holidays.view', 'official_holidays.manage',
            'devices.view', 'locations.view',
        ]);

        $payrollOfficer->syncPermissions([
            'employees.view', 'attendance.view', 'leave.view', 'official_holidays.view',
            'payroll.view', 'payroll.calculate', 'payroll_settings.manage', 'adjustments.manage', 'loans.manage',
        ]);

        $viewer->syncPermissions([
            'employees.view', 'attendance.view', 'leave.view', 'official_holidays.view', 'devices.view', 'companies.view',
        ]);
    }
}

