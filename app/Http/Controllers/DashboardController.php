<?php

namespace App\Http\Controllers;

use App\Domains\Reporting\Services\BusinessReportService;
use App\Models\Activity;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Department;
use App\Models\Lead;
use App\Models\LeadPool;
use App\Models\NumberSequence;
use App\Models\Opportunity;
use App\Models\User;
use App\Support\AppFormatter;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $recentActivities = AuditLog::query()
            ->with('actor')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        $openOpp = Opportunity::query()
            ->where('status', 'open')
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(official_value), 0) as pipeline_sum, COALESCE(SUM(weighted_value), 0) as forecast_sum')
            ->first();

        $nowTz = now(config('crm.business_timezone'));
        $today = $nowTz->toDateString();
        $monthStart = $nowTz->copy()->startOfMonth()->toDateString();
        $monthEnd = $nowTz->copy()->endOfMonth()->toDateString();

        $reportService = app(BusinessReportService::class);
        $recSummary = $reportService->receivableSummary($today);

        $businessStats = [
            'today_sales' => AppFormatter::money($reportService->netSalesInPeriod($today, $today)),
            'month_sales' => AppFormatter::money($reportService->netSalesInPeriod($monthStart, $monthEnd)),
            'collected_amount' => AppFormatter::money($reportService->collectedInPeriod($monthStart, $monthEnd)),
            'receivable_balance' => AppFormatter::money($recSummary['total_receivable']),
            'overdue_receivable' => AppFormatter::money($recSummary['overdue_receivable']),
            'open_opportunities_count' => (int) ($openOpp?->cnt ?? 0),
            'pipeline_value' => AppFormatter::money($openOpp?->pipeline_sum ?? 0),
            'weighted_forecast' => AppFormatter::money($openOpp?->forecast_sum ?? 0),
            'customers_count' => Customer::query()->whereNull('merged_into_id')->count(),
            'leads_count' => Lead::query()->where('status', '!=', 'converted')->count(),
            'lead_pools_pending' => LeadPool::query()->whereIn('status', ['new', 'pending'])->count(),
            'today_tasks_count' => Activity::query()->whereNotIn('status', ['completed', 'cancelled'])->whereDate('planned_date', $today)->count(),
            'overdue_tasks_count' => Activity::query()->whereNotIn('status', ['completed', 'cancelled'])->whereNotNull('due_date')->where('due_date', '<', now())->count(),
        ];

        $systemReadiness = [
            'users_count' => User::query()->where('is_active', true)->count(),
            'departments_count' => Department::query()->where('is_active', true)->count(),
            'sequences_count' => NumberSequence::query()->count(),
            'unread_notifications' => $user->unreadNotifications()->count(),
            'audit_logs_count' => AuditLog::query()->count(),
        ];

        return view('dashboard.index', [
            'pageTitle' => config('crm.titles.dashboard'),
            'businessStats' => $businessStats,
            'systemReadiness' => $systemReadiness,
            'recentActivities' => $recentActivities,
        ]);
    }
}
