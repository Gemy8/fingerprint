<?php

namespace App\Services;

use App\Models\AttendanceAudit;
use App\Models\Employee;
use App\Models\EmployeeAccount;
use App\Models\FingerprintLog;
use App\Models\Location;
use App\Models\PendingLocationPunch;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class LocationPunchService
{
    public const DIRECTION_IN = 'in';

    public const DIRECTION_OUT = 'out';

    /** A punch repeated inside this window is treated as the same tap. */
    protected const DUPLICATE_SECONDS = 90;

    public function timezone(): string
    {
        return (string) config('hr.timezone', 'Africa/Cairo');
    }

    public function now(): Carbon
    {
        return Carbon::now($this->timezone());
    }

    /**
     * Active locations the employee is allowed to punch from.
     * An employee without a restriction can use every active location of the company.
     *
     * @return Collection<int, Location>
     */
    public function allowedLocations(Employee $employee): Collection
    {
        $query = Location::query()
            ->withoutGlobalScopes()
            ->where('company_id', $employee->company_id)
            ->where('is_active', true)
            ->orderBy('name');

        if ($employee->location_restricted) {
            $ids = $employee->locations()->pluck('locations.id')->all();

            if ($ids === []) {
                return collect();
            }

            $query->whereIn('id', $ids);
        }

        return $query->get();
    }

    /**
     * Record a check-in / check-out coming from the employee portal.
     *
     * @return array{status: string, message: string}
     */
    public function record(
        EmployeeAccount $account,
        string $direction,
        ?float $latitude,
        ?float $longitude,
        ?float $accuracy,
    ): array {
        $employee = $account->employee;

        if (! $employee) {
            return ['status' => 'error', 'message' => 'هذا الحساب غير مرتبط بموظف، برجاء مراجعة الإدارة.'];
        }

        if (! $employee->status) {
            return ['status' => 'error', 'message' => 'حساب الموظف موقوف حالياً، برجاء مراجعة الإدارة.'];
        }

        $at = $this->now();

        if ($this->isDuplicate($employee, $at)) {
            return ['status' => 'duplicate', 'message' => 'تم تسجيل هذه البصمة بالفعل، برجاء الانتظار لحظات.'];
        }

        $locations = $this->allowedLocations($employee);
        $nearest = null;
        $distance = null;

        if ($latitude !== null && $longitude !== null) {
            foreach ($locations as $location) {
                $locationDistance = $location->distanceFrom($latitude, $longitude);

                if ($locationDistance === null) {
                    continue;
                }

                if ($distance === null || $locationDistance < $distance) {
                    $distance = $locationDistance;
                    $nearest = $location;
                }
            }
        }

        $reasons = $this->flagReasons($locations, $nearest, $distance, $latitude, $longitude, $accuracy);

        $payload = [
            'company_id' => $employee->company_id,
            'employee_id' => $employee->id,
            'location_id' => $nearest?->id,
            'punch_time' => $at,
            'type' => $direction,
            'latitude' => $latitude,
            'longitude' => $longitude,
            'accuracy_m' => $accuracy,
            'distance_m' => $distance,
        ];

        if ($reasons !== []) {
            PendingLocationPunch::query()->create($payload + [
                'flag_reason' => implode(' — ', $reasons),
                'status' => PendingLocationPunch::STATUS_PENDING,
            ]);

            return [
                'status' => 'pending',
                'message' => 'تم تسجيل البصمة وهي بانتظار مراجعة الإدارة قبل احتسابها.',
            ];
        }

        $this->createPunchLog($employee, $payload);
        $this->recompute($employee->company_id, $at);

        return [
            'status' => 'recorded',
            'message' => $direction === self::DIRECTION_IN ? 'تم تسجيل الحضور بنجاح.' : 'تم تسجيل الانصراف بنجاح.',
        ];
    }

    /**
     * @param  Collection<int, Location>  $locations
     * @return array<int, string>
     */
    protected function flagReasons(
        Collection $locations,
        ?Location $nearest,
        ?float $distance,
        ?float $latitude,
        ?float $longitude,
        ?float $accuracy,
    ): array {
        $reasons = [];
        $accuracyLimit = (int) config('hr.location_accuracy_limit_m', 100);

        if ($latitude === null || $longitude === null) {
            $reasons[] = 'لم يتم إرسال إحداثيات الموقع';
        }

        if ($accuracy !== null && $accuracy > $accuracyLimit) {
            $reasons[] = 'دقة تحديد الموقع ضعيفة (' . round($accuracy) . ' متر)';
        }

        if ($locations->isEmpty()) {
            $reasons[] = 'لا توجد مواقع مسموحة لهذا الموظف';
        } elseif ($nearest === null) {
            $reasons[] = 'تعذر تحديد أقرب موقع';
        } elseif ($distance !== null && $distance > max(1, (int) $nearest->radius_meters)) {
            $reasons[] = 'خارج نطاق الموقع (' . round($distance) . ' متر من ' . $nearest->name . ')';
        }

        return $reasons;
    }

    protected function isDuplicate(Employee $employee, Carbon $at): bool
    {
        $codes = array_values(array_filter([$employee->biometric_code, $employee->employee_code]));

        if ($codes === []) {
            return false;
        }

        $lastPunch = FingerprintLog::query()
            ->withoutGlobalScopes()
            ->where('company_id', $employee->company_id)
            ->whereIn('punch_code', $codes)
            ->orderByDesc('punch_time')
            ->first();

        if ($lastPunch === null) {
            return false;
        }

        return abs($at->getTimestamp() - Carbon::parse($lastPunch->punch_time)->getTimestamp()) < self::DUPLICATE_SECONDS;
    }

    /**
     * Write the punch into the same table the attendance engine reads.
     *
     * @param  array<string, mixed>  $payload
     */
    public function createPunchLog(Employee $employee, array $payload): FingerprintLog
    {
        return FingerprintLog::query()->create([
            'company_id' => $employee->company_id,
            'punch_code' => $employee->biometric_code ?: $employee->employee_code,
            'device_id' => null,
            'punch_time' => $payload['punch_time'],
            'type' => $payload['type'] ?? null,
            'source' => 'location',
            'location_id' => $payload['location_id'] ?? null,
            'latitude' => $payload['latitude'] ?? null,
            'longitude' => $payload['longitude'] ?? null,
            'accuracy_m' => $payload['accuracy_m'] ?? null,
            'distance_m' => $payload['distance_m'] ?? null,
            'raw_data' => [
                'source' => 'portal',
                'direction' => $payload['type'] ?? null,
                'location_id' => $payload['location_id'] ?? null,
                'accuracy_m' => $payload['accuracy_m'] ?? null,
                'distance_m' => $payload['distance_m'] ?? null,
            ],
        ]);
    }

    /** Re-run the existing attendance engine for the punch day and the day before it. */
    public function recompute(?int $companyId, Carbon $at): void
    {
        if (! $companyId) {
            return;
        }

        try {
            $engine = app(AttendanceEngineService::class);
            $engine->processDaily($at->copy()->toDateString(), (int) $companyId);
            $engine->processDaily($at->copy()->subDay()->toDateString(), (int) $companyId);
        } catch (\Throwable $exception) {
            Log::warning('Attendance recompute failed after a location punch', [
                'company_id' => $companyId,
                'punch_time' => $at->toDateTimeString(),
                'error' => $exception->getMessage(),
            ]);
        }
    }

    public function approve(PendingLocationPunch $punch, ?int $userId = null): bool
    {
        if ($punch->status !== PendingLocationPunch::STATUS_PENDING) {
            return false;
        }

        $employee = $punch->employee;

        if (! $employee) {
            return false;
        }

        $punchTime = Carbon::parse($punch->punch_time);

        DB::transaction(function () use ($punch, $employee, $userId, $punchTime): void {
            $log = $this->createPunchLog($employee, [
                'location_id' => $punch->location_id,
                'punch_time' => $punchTime,
                'type' => $punch->type,
                'latitude' => $punch->latitude,
                'longitude' => $punch->longitude,
                'accuracy_m' => $punch->accuracy_m,
                'distance_m' => $punch->distance_m,
            ]);

            $punch->forceFill([
                'status' => PendingLocationPunch::STATUS_APPROVED,
                'reviewed_by' => $userId,
                'reviewed_at' => now(),
                'fingerprint_log_id' => $log->id,
            ])->save();
        });

        $this->recompute((int) $employee->company_id, $punchTime);

        app(AttendanceAuditService::class)->record(
            AttendanceAudit::ACTION_APPROVED,
            $punch,
            [],
            [
                'punch_time' => $punchTime->format('Y-m-d H:i'),
                'reason' => (string) ($punch->flag_reason ?? ''),
            ],
            (int) $employee->company_id,
            $employee,
            $userId,
        );

        return true;
    }

    public function reject(PendingLocationPunch $punch, ?int $userId = null, ?string $note = null): bool
    {
        if ($punch->status !== PendingLocationPunch::STATUS_PENDING) {
            return false;
        }

        $punch->forceFill([
            'status' => PendingLocationPunch::STATUS_REJECTED,
            'reviewed_by' => $userId,
            'reviewed_at' => now(),
            'review_note' => $note,
        ])->save();

        app(AttendanceAuditService::class)->record(
            AttendanceAudit::ACTION_REJECTED,
            $punch,
            [],
            [
                'punch_time' => Carbon::parse($punch->punch_time)->format('Y-m-d H:i'),
                'reason' => (string) ($note ?: $punch->flag_reason ?: ''),
            ],
            (int) $punch->company_id,
            $punch->employee,
            $userId,
        );

        return true;
    }
}
