<?php

namespace App\Exports;

use App\Models\PayrollRun;
use App\Services\PayrollReportService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromView;

class PayrollReportExport implements FromView
{
    public function __construct(
        protected PayrollRun $run,
        protected Collection $items,
        protected array $summary,
        protected PayrollReportService $reportService,
    ) {
    }

    public function view(): View
    {
        return view('exports.payroll-report', [
            'run' => $this->run,
            'items' => $this->items,
            'summary' => $this->summary,
            'reportService' => $this->reportService,
        ]);
    }
}
