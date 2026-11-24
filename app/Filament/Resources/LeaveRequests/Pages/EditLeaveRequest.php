<?php

namespace App\Filament\Resources\LeaveRequests\Pages;

use App\Filament\Resources\LeaveRequests\LeaveRequestResource;
use Carbon\Carbon;
use Filament\Resources\Pages\EditRecord;

class EditLeaveRequest extends EditRecord
{
    protected static string $resource = LeaveRequestResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $start = Carbon::parse($data['start_date']);
        $end = Carbon::parse($data['end_date']);
        $data['days_count'] = max(0, $start->diffInDays($end) + 1);

        if (($data['leave_type'] ?? '') === 'permission' && ! empty($data['start_time']) && ! empty($data['end_time'])) {
            $from = Carbon::parse($data['start_date'] . ' ' . $data['start_time']);
            $to = Carbon::parse($data['end_date'] . ' ' . $data['end_time']);
            $data['minutes_count'] = max(0, $from->diffInMinutes($to));
            $data['days_count'] = 0;
        }

        if (($data['status'] ?? 'pending') === 'approved' && ! $this->record->approved_at) {
            $data['approved_by'] = auth()->id();
            $data['approved_at'] = now();
        }

        if (($data['status'] ?? 'pending') === 'pending') {
            $data['approved_by'] = null;
            $data['approved_at'] = null;
        }

        return $data;
    }
}

