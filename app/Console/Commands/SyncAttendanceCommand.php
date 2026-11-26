<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\Device;
use App\Services\DeviceAttendanceSyncService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Throwable;

class SyncAttendanceCommand extends Command
{
    protected $signature = 'attendance:sync
        {--company= : Only this company id}
        {--device= : Only this device id}
        {--days= : Only import punches from the last N days (default: config hr.sync_days_back)}';

    protected $description = 'Pull punches from every active fingerprint device and process attendance (scheduled every 5 minutes).';

    public function handle(DeviceAttendanceSyncService $sync): int
    {
        $days = max(1, (int) ($this->option('days') ?: config('hr.sync_days_back', 3)));
        $since = now()->subDays($days)->startOfDay();

        $devices = Device::query()
            ->withoutGlobalScopes()
            ->where('status', true)
            ->when($this->option('company'), fn ($q, $id) => $q->where('company_id', (int) $id))
            ->when($this->option('device'), fn ($q, $id) => $q->whereKey((int) $id))
            ->orderBy('id')
            ->get();

        if ($devices->isEmpty()) {
            $this->warn('No active devices to sync.');

            return self::SUCCESS;
        }

        $failed = 0;

        foreach ($devices as $device) {
            $company = Company::query()->withoutGlobalScopes()->find($device->company_id);

            if (! $company || ! $company->status || ! $company->isSubscriptionValid()) {
                $this->line("Device #{$device->id}: skipped (company inactive or subscription expired).");
                $this->record($device, 'skipped', 'الشركة غير نشطة أو الاشتراك منتهي');

                continue;
            }

            try {
                $response = $sync->fetchDeviceLogs($device);

                if (! $response['ok']) {
                    $failed++;
                    $this->error("Device #{$device->id} ({$device->ip_address}): {$response['message']}");
                    $this->record($device, 'failed', $response['message']);

                    continue;
                }

                $logs = array_values(array_filter(
                    $response['logs'],
                    fn ($log): bool => filled($log['timestamp'] ?? null) && Carbon::parse($log['timestamp'])->greaterThanOrEqualTo($since)
                ));

                $result = $sync->syncDevice($device, $logs);
                $this->info("Device #{$device->id}: {$result['imported']} punches, {$result['days']} day(s) processed.");
                $this->record($device, 'ok', "{$result['imported']} بصمة");
            } catch (Throwable $e) {
                $failed++;
                report($e);
                $this->error("Device #{$device->id}: {$e->getMessage()}");
                $this->record($device, 'failed', mb_substr($e->getMessage(), 0, 250));
            }
        }

        return $failed > 0 && $failed === $devices->count() ? self::FAILURE : self::SUCCESS;
    }

    private function record(Device $device, string $status, string $message): void
    {
        $device->forceFill([
            'last_synced_at' => now(),
            'last_sync_status' => $status,
            'last_sync_message' => $message,
        ])->saveQuietly();
    }
}
