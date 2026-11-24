

    protected function schedule(Schedule $schedule)
        {
            $schedule->command('attendance:sync')
                ->everyFiveMinutes();
        }