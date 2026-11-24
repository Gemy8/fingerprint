<?php

namespace App\Console\Commands;

use App\Models\OfficialHoliday;
use Illuminate\Console\Command;

class SyncOfficialHolidaysCommand extends Command
{
    protected $signature = 'official-holidays:sync-impact';

    protected $description = 'Sync attendance and payroll data for all official holidays';

    public function handle(): int
    {
        $count = 0;

        OfficialHoliday::query()
            ->orderBy('company_id')
            ->orderBy('holiday_date')
            ->get()
            ->each(function (OfficialHoliday $holiday) use (&$count): void {
                $holiday->syncRelatedRecords();
                $count++;
            });

        $this->info('Synced official holidays: ' . $count);

        return self::SUCCESS;
    }
}
