<?php

namespace App\Exports;

use App\Models\PayrollRun;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromView;

class DepartmentCostReportExport implements FromView
{
    public function __construct(
        protected PayrollRun $run,
        protected Collection $rows,
        protected array $summary,
    ) {
    }

    public function view(): View
    {
        return view('exports.department-cost-report', [
            'run' => $this->run,
            'rows' => $this->rows,
            'summary' => $this->summary,
        ]);
    }
}
