<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\Company;
use App\Models\Department;
use App\Models\Employee;
use App\Models\PayrollSetting;
use App\Models\Shift;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        

        $admin = User::updateOrCreate(
            ['email' => 'admin@gdwal.com'],
            [
                'name' => 'Admin',
                'password' => Hash::make('Gemy#1987'),
                'company_id' => null,
                'role' => 'super_admin',
            ],
        );

        $admin->syncRoles(['super_admin']);
        $admin->companies()->detach();

        

        
    }
}
