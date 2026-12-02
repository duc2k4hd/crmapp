<?php

namespace App\Domains\Automation\Services;

use App\Domains\System\Services\AuditLoggerService;
use App\Models\ApprovalRequest;
use App\Models\ApprovalWorkflow;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class ApprovalEngineService
{
    public function __construct(
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function startRequest(ApprovalWorkflow $workflow, Model $entity, User $requester): ApprovalRequest
    {
        $steps = $workflow->steps_json ?? [];
        if ($steps === []) {
            throw ValidationException::withMessages(['workflow' => 'Quy trình phê duyệt chưa cấu hình bước duyệt.']);
        }

        $request = ApprovalRequest::query()->create([
            'workflow_id' => $workflow->id,
            'entity_type' => $entity::class,
            'entity_id' => $entity->getKey(),
            'current_step' => 1,
            'total_steps' => count($steps),
            'status' => 'pending',
            'requested_by' => $requester->id,
            'history_json' => [[
                'action' => 'submitted',
                'actor_id' => $requester->id,
                'actor_name' => $requester->name,
                'at' => now()->toDateTimeString(),
            ]],
        ]);

        $this->auditLogger->log('approval.started', $request, null, ['workflow_id' => $workflow->id, 'total_steps' => count($steps)], null, null, 'web', $requester);

        return $request;
    }

    public function approveStep(ApprovalRequest $request, User $approver, ?string $note = null): ApprovalRequest
    {
        if ($request->status !== 'pending') {
            throw ValidationException::withMessages(['status' => 'Yêu cầu phê duyệt không ở trạng thái chờ duyệt.']);
        }

        $history = $request->history_json ?? [];
        $history[] = [
            'step' => $request->current_step,
            'action' => 'approved',
            'actor_id' => $approver->id,
            'actor_name' => $approver->name,
            'note' => $note,
            'at' => now()->toDateTimeString(),
        ];

        $isFinalStep = $request->current_step >= $request->total_steps;

        $request->update([
            'current_step' => $isFinalStep ? $request->current_step : $request->current_step + 1,
            'status' => $isFinalStep ? 'approved' : 'pending',
            'completed_at' => $isFinalStep ? now() : null,
            'history_json' => $history,
        ]);

        $this->auditLogger->log('approval.step_approved', $request, null, [
            'status' => $request->status,
            'current_step' => $request->current_step,
        ], $note, null, 'web', $approver);

        return $request->fresh();
    }

    public function rejectStep(ApprovalRequest $request, string $reason, User $approver): ApprovalRequest
    {
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Bắt buộc nhập lý do từ chối phê duyệt.']);
        }

        if ($request->status !== 'pending') {
            throw ValidationException::withMessages(['status' => 'Yêu cầu phê duyệt không ở trạng thái chờ duyệt.']);
        }

        $history = $request->history_json ?? [];
        $history[] = [
            'step' => $request->current_step,
            'action' => 'rejected',
            'actor_id' => $approver->id,
            'actor_name' => $approver->name,
            'reason' => trim($reason),
            'at' => now()->toDateTimeString(),
        ];

        $request->update([
            'status' => 'rejected',
            'completed_at' => now(),
            'history_json' => $history,
        ]);

        $this->auditLogger->log('approval.rejected', $request, null, ['status' => 'rejected'], trim($reason), null, 'web', $approver);

        return $request->fresh();
    }
}
