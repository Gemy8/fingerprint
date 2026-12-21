<?php

namespace App\Services;

use App\Models\AttendanceAudit;
use App\Models\Device;
use App\Models\FingerprintLog;
use Carbon\Carbon;

class DeviceAttendanceSyncService
{
    public function fetchDeviceLogs(Device $device): array
    {
        $zk = app(ZKTecoService::class);

        if (! $zk->connect($device->ip_address, (int) ($device->port ?: 4370))) {
            return [
                'ok' => false,
                'message' => 'تعذر الاتصال بجهاز البصمة.',
            ];
        }

        try {
            return [
                'ok' => true,
                'logs' => $zk->getAttendanceLogs() ?: [],
            ];
        } finally {
            $zk->disconnect();
        }
    }

    /**
     * @param  array<int, array<string, mixed>>|null  $logs
     */
    public function syncDevice(Device $device, ?array $logs = null): array
    {
        if ($logs === null) {
            $response = $this->fetchDeviceLogs($device);

            if (! $response['ok']) {
                return [
                    'ok' => false,
                    'imported' => 0,
                    'days' => 0,
                    'message' => $response['message'],
                ];
            }

            $logs = $response['logs'];
        }

        $imported = 0;
        $dates = [];

        foreach ($logs as $log) {
            $userCode = (string) ($log['id'] ?? $log['uid'] ?? '');
            $timestamp = $log['timestamp'] ?? null;

            if ($userCode === '' || blank($timestamp)) {
                continue;
            }

            $punchTime = Carbon::parse($timestamp);

            FingerprintLog::updateOrCreate(
                [
                    'company_id' => $device->company_id,
                    'punch_code' => $userCode,
                    'punch_time' => $punchTime,
                ],
                [
                    'user_id' => null,
                    'device_id' => $device->id,
                    'company_id' => $device->company_id,
                    'type' => $this->normalizePunchType($log['type'] ?? null),
                    'source' => 'device',
                    'raw_data' => $log,
                ]
            );

            $imported++;
            $dates[$punchTime->toDateString()] = true;
        }

        foreach (array_keys($dates) as $date) {
            app(AttendanceEngineService::class)->processDaily($date, (int) $device->company_id);
        }

        // مين عمل المزامنة وامتى — بيتسجل على الجهاز وفي سجل التعديلات.
        $device->forceFill([
            'synced_by' => auth()->id(),
            'synced_at' => now(),
        ])->save();

        app(AttendanceAuditService::class)->record(
            AttendanceAudit::ACTION_SYNCED,
            $device,
            [],
            [
                'device' => (string) ($device->location ?: $device->ip_address),
                'logs' => $imported,
                'days' => count($dates),
            ],
            (int) $device->company_id,
        );

        return [
            'ok' => true,
            'imported' => $imported,
            'days' => count($dates),
            'message' => 'تمت المزامنة بنجاح',
        ];
    }

    /**
     * ZKTeco devices return numeric attendance states, while the database stores
     * the normalized in/out values expected by the attendance engine.
     */
    private function normalizePunchType(mixed $type): string
    {
        $value = strtolower(trim((string) $type));

        if (in_array($value, ['1', '2', '5', 'out', 'c/out', 'cout'], true)) {
            return 'out';
        }

        return 'in';
    }
}


