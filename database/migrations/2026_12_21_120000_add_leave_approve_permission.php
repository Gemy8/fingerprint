<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * إضافة صلاحية اعتماد الإجازات leave.approve كصلاحية حقيقية في قاعدة البيانات،
 * وإعطاؤها للأدوار اللي المفروض تعتمد الإجازات.
 *
 * آمنة للتشغيل أكثر من مرة: firstOrCreate للصلاحية، والتحقق قبل الإعطاء.
 */
return new class extends Migration
{
    /** الأدوار اللي بتاخد الصلاحية افتراضيًا. */
    private array $defaultRoles = ['super_admin', 'المدير', 'الموارد البشرية'];

    public function up(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permission = Permission::firstOrCreate(
            ['name' => 'leave.approve', 'guard_name' => 'web'],
            ['display_name' => 'اعتماد/رفض الإجازات'],
        );

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ($this->defaultRoles as $roleName) {
            $role = Role::query()
                ->where('name', $roleName)
                ->where('guard_name', 'web')
                ->first();

            if ($role === null) {
                continue;
            }

            if (! $role->hasPermissionTo('leave.approve')) {
                $role->givePermissionTo($permission);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // بنسيب الصلاحية مكانها لو رجع للخلف، عشان مبنلغيش إعداداتك بالغلط.
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
