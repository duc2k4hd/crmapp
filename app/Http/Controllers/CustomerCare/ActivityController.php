<?php

namespace App\Http\Controllers\CustomerCare;

use App\Domains\CustomerCare\Actions\CreateActivityAction;
use App\Domains\CustomerCare\Actions\RescheduleActivityPlannedDateAction;
use App\Domains\System\Services\AuditLoggerService;
use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Contact;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function __construct(private readonly AuditLoggerService $auditLogger) {}

    public function index(Request $request): View
    {
        $tab = (string) $request->query('tab', 'today');
        $type = trim((string) $request->query('type', ''));
        $search = trim((string) $request->query('search', ''));
        $today = now(config('crm.business_timezone'))->toDateString();
        $tomorrow = now(config('crm.business_timezone'))->addDay()->toDateString();

        $query = Activity::query()->with(['assignee', 'relations.relatable']);

        if ($search !== '') {
            $safeLike = '%'.addcslashes($search, '%_\\').'%';
            $query->where(function ($b) use ($safeLike): void {
                $b->where('title', 'like', $safeLike)
                    ->orWhere('description', 'like', $safeLike);
            });
        }

        if ($type !== '') {
            $query->where('type', $type);
        }

        match ($tab) {
            'today' => $query->whereNotIn('status', ['completed', 'cancelled'])
                ->whereDate('planned_date', $today),
            'tomorrow' => $query->whereNotIn('status', ['completed', 'cancelled'])
                ->whereDate('planned_date', $tomorrow),
            'upcoming' => $query->whereNotIn('status', ['completed', 'cancelled'])
                ->whereDate('planned_date', '>', $today),
            'overdue' => $query->whereNotIn('status', ['completed', 'cancelled'])
                ->whereNotNull('due_date')
                ->where('due_date', '<', now()),
            'completed' => $query->where('status', 'completed'),
            default => null,
        };

        $activities = $query->orderBy('planned_date')->orderByDesc('id')->paginate(25)->withQueryString();

        return view('crm.activities.index', [
            'pageTitle' => 'Công Việc & Hoạt Động | CRM App',
            'activities' => $activities,
            'tab' => $tab,
            'type' => $type,
            'search' => $search,
            'customers' => Customer::query()->whereNull('merged_into_id')->orderBy('name')->limit(50)->get(['id', 'code', 'name']),
            'opportunities' => Opportunity::query()->where('status', 'open')->orderByDesc('id')->limit(50)->get(['id', 'code', 'name']),
        ]);
    }

    public function calendar(Request $request): View
    {
        $monthParam = (string) $request->query('month', now(config('crm.business_timezone'))->format('Y-m'));
        $startOfMonth = now(config('crm.business_timezone'))->setDateFrom($monthParam.'-01')->startOfMonth();
        $endOfMonth = $startOfMonth->copy()->endOfMonth();

        $activities = Activity::query()
            ->with(['assignee', 'relations.relatable'])
            ->whereBetween('planned_date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->orderBy('planned_date')
            ->orderBy('due_date')
            ->get()
            ->groupBy(fn (Activity $a): string => $a->planned_date?->toDateString() ?? '');

        return view('crm.activities.calendar', [
            'pageTitle' => 'Lịch Làm Việc | CRM App',
            'startOfMonth' => $startOfMonth,
            'endOfMonth' => $endOfMonth,
            'activitiesByDate' => $activities,
        ]);
    }

    public function store(Request $request, CreateActivityAction $action): RedirectResponse
    {
        $validated = $request->validate([
            'type' => ['required', 'in:task,call,email,meeting,visit,care'],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'priority' => ['nullable', 'in:low,normal,high,urgent'],
            'status' => ['nullable', 'in:pending,in_progress,completed'],
            'planned_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'outcome' => ['nullable', 'string', 'max:255'],
            'next_action' => ['nullable', 'string', 'max:255'],
            'phone_number' => ['nullable', 'string', 'max:30'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'contact_id' => ['nullable', 'exists:contacts,id'],
            'lead_id' => ['nullable', 'exists:leads,id'],
            'opportunity_id' => ['nullable', 'exists:opportunities,id'],
        ]);

        $relations = [];
        if (! empty($validated['customer_id'])) {
            $relations[] = ['type' => Customer::class, 'id' => (int) $validated['customer_id']];
        }
        if (! empty($validated['contact_id'])) {
            $relations[] = ['type' => Contact::class, 'id' => (int) $validated['contact_id']];
        }
        if (! empty($validated['lead_id'])) {
            $relations[] = ['type' => Lead::class, 'id' => (int) $validated['lead_id']];
        }
        if (! empty($validated['opportunity_id'])) {
            $relations[] = ['type' => Opportunity::class, 'id' => (int) $validated['opportunity_id']];
        }

        /** @var User $actor */
        $actor = $request->user();
        $action->execute($validated, $relations, $actor);

        return back()->with('status', 'Đã tạo hoạt động mới.');
    }

    public function complete(Request $request, Activity $activity): RedirectResponse
    {
        $validated = $request->validate([
            'outcome' => ['nullable', 'string', 'max:255'],
        ]);

        $oldStatus = $activity->status;
        $activity->update([
            'status' => 'completed',
            'completed_at' => now(),
            'outcome' => $validated['outcome'] ?? $activity->outcome,
            'updated_by' => $request->user()->id,
            'version' => $activity->version + 1,
        ]);

        $this->auditLogger->log(
            action: 'activity.completed',
            entity: $activity,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => 'completed', 'outcome' => $activity->outcome],
            actor: $request->user(),
            request: $request,
        );

        return back()->with('status', 'Đã đánh dấu hoàn thành công việc.');
    }

    public function reschedule(
        Request $request,
        Activity $activity,
        RescheduleActivityPlannedDateAction $action,
    ): RedirectResponse {
        $validated = $request->validate([
            'planned_date' => ['required', 'date'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $action->execute($activity, $validated['planned_date'], $actor);

        return back()->with('status', 'Đã dời lịch xử lý (giữ nguyên hạn hoàn thành gốc).');
    }
}
