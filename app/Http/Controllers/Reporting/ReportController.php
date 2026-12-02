<?php

namespace App\Http\Controllers\Reporting;

use App\Domains\Reporting\Services\BusinessReportService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(
        private readonly BusinessReportService $reportService,
    ) {}

    public function index(Request $request): View
    {
        $now = now(config('crm.business_timezone'));
        $from = (string) $request->query('from', $now->copy()->startOfMonth()->toDateString());
        $to = (string) $request->query('to', $now->copy()->endOfMonth()->toDateString());

        return view('reports.index', [
            'pageTitle' => 'Trung Tâm Báo Cáo Kinh Doanh | CRM App',
            'from' => $from,
            'to' => $to,
            'summary' => $this->reportService->executiveSummary($from, $to),
        ]);
    }
}
