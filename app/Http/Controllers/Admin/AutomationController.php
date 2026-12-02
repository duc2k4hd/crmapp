<?php

namespace App\Http\Controllers\Admin;

use App\Domains\Automation\Services\CustomFieldService;
use App\Http\Controllers\Controller;
use App\Models\ApprovalWorkflow;
use App\Models\CustomField;
use App\Models\User;
use App\Models\WorkflowExecutionLog;
use App\Models\WorkflowRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AutomationController extends Controller
{
    public function __construct(
        private readonly CustomFieldService $customFieldService,
    ) {}

    public function index(): View
    {
        return view('admin.automation.index', [
            'pageTitle' => 'Tự Động Hóa, Phê Duyệt & Trường Tùy Chỉnh | CRM App',
            'workflowRules' => WorkflowRule::query()->orderBy('priority')->orderByDesc('id')->get(),
            'workflowLogs' => WorkflowExecutionLog::query()->with('rule')->orderByDesc('executed_at')->limit(15)->get(),
            'approvalWorkflows' => ApprovalWorkflow::query()->orderByDesc('id')->get(),
            'customFields' => CustomField::query()->orderBy('module')->orderBy('sort_order')->get(),
            'users' => User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function storeWorkflowRule(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'module' => ['required', 'in:lead,customer,opportunity,quotation,order,ticket'],
            'trigger_event' => ['required', 'in:created,updated,status_changed,amount_exceeded'],
            'condition_field' => ['nullable', 'string', 'max:64'],
            'condition_operator' => ['nullable', 'in:eq,neq,gt,gte,lt,lte,contains'],
            'condition_value' => ['nullable', 'string', 'max:120'],
            'action_type' => ['required', 'in:create_activity,create_care_card'],
            'action_title' => ['required', 'string', 'max:200'],
        ]);

        $conditions = [];
        if (! empty($validated['condition_field'])) {
            $conditions[] = [
                'field' => $validated['condition_field'],
                'operator' => $validated['condition_operator'] ?? 'eq',
                'value' => $validated['condition_value'] ?? '',
            ];
        }

        $action = $validated['action_type'] === 'create_care_card'
            ? ['type' => 'create_care_card', 'objective' => $validated['action_title']]
            : ['type' => 'create_activity', 'title' => $validated['action_title']];

        WorkflowRule::query()->create([
            'code' => 'WF-'.strtoupper(Str::random(6)),
            'name' => trim($validated['name']),
            'module' => $validated['module'],
            'trigger_event' => $validated['trigger_event'],
            'conditions_json' => $conditions,
            'actions_json' => [$action],
            'is_active' => true,
            'priority' => 100,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('status', 'Đã thêm Quy tắc tự động hóa (Workflow Rule).');
    }

    public function storeApprovalWorkflow(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'module' => ['required', 'in:quotation,order,sales_return,purchase_request,contract'],
            'condition_min_amount' => ['nullable', 'numeric', 'min:0'],
            'step1_approver_id' => ['required', 'exists:users,id'],
            'step2_approver_id' => ['nullable', 'exists:users,id'],
        ]);

        $steps = [
            ['step_order' => 1, 'approver_user_id' => (int) $validated['step1_approver_id'], 'label' => 'Cấp duyệt 1'],
        ];
        if (! empty($validated['step2_approver_id'])) {
            $steps[] = ['step_order' => 2, 'approver_user_id' => (int) $validated['step2_approver_id'], 'label' => 'Cấp duyệt 2'];
        }

        ApprovalWorkflow::query()->create([
            'code' => 'AP-'.strtoupper(Str::random(6)),
            'name' => trim($validated['name']),
            'module' => $validated['module'],
            'condition_min_amount' => number_format((float) ($validated['condition_min_amount'] ?? 0), 2, '.', ''),
            'steps_json' => $steps,
            'is_active' => true,
            'created_by' => $request->user()->id,
        ]);

        return back()->with('status', 'Đã tạo Quy trình phê duyệt đa cấp.');
    }

    public function storeCustomField(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'module' => ['required', 'in:lead,customer,contact,opportunity,product,quotation,order'],
            'field_key' => ['required', 'string', 'max:64'],
            'label' => ['required', 'string', 'max:120'],
            'field_type' => ['required', 'in:text,number,date,select,boolean'],
            'is_required' => ['nullable', 'boolean'],
        ]);

        $this->customFieldService->defineField($validated);

        return back()->with('status', 'Đã tạo Trường tùy chỉnh mới.');
    }
}
