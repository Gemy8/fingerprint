<?php

namespace App\Filament\Resources\Employees\Concerns;

use App\Models\Employee;
use App\Models\EmployeeShiftSchedule;
use App\Models\Shift;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

trait HandlesShiftAssignments
{
    protected array $additionalShiftIds = [];

    protected ?array $shiftSchedule = null;

    protected bool $scheduleIsBeingManaged = false;

    protected function normalizeShiftIds(mixed $shiftIds, ?int $primaryShiftId = null): array
    {
        $ids = collect(is_array($shiftIds) ? $shiftIds : [])
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();

        if ($primaryShiftId) {
            $ids = $ids->reject(fn (int $id): bool => $id === $primaryShiftId)->values();
        }

        return $ids->all();
    }

    protected function shiftWorkingDays(mixed $shiftId): array
    {
        $all = ['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday'];
        $days = $shiftId ? Shift::query()->whereKey((int) $shiftId)->value('working_days') : null;
        $days = collect(is_array($days) ? $days : [])
            ->map(fn ($day) => strtolower((string) $day))
            ->filter(fn ($day) => in_array($day, $all, true))
            ->unique()
            ->values()
            ->all();

        return $days === [] ? $all : $days;
    }

    protected function storeAdditionalShiftIds(array $data): array
    {
        $mode = $data['shift_assignment_mode'] ?? 'legacy';

        if ($mode !== 'legacy') {
            $this->scheduleIsBeingManaged = true;
            $schedule = $mode === 'uniform'
                ? [[
                    'shift_id' => $data['uniform_shift_id'] ?? null,
                    'days' => $this->shiftWorkingDays($data['uniform_shift_id'] ?? null),
                ]]
                : ($mode === 'dated'
                    ? collect($data['dated_shift_schedule'] ?? [])->flatMap(fn (array $item) => collect($item['dates'] ?? [])
                        ->map(fn ($date) => [
                            'shift_id' => $item['shift_id'] ?? null,
                            'days' => [],
                            'start_date' => $date,
                            'end_date' => $date,
                        ]))->all()
                    : ($data['weekly_shift_schedule'] ?? []));

            $this->shiftSchedule = collect($schedule)
                ->map(fn (array $item): array => [
                    'shift_id' => (int) ($item['shift_id'] ?? 0),
                    'days' => collect($item['days'] ?? [])->map(fn ($day) => strtolower((string) $day))->unique()->values()->all(),
                    'start_date' => $item['start_date'] ?? null,
                    'end_date' => $item['end_date'] ?? null,
                ])
                ->filter(fn (array $item): bool => $item['shift_id'] > 0 && ($item['days'] !== [] || $item['start_date']))
                ->values()
                ->all();

            if ($this->shiftSchedule !== []) {
                $datedSchedules = collect($this->shiftSchedule)
                    ->filter(fn (array $item): bool => filled($item['start_date']))
                    ->sortBy('start_date')
                    ->values();
                if ($mode === 'dated' && $datedSchedules->pluck('start_date')->duplicates()->isNotEmpty()) {
                    throw ValidationException::withMessages([
                        'dated_shift_schedule' => 'تم اختيار هذا التاريخ في وردية أخرى. يرجى اختيار تاريخ مختلف.',
                    ]);
                }

                $ranges = $datedSchedules->values();
                foreach ($ranges as $i => $a) {
                    foreach ($ranges->slice($i + 1) as $b) {
                        if (EmployeeShiftSchedule::datedRangesOverlap(
                            Carbon::parse($a['start_date']), filled($a['end_date']) ? Carbon::parse($a['end_date']) : null,
                            Carbon::parse($b['start_date']), filled($b['end_date']) ? Carbon::parse($b['end_date']) : null,
                        )) {
                            throw ValidationException::withMessages([
                                $mode === 'dated' ? 'dated_shift_schedule' : 'weekly_shift_schedule' => 'فى فترتين ورديات متداخلتين. عدّل التواريخ بحيث لا تتقاطع.',
                            ]);
                        }
                    }
                }

                $duplicateDays = $mode === 'weekly' ? collect($this->shiftSchedule)->flatMap(fn (array $item) => $item['days'])
                    ->duplicates()->unique()->values() : collect();
                if ($duplicateDays->isNotEmpty()) {
                    throw ValidationException::withMessages([
                        'weekly_shift_schedule' => 'لا يمكن تعيين أكثر من وردية لليوم نفسه: '.$duplicateDays->implode('، '),
                    ]);
                }

                $data['shift_id'] = $this->shiftSchedule[0]['shift_id'];
                $this->additionalShiftIds = collect($this->shiftSchedule)->pluck('shift_id')->unique()
                    ->reject(fn (int $id): bool => $id === (int) $data['shift_id'])->values()->all();
            }
        }

        $this->additionalShiftIds = $this->normalizeShiftIds(
            $this->scheduleIsBeingManaged ? $this->additionalShiftIds : ($data['shift_ids'] ?? []),
            isset($data['shift_id']) ? (int) $data['shift_id'] : null,
        );

        unset($data['shift_ids'], $data['shift_assignment_mode'], $data['uniform_shift_id'], $data['weekly_shift_schedule'], $data['dated_shift_schedule']);

        return $data;
    }

    protected function syncAdditionalShifts(Employee $employee): void
    {
        $employee->shifts()->sync($this->additionalShiftIds);

        if ($this->shiftSchedule !== null) {
            $employee->shiftSchedules()->delete();
            $employee->shiftSchedules()->createMany($this->shiftSchedule);
        }
    }
}

