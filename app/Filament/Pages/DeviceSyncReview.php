<?php

namespace App\Filament\Pages;

use App\Filament\Concerns\HasPagePermission;
use App\Filament\Resources\Devices\DeviceResource;
use App\Models\Attendance;
use App\Models\Device;
use App\Services\DeviceAttendanceSyncService;
use BackedEnum;
use Carbon\Carbon;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class DeviceSyncReview extends Page
{
    use HasPagePermission;

    protected string $view = 'filament.pages.device-sync-review';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-arrow-path';

    protected static ?string $permissionName = 'devices.manage';

    public int $deviceId;

    /** @var array<int, array<string, mixed>> */
    public array $deviceLogs = [];

    /** @var array<int, array<string, mixed>> */
    public array $conflicts = [];

    /** @var array<string, array<string, mixed>> */
    public array $oldSnapshots = [];

    /** @var array<string, string> */
    public array $decisions = [];

    /** @var array<string, int> */
    public array $summary = [];

    public function mount(): void
    {
        $device = Device::query()->findOrFail((int) request()->query('device'));
        $this->deviceId = (int) $device->id;

        $response = app(DeviceAttendanceSyncService::class)->fetchDeviceLogs($device);

        if (! $response['ok']) {
            Notification::make()
                ->title('فشل الاتصال بجهاز البصمة')
                ->body($response['message'] ?? 'تعذر قراءة سجلات الجهاز.')
                ->danger()
                ->send();

            $this->redirect(DeviceResource::getUrl('index'));

            return;
        }

        $this->deviceLogs = array_values($response['logs']);
        $this->prepareReview($device);
    }

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public function setAllDecisions(string $decision): void
    {
        if (! in_array($decision, ['keep_old', 'use_new'], true)) {
            return;
        }

        foreach ($this->conflicts as $conflict) {
            $this->decisions[$conflict['key']] = $decision;
        }
    }

    public function applySync(): void
    {
        $device = Device::query()->findOrFail($this->deviceId);

        $result = DB::transaction(function () use ($device): array {
            $result = app(DeviceAttendanceSyncService::class)->syncDevice($device, $this->deviceLogs);

            foreach ($this->oldSnapshots as $key => $snapshot) {
                if (($this->decisions[$key] ?? 'keep_old') === 'keep_old') {
                    $this->restoreSnapshot($snapshot);
                }
            }

            return $result;
        });

        Notification::make()
            ->title('تمت مزامنة الجهاز')
            ->body('تمت قراءة ' . ($result['imported'] ?? 0) . ' بصمة ومعالجة ' . ($result['days'] ?? 0) . ' يوم.')
            ->success()
            ->send();

        $this->redirect(DeviceResource::getUrl('index'));
    }

    private function prepareReview(Device $device): void
    {
        $dates = collect($this->deviceLogs)
            ->pluck('timestamp')
            ->filter()
            ->map(fn ($timestamp): string => Carbon::parse($timestamp)->toDateString())
            ->unique()
            ->values()
            ->all();

        if ($dates === []) {
            $this->summary = ['logs' => 0, 'days' => 0, 'conflicts' => 0];

            return;
        }

        $oldSnapshots = $this->loadSnapshots((int) $device->company_id, $dates);

        DB::beginTransaction();

        try {
            $result = app(DeviceAttendanceSyncService::class)->syncDevice($device, $this->deviceLogs);
            $newSnapshots = $this->loadSnapshots((int) $device->company_id, $dates);
            DB::rollBack();
        } catch (\Throwable $exception) {
            DB::rollBack();
            throw $exception;
        }

        $this->conflicts = $this->buildConflicts($oldSnapshots, $newSnapshots);
        $this->oldSnapshots = [];
        $this->decisions = [];

        foreach ($this->conflicts as $conflict) {
            $this->oldSnapshots[$conflict['key']] = $conflict['old'];
            $this->decisions[$conflict['key']] = 'keep_old';
        }

        $this->summary = [
            'logs' => (int) ($result['imported'] ?? 0),
            'days' => (int) ($result['days'] ?? count($dates)),
            'conflicts' => count($this->conflicts),
        ];
    }

    /** @param array<int, string> $dates */
    private function loadSnapshots(int $companyId, array $dates): array
    {
        return Attendance::query()
            ->with('employee')
            ->where('company_id', $companyId)
            ->whereIn(DB::raw('DATE(work_date)'), $dates)
            ->get()
            ->mapWithKeys(function (Attendance $attendance): array {
                $snapshot = $this->snapshot($attendance);

                return [$snapshot['employee_id'] . '|' . $snapshot['work_date'] => $snapshot];
            })
            ->all();
    }

    private function buildConflicts(array $oldSnapshots, array $newSnapshots): array
    {
        $conflicts = [];

        foreach (array_intersect(array_keys($oldSnapshots), array_keys($newSnapshots)) as $key) {
            $old = $oldSnapshots[$key];
            $new = $newSnapshots[$key];
            $changes = [];

            foreach (['shift_id', 'check_in_time', 'check_out_time', 'total_hours', 'late_minutes', 'early_leave_minutes', 'overtime_minutes', 'status', 'notes'] as $field) {
                if ($this->comparable($old[$field] ?? null) !== $this->comparable($new[$field] ?? null)) {
                    $changes[$field] = ['old' => $old[$field] ?? null, 'new' => $new[$field] ?? null];
                }
            }

            if ($changes !== []) {
                $conflicts[] = [
                    'key' => $key,
                    'employee_name' => $new['employee_name'] ?? $old['employee_name'] ?? '-',
                    'employee_code' => $new['employee_code'] ?? $old['employee_code'] ?? '-',
                    'work_date' => $new['work_date'] ?? $old['work_date'] ?? '-',
                    'changes' => $changes,
                    'old' => $old,
                ];
            }
        }

        return $conflicts;
    }

    private function snapshot(Attendance $attendance): array
    {
        return [
            'employee_id' => $attendance->employee_id,
            'employee_name' => $attendance->employee?->name,
            'employee_code' => $attendance->employee?->employee_code,
            'company_id' => $attendance->company_id,
            'shift_id' => $attendance->shift_id,
            'device_id' => $attendance->device_id,
            'work_date' => $attendance->work_date->toDateString(),
            'check_in_time' => $attendance->check_in_time?->format('Y-m-d H:i:s'),
            'check_out_time' => $attendance->check_out_time?->format('Y-m-d H:i:s'),
            'total_hours' => $attendance->total_hours,
            'late_minutes' => $attendance->late_minutes,
            'early_leave_minutes' => $attendance->early_leave_minutes,
            'overtime_minutes' => $attendance->overtime_minutes,
            'overtime_approved_by' => $attendance->overtime_approved_by,
            'overtime_approved_at' => $attendance->overtime_approved_at?->format('Y-m-d H:i:s'),
            'is_overnight' => (bool) $attendance->is_overnight,
            'status' => $attendance->status,
            'source' => $attendance->source,
            'attendance_type' => $attendance->attendance_type,
            'notes' => $attendance->notes,
        ];
    }

    private function restoreSnapshot(array $snapshot): void
    {
        Attendance::updateOrCreate(
            ['employee_id' => $snapshot['employee_id'], 'work_date' => $snapshot['work_date']],
            collect($snapshot)->except(['employee_id', 'employee_name', 'employee_code', 'work_date'])->all(),
        );
    }

    private function comparable(mixed $value): string
    {
        return $value === null ? 'null' : trim((string) $value);
    }

    public function fieldLabel(string $field): string
    {
        return [
            'shift_id' => 'الوردية',
            'check_in_time' => 'بصمة الدخول',
            'check_out_time' => 'بصمة الخروج',
            'total_hours' => 'إجمالي الساعات',
            'late_minutes' => 'دقائق التأخير',
            'early_leave_minutes' => 'دقائق الخروج المبكر',
            'overtime_minutes' => 'دقائق الإضافي',
            'status' => 'الحالة',
            'notes' => 'ملاحظات',
        ][$field] ?? $field;
    }
}
