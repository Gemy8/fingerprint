<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\AttendanceEngineService;
use App\Services\ZKTecoService;
use App\Models\FingerprintLog;

class SyncAttendanceCommand extends Command
{
    protected $signature = 'attendance:sync';
    protected $description = 'Auto sync attendance from devices';

    public function handle()
    {
        $devices = [
            [
                'ip' => '192.168.1.201',
                'port' => 4370,
                'company_id' => 1,
                'device_id' => 1,
            ]
        ];

        foreach ($devices as $device) {

            $zk = new ZKTecoService();

            if ($zk->connect($device['ip'], $device['port'])) {

                $logs = $zk->getAttendanceLogs();

                foreach ($logs as $log) {

                    FingerprintLog::updateOrCreate(
                        [
                            'user_id' => $log['id'],
                            'punch_time' => $log['timestamp'],
                        ],
                        [
                            'company_id' => $device['company_id'],
                            'device_id' => $device['device_id'],
                            'type' => $this->normalizePunchType($log['type'] ?? null),
                            'source' => 'device',
                            'raw_data' => json_encode($log),
                        ]
                    );
                }

                $zk->disconnect();
            }
        }

        // تشغيل الـ Engine
        app(AttendanceEngineService::class)
            ->processDaily(now()->toDateString(), 1);

        $this->info('Attendance Synced Successfully');
    }

    private function normalizePunchType(mixed $type): string
    {
        $value = strtolower(trim((string) $type));

        if (in_array($value, ['1', '2', '5', 'out', 'c/out', 'cout'], true)) {
            return 'out';
        }

        return 'in';
    }
}
