<?php

namespace App\Exports;

use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromView;

class LoanSummaryReportExport implements FromView
{
    public function __construct(
        protected string $companyName,
        protected Carbon $asOfDate,
        protected Collection $rows,
        protected array $summary,
    ) {
    }

    public function view(): View
    {
        return view('exports.loan-summary-report', [
            'companyName' => $this->companyName,
            'asOfDate' => $this->asOfDate,
            'rows' => $this->rows,
            'summary' => $this->summary,
        ]);
    }
}
