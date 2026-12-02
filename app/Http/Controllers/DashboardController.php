<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Department;
use App\Models\Lead;
use App\Models\LeadPool;
use App\Models\NumberSequence;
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

        $businessStats = [
            'today_sales' => AppFormatter::money(0),
            'month_sales' => AppFormatter::money(0),
            'collected_amount' => AppFormatter::money(0),
            'receivable_balance' => AppFormatter::money(0),
            'overdue_receivable' => AppFormatter::money(0),
            'open_opportunities_count' => 0,
            'pipeline_value' => AppFormatter::money(0),
            'customers_count' => Customer::query()->whereNull('merged_into_id')->count(),
            'leads_count' => Lead::query()->where('status', '!=', 'converted')->count(),
            'lead_pools_pending' => LeadPool::query()->whereIn('status', ['new', 'pending'])->count(),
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
