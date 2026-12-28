<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\Device;
use App\Services\DeviceAttendanceSyncService;
use App\Services\DeviceSyncRunner;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Throwable;

class SyncAttendanceCommand extends Command
{
    protected $signature = 'attendance:sync
        {--company= : Only this company id}
        {--device= : Only this device id}
        {--days= : Only import punches from the last N days (default: config hr.sync_days_back)}';

    protected $description = 'Pull punches from every active fingerprint device and process attendance. Runs from the scheduler or from the devices page in the background, never inside a web request.';

    public function handle(DeviceAttendanceSyncService $sync): int
    {
        $lock = $this->takeLock();

        if ($lock === null) {
            $this->warn('مزامنة تانية شغالة بالفعل — التشغيل ده اتجاهل.');

            return self::SUCCESS;
        }

        try {
            return $this->syncDevices($sync);
        } finally {
            @flock($lock, LOCK_UN);
            @fclose($lock);
        }
    }

    /** قفل بيمنع تشغيلين في نفس الوقت على نفس الأجهزة. */
    private function takeLock()
    {
        $path = DeviceSyncRunner::lockPath();

        if (! is_dir(dirname($path))) {
            @mkdir(dirname($path), 0775, true);
        }

        $handle = @fopen($path, 'c');

        if ($handle === false) {
            $this->warn('مش قادر أفتح ملف القفل: ' . $path);

            return null;
        }

        if (! @flock($handle, LOCK_EX | LOCK_NB)) {
            @fclose($handle);

            return null;
        }

        return $handle;
    }

    private function syncDevices(DeviceAttendanceSyncService $sync): int
    {
        $days = max(1, (int) ($this->option('days') ?: config('hr.sync_days_back', 3)));
        $since = now()->subDays($days)->startOfDay();

        $this->info(sprintf('[%s] بدء المزامنة — بصمات آخر %d يوم.', now()->format('Y-m-d H:i:s'), $days));

        $devices = Device::query()
            ->withoutGlobalScopes()
            ->where('status', true)
            ->when($this->option('company'), fn ($q, $id) => $q->where('company_id', (int) $id))
            ->when($this->option('device'), fn ($q, $id) => $q->whereKey((int) $id))
            ->orderBy('id')
            ->get();

        if ($devices->isEmpty()) {
            $this->warn('مفيش أجهزة نشطة للمزامنة.');

            return self::SUCCESS;
        }

        $failed = 0;

        foreach ($devices as $device) {
            $company = Company::query()->withoutGlobalScopes()->find($device->company_id);

            if (! $company || ! $company->status || ! $company->isSubscriptionValid()) {
                $this->line("Device #{$device->id}: skipped (company inactive or subscription expired).");
                DeviceSyncRunner::rememberStatus($device, DeviceSyncRunner::STATUS_SKIPPED, 'الشركة غير نشطة أو الاشتراك منتهي');

                continue;
            }

            DeviceSyncRunner::rememberStatus($device, DeviceSyncRunner::STATUS_RUNNING, 'جاري سحب البصمات من الجهاز...');

            $startedAt = microtime(true);

            try {
                $response = $sync->fetchDeviceLogs($device);

                if (! $response['ok']) {
                    $failed++;
                    $this->error("Device #{$device->id} ({$device->ip_address}): {$response['message']}");
                    DeviceSyncRunner::rememberStatus($device, DeviceSyncRunner::STATUS_FAILED, (string) $response['message']);

                    continue;
                }

                $logs = array_values(array_filter(
                    $response['logs'],
                    fn ($log): bool => filled($log['timestamp'] ?? null) && Carbon::parse($log['timestamp'])->greaterThanOrEqualTo($since)
                ));

                $result = $sync->syncDevice($device, $logs);
                $seconds = (int) round(microtime(true) - $startedAt);

                $message = sprintf(
                    'اتسحبت %s بصمة، منها %s جديدة في %d يوم — %d ثانية',
                    number_format(count($response['logs'])),
                    number_format((int) ($result['new'] ?? 0)),
                    (int) $result['days'],
                    $seconds,
                );

                if (($result['protected'] ?? 0) > 0) {
                    $message .= sprintf(' — %d صف معدّل بإيد اتساب زي ما هو', (int) $result['protected']);
                }

                $message .= DeviceSyncRunner::unmatchedText($result['unmatched'] ?? []);

                $this->info(sprintf(
                    'Device #%d: %d new punches, %d day(s), %d protected, %d s.',
                    $device->id,
                    (int) ($result['new'] ?? 0),
                    (int) $result['days'],
                    (int) ($result['protected'] ?? 0),
                    $seconds,
                ));

                DeviceSyncRunner::rememberStatus(
                    $device,
                    DeviceSyncRunner::STATUS_OK,
                    mb_substr($message, 0, 250),
                    (int) ($result['new'] ?? 0),
                    (int) $result['days'],
                    (int) ($result['protected'] ?? 0),
                    $result['unmatched'] ?? [],
                );
            } catch (Throwable $e) {
                $failed++;
                report($e);
                $this->error("Device #{$device->id}: {$e->getMessage()}");
                DeviceSyncRunner::rememberStatus($device, DeviceSyncRunner::STATUS_FAILED, mb_substr($e->getMessage(), 0, 250));
            }
        }

        $this->info(sprintf('[%s] خلصت — أجهزة فشلت: %d من %d.', now()->format('Y-m-d H:i:s'), $failed, $devices->count()));

        return $failed > 0 && $failed === $devices->count() ? self::FAILURE : self::SUCCESS;
    }
}
