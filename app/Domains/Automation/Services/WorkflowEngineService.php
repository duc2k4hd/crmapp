<?php

namespace App\Domains\Automation\Services;

use App\Domains\CustomerCare\Services\CustomerCareService;
use App\Models\Activity;
use App\Models\User;
use App\Models\WorkflowExecutionLog;
use App\Models\WorkflowRule;
use Illuminate\Database\Eloquent\Model;

class WorkflowEngineService
{
    public function __construct(
        private readonly CustomerCareService $careService,
    ) {}

    /**
     * Evaluate and execute active workflow rules safely (no eval(), loop-safe via idempotency_key).
     *
     * @param  array<string, mixed>  $context
     * @return list<WorkflowExecutionLog>
     */
    public function dispatch(string $module, string $triggerEvent, Model $entity, array $context, User $actor, string $eventNonce): array
    {
        $rules = WorkflowRule::query()
            ->where('module', $module)
            ->where('trigger_event', $triggerEvent)
            ->where('is_active', true)
            ->orderBy('priority')
            ->get();

        $logs = [];

        foreach ($rules as $rule) {
            $idemKey = "wf-{$rule->id}-".class_basename($entity)."-{$entity->getKey()}-{$triggerEvent}-{$eventNonce}";
            if (WorkflowExecutionLog::query()->where('idempotency_key', $idemKey)->exists()) {
                continue;
            }

            if (! $this->matchesConditions($rule->conditions_json ?? [], $context)) {
                continue;
            }

            $results = [];
            foreach ($rule->actions_json ?? [] as $action) {
                $results[] = $this->executeAction($action, $entity, $context, $actor, $idemKey);
            }

            $logs[] = WorkflowExecutionLog::query()->create([
                'workflow_rule_id' => $rule->id,
                'entity_type' => $entity::class,
                'entity_id' => $entity->getKey(),
                'trigger_event' => $triggerEvent,
                'idempotency_key' => $idemKey,
                'status' => 'executed',
                'result_json' => $results,
                'executed_at' => now(),
            ]);
        }

        return $logs;
    }

    /**
     * Safe operator-whitelisted condition evaluator (zero eval).
     *
     * @param  list<array{field: string, operator: string, value: mixed}>  $conditions
     * @param  array<string, mixed>  $context
     */
    public function matchesConditions(array $conditions, array $context): bool
    {
        foreach ($conditions as $cond) {
            $field = (string) ($cond['field'] ?? '');
            $op = (string) ($cond['operator'] ?? 'eq');
            $expected = $cond['value'] ?? null;
            $actual = $context[$field] ?? null;

            $passed = match ($op) {
                'eq' => (string) $actual === (string) $expected,
                'neq' => (string) $actual !== (string) $expected,
                'gt' => is_numeric($actual) && is_numeric($expected) && bccomp((string) $actual, (string) $expected, 4) > 0,
                'gte' => is_numeric($actual) && is_numeric($expected) && bccomp((string) $actual, (string) $expected, 4) >= 0,
                'lt' => is_numeric($actual) && is_numeric($expected) && bccomp((string) $actual, (string) $expected, 4) < 0,
                'lte' => is_numeric($actual) && is_numeric($expected) && bccomp((string) $actual, (string) $expected, 4) <= 0,
                'contains' => str_contains(mb_strtolower((string) $actual), mb_strtolower((string) $expected)),
                default => false,
            };

            if (! $passed) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $action
     * @param  array<string, mixed>  $context
     * @return array<string, mixed>
     */
    private function executeAction(array $action, Model $entity, array $context, User $actor, string $idemKey): array
    {
        $type = (string) ($action['type'] ?? '');

        if ($type === 'create_care_card') {
            $card = $this->careService->createCareCard([
                'customer_id' => $context['customer_id'] ?? null,
                'order_id' => $context['order_id'] ?? null,
                'care_type' => (string) ($action['care_type'] ?? 'post_purchase'),
                'objective' => (string) ($action['objective'] ?? 'Chăm sóc tự động từ Workflow'),
                'trigger_event_key' => $idemKey,
            ], $actor);

            return ['action' => $type, 'care_card_id' => $card->id];
        }

        if ($type === 'create_activity') {
            $activity = Activity::query()->create([
                'type' => (string) ($action['activity_type'] ?? 'task'),
                'title' => (string) ($action['title'] ?? 'Nhiệm vụ tự động từ Workflow'),
                'planned_date' => now(config('crm.business_timezone'))->toDateString(),
                'due_date' => now()->addDays((int) ($action['due_in_days'] ?? 1)),
                'priority' => (string) ($action['priority'] ?? 'medium'),
                'status' => 'open',
                'owner_id' => $actor->id,
                'assigned_to' => $actor->id,
                'created_by' => $actor->id,
            ]);

            return ['action' => $type, 'activity_id' => $activity->id];
        }

        return ['action' => $type, 'status' => 'ignored'];
    }
}
