<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AttendanceAudit;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * كتابة سجل التعديلات بدون أي حزمة إضافية.
 *
 * القاعدة: التسجيل مايكسرش العملية الأصلية أبداً — أي خطأ في السجل
 * بيتبعت للّوج وبيتجاهل، والحفظ/الحذف بيكمل عادي.
 */
class AttendanceAuditService
{
    /** الحقول اللي بنسجلها ونعرضها في السجل. */
    public const TRACKED_FIELDS = [
        'employee_id',
        'shift_id',
        'work_date',
        'check_in_time',
        'check_out_time',
        'total_hours',
        'late_minutes',
        'overtime_minutes',
        'early_leave_minutes',
        'is_overnight',
        'status',
        'source',
        'attendance_type',
        'notes',
    ];

    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    public function record(
        string $action,
        ?Model $auditable = null,
        array $old = [],
        array $new = [],
        ?int $companyId = null,
        ?Employee $employee = null,
        ?int $actorId = null,
    ): ?AttendanceAudit {
        try {
            $companyId = $companyId
                ?? (int) ($auditable?->company_id ?? $employee?->company_id ?? auth()->user()?->company_id ?? 0);

            if ($companyId <= 0) {
                return null;
            }

            $employee ??= $auditable instanceof Attendance ? $auditable->employee : null;

            return AttendanceAudit::query()->create([
                'company_id' => $companyId,
                'actor_id' => $actorId ?? auth()->id(),
                'action' => $action,
                'auditable_type' => $auditable ? $auditable::class : null,
                'auditable_id' => $auditable?->getKey(),
                'employee_id' => $employee?->id,
                'employee_name' => $employee?->name,
                'old_values' => $old === [] ? null : $old,
                'new_values' => $new === [] ? null : $new,
                'ip' => $this->ip(),
                'created_at' => now(),
            ]);
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }
    }

    /**
     * لقطة من صف الحضور بالحقول اللي بنتابعها.
     *
     * @return array<string, string|null>
     */
    public function snapshot(Attendance $attendance): array
    {
        $snapshot = [];

        foreach (self::TRACKED_FIELDS as $field) {
            $snapshot[$field] = $this->stringify($attendance->getAttribute($field));
        }

        return $snapshot;
    }

    /**
     * الفرق بين اللقطة القديمة والحالة الحالية.
     *
     * @param  array<string, string|null>  $before
     * @return array{0: array<string, string|null>, 1: array<string, string|null>}
     */
    public function diff(Attendance $attendance, array $before): array
    {
        $after = $this->snapshot($attendance);
        $old = [];
        $new = [];

        foreach (self::TRACKED_FIELDS as $field) {
            $oldValue = $before[$field] ?? null;
            $newValue = $after[$field] ?? null;

            if ($oldValue === $newValue) {
                continue;
            }

            $old[$field] = $oldValue;
            $new[$field] = $newValue;
        }

        return [$old, $new];
    }

    protected function stringify(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        return (string) $value;
    }

    protected function ip(): ?string
    {
        if (app()->runningInConsole()) {
            return null;
        }

        try {
            return request()->ip();
        } catch (Throwable) {
            return null;
        }
    }
}
