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

        

        $password = env('SEED_ADMIN_PASSWORD') ?: Str::password(20);

        $admin = User::updateOrCreate(
            ['email' => env('SEED_ADMIN_EMAIL', 'admin@gdwal.com')],
            [
                'name' => 'Admin',
                'password' => Hash::make($password),
                'company_id' => null,
                'role' => 'super_admin',
            ],
        );

        if (! env('SEED_ADMIN_PASSWORD')) {
            $this->command?->warn('Generated super admin password (shown once): '.$password);
        }

        $admin->syncRoles(['super_admin']);
        $admin->companies()->detach();

        

        
    }
}
