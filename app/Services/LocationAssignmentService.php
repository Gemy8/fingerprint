<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Location;
use Illuminate\Support\Facades\DB;

class LocationAssignmentService
{
    /**
     * يزامن موظفي موقع واحد فقط:
     * - المضافون: يُضاف لهم الموقع ويُفعّل عليهم التقييد.
     * - المحذوفون: يُحذف منهم هذا الموقع فقط، ولو ما بقاش لهم أي موقع يُلغى التقييد عنهم.
     * - أي موقع آخر للموظف لا يُمس.
     *
     * @param  array<int, int|string>  $employeeIds
     * @return array{added: int, removed: int}
     */
    public function sync(Location $location, array $employeeIds): array
    {
        $companyId = (int) $location->company_id;

        $selected = Employee::query()
            ->where('company_id', $companyId)
            ->whereIn('id', array_map('intval', $employeeIds))
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $current = $this->assignedEmployeeIds($location);

        $added = array_values(array_diff($selected, $current));
        $removed = array_values(array_diff($current, $selected));

        DB::transaction(function () use ($location, $companyId, $added, $removed): void {
            foreach ($added as $employeeId) {
                DB::table('employee_location')->insertOrIgnore([
                    'employee_id' => $employeeId,
                    'location_id' => $location->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                Employee::query()
                    ->whereKey($employeeId)
                    ->where('company_id', $companyId)
                    ->update(['location_restricted' => true]);
            }

            foreach ($removed as $employeeId) {
                DB::table('employee_location')
                    ->where('employee_id', $employeeId)
                    ->where('location_id', $location->id)
                    ->delete();

                $remaining = DB::table('employee_location')
                    ->where('employee_id', $employeeId)
                    ->count();

                if ($remaining === 0) {
                    Employee::query()
                        ->whereKey($employeeId)
                        ->where('company_id', $companyId)
                        ->update(['location_restricted' => false]);
                }
            }
        });

        return ['added' => count($added), 'removed' => count($removed)];
    }

    /** @return array<int, int> */
    public function assignedEmployeeIds(Location $location): array
    {
        return DB::table('employee_location')
            ->where('location_id', $location->id)
            ->pluck('employee_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * يزامن مواقع موظف واحد — نفس الجدول اللي بيتعدل من ناحية الموقع.
     * القاعدة: مفيش موظف مقيد بصفر مواقع، عشان مايتحولش كله للمراجعة.
     *
     * @param  array<int, int|string>  $locationIds
     * @return array{added: int, removed: int, restricted: bool}
     */
    public function syncEmployeeLocations(Employee $employee, array $locationIds): array
    {
        $companyId = (int) $employee->company_id;

        $selected = Location::query()
            ->where('company_id', $companyId)
            ->whereIn('id', array_map('intval', $locationIds))
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        $current = $this->assignedLocationIds($employee);

        $added = array_values(array_diff($selected, $current));
        $removed = array_values(array_diff($current, $selected));

        DB::transaction(function () use ($employee, $added, $removed, $selected): void {
            foreach ($added as $locationId) {
                DB::table('employee_location')->insertOrIgnore([
                    'employee_id' => $employee->id,
                    'location_id' => $locationId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            foreach ($removed as $locationId) {
                DB::table('employee_location')
                    ->where('employee_id', $employee->id)
                    ->where('location_id', $locationId)
                    ->delete();
            }

            $employee->forceFill(['location_restricted' => count($selected) > 0])->save();
        });

        return [
            'added' => count($added),
            'removed' => count($removed),
            'restricted' => count($selected) > 0,
        ];
    }

    /** @return array<int, int> */
    public function assignedLocationIds(Employee $employee): array
    {
        return DB::table('employee_location')
            ->where('employee_id', $employee->id)
            ->pluck('location_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * بعد حذف موقع: أي موظف فضل مقيد بصفر مواقع بيتشال عنه التقييد.
     */
    public function releaseEmployeesWithoutLocations(int $companyId): int
    {
        if ($companyId <= 0) {
            return 0;
        }

        $orphans = Employee::query()
            ->where('company_id', $companyId)
            ->where('location_restricted', true)
            ->whereNotIn('id', DB::table('employee_location')->select('employee_id'))
            ->pluck('id')
            ->all();

        if ($orphans === []) {
            return 0;
        }

        Employee::query()->whereIn('id', $orphans)->update(['location_restricted' => false]);

        return count($orphans);
    }

    /** نص عربي مختصر لعدد المواقع. */
    public static function locationCountLabel(int $count): string
    {
        return match (true) {
            $count <= 0 => 'غير محدد',
            $count === 1 => 'موقع واحد',
            $count === 2 => 'موقعان',
            $count <= 10 => $count . ' مواقع',
            default => $count . ' موقعاً',
        };
    }
}
