<?php

namespace App\Exports;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromView;

class AttendanceDailyReportExport implements FromView
{
    public function __construct(
        protected string $companyName,
        protected string $periodLabel,
        protected Collection $rows,
        protected array $summary,
        protected object $reportService,
    ) {
    }

    public function view(): View
    {
        return view('exports.attendance-daily-report', [
            'companyName' => $this->companyName,
            'periodLabel' => $this->periodLabel,
            'rows' => $this->rows,
            'summary' => $this->summary,
            'reportService' => $this->reportService,
        ]);
    }
}
