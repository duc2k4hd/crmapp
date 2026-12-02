<?php

namespace App\Http\Controllers\Reporting;

use App\Domains\Reporting\Services\BusinessReportService;
use App\Http\Controllers\Controller;
use App\Models\SalesTarget;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SalesTargetController extends Controller
{
    public function __construct(
        private readonly BusinessReportService $reportService,
    ) {}

    public function index(): View
    {
        $targets = SalesTarget::query()->with('user')->orderByDesc('period_start')->orderByDesc('id')->get();

        $evaluated = $targets->map(fn (SalesTarget $t): array => [
            'target' => $t,
            'metrics' => $this->reportService->evaluateTarget($t),
        ]);

        return view('reports.targets', [
            'pageTitle' => 'Mục Tiêu Kinh Doanh (KPI) | CRM App',
            'evaluatedTargets' => $evaluated,
            'users' => User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'target_type' => ['required', 'in:sales_recognition,collected_amount,new_customers,won_opportunities'],
            'period_type' => ['required', 'in:monthly,quarterly,yearly,custom'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'user_id' => ['nullable', 'exists:users,id'],
            'target_value' => ['required', 'numeric', 'gt:0'],
        ]);

        SalesTarget::query()->create([
            'code' => 'KPI-'.now(config('crm.business_timezone'))->format('Y').'-'.strtoupper(Str::random(5)),
            'name' => trim($validated['name']),
            'target_type' => $validated['target_type'],
            'period_type' => $validated['period_type'],
            'period_start' => $validated['period_start'],
            'period_end' => $validated['period_end'],
            'user_id' => $validated['user_id'] ?? null,
            'target_value' => number_format((float) $validated['target_value'], 2, '.', ''),
            'status' => 'active',
            'created_by' => $request->user()->id,
            'version' => 1,
        ]);

        return back()->with('status', 'Đã tạo Mục tiêu KPI mới.');
    }
}
