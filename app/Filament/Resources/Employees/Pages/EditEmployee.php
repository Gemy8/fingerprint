<?php

namespace App\Filament\Resources\Employees\Pages;

use App\Filament\Resources\Employees\Concerns\HandlesShiftAssignments;
use App\Filament\Resources\Employees\EmployeeResource;
use App\Filament\Resources\Employees\EmployeesStyle;
use App\Services\LocationAssignmentService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditEmployee extends EditRecord
{
    use HandlesShiftAssignments;

    protected static string $resource = EmployeeResource::class;

    public function boot(): void
    {
        EmployeesStyle::register();
    }

    protected function getSaveFormAction(): Action
    {
        return parent::getSaveFormAction()->extraAttributes(['class' => 'rb-primary']);
    }

    protected function getCancelFormAction(): Action
    {
        return parent::getCancelFormAction()->extraAttributes(['class' => 'rb-cancel']);
    }

    /** @var array<int, int> */
    protected array $pendingLocationIds = [];

    protected bool $locationIdsSubmitted = false;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        $record = $this->getRecord();

        $data['location_ids'] = app(LocationAssignmentService::class)->assignedLocationIds($record);

        $data['shift_ids'] = $record
            ->shifts()
            ->pluck('shifts.id')
            ->reject(fn ($id) => (int) $id === (int) $record->shift_id)
            ->values()
            ->all();

        $schedules = $record->shiftSchedules()->get(['shift_id', 'days', 'start_date', 'end_date']);
        if ($schedules->isNotEmpty()) {
            $datedSchedules = $schedules->filter(fn ($schedule) => $schedule->start_date !== null);
            $isUniform = false;
            if ($datedSchedules->isEmpty() && $schedules->count() === 1) {
                $days = collect($schedules->first()->days ?? [])->sort()->values()->all();
                $isUniform = count($days) === 7
                    || $days === collect($this->shiftWorkingDays($schedules->first()->shift_id))->sort()->values()->all();
            }
            $data['shift_assignment_mode'] = $datedSchedules->isNotEmpty() ? 'dated' : ($isUniform ? 'uniform' : 'weekly');
            $data['uniform_shift_id'] = $isUniform ? $schedules->first()->shift_id : null;
            $data['weekly_shift_schedule'] = $isUniform || $datedSchedules->isNotEmpty() ? [] : $schedules->map(fn ($schedule) => [
                'shift_id' => $schedule->shift_id,
                'days' => $schedule->days,
            ])->all();
            $data['dated_shift_schedule'] = $datedSchedules
                ->groupBy('shift_id')
                ->map(fn ($items) => [
                    'shift_id' => $items->first()->shift_id,
                    'dates' => $items->flatMap(function ($schedule): array {
                        $start = $schedule->start_date->copy();
                        $end = ($schedule->end_date ?? $schedule->start_date)->copy();
                        $dates = [];

                        while ($start->lessThanOrEqualTo($end)) {
                            $dates[] = $start->toDateString();
                            $start->addDay();
                        }

                        return $dates;
                    })->unique()->values()->all(),
                ])
                ->values()
                ->all();
        } else {
            $data['shift_assignment_mode'] = 'legacy';
        }

        return $data;
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->locationIdsSubmitted = array_key_exists('location_ids', $data);
        $this->pendingLocationIds = array_map('intval', (array) ($data['location_ids'] ?? []));

        unset($data['location_ids']);

        return $this->storeAdditionalShiftIds($data);
    }

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make()->extraAttributes(['class' => 'rb-soft']),
            DeleteAction::make()->extraAttributes(['class' => 'rb-danger']),
        ];
    }

    protected function afterSave(): void
    {
        $this->syncAdditionalShifts($this->record);

        if ($this->locationIdsSubmitted) {
            app(LocationAssignmentService::class)->syncEmployeeLocations($this->record, $this->pendingLocationIds);
        }
    }
}



