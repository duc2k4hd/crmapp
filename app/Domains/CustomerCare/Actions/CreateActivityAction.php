<?php

namespace App\Domains\CustomerCare\Actions;

use App\Domains\System\Services\AuditLoggerService;
use App\Models\Activity;
use App\Models\ActivityRelation;
use App\Models\ActivityReminder;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateActivityAction
{
    public function __construct(private readonly AuditLoggerService $auditLogger) {}

    /**
     * @param  array<string, mixed>  $payload
     * @param  list<array{type: class-string, id: int}>  $relations
     */
    public function execute(array $payload, array $relations, User $actor): Activity
    {
        $correlationId = (string) Str::uuid();

        return DB::transaction(function () use ($payload, $relations, $actor, $correlationId): Activity {
            $activity = Activity::query()->create([
                'type' => $payload['type'],
                'title' => trim((string) $payload['title']),
                'description' => $payload['description'] ?? null,
                'outcome' => $payload['outcome'] ?? null,
                'next_action' => $payload['next_action'] ?? null,
                'priority' => $payload['priority'] ?? 'normal',
                'status' => $payload['status'] ?? 'pending',
                'planned_date' => $payload['planned_date'] ?? now(config('crm.business_timezone'))->toDateString(),
                'due_date' => $payload['due_date'] ?? null,
                'started_at' => $payload['started_at'] ?? null,
                'ended_at' => $payload['ended_at'] ?? null,
                'completed_at' => ($payload['status'] ?? 'pending') === 'completed' ? now() : null,
                'duration_seconds' => $payload['duration_seconds'] ?? null,
                'call_direction' => $payload['call_direction'] ?? null,
                'phone_number' => $payload['phone_number'] ?? null,
                'owner_id' => $actor->id,
                'assigned_to' => $payload['assigned_to'] ?? $actor->id,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
                'department_id' => $actor->department_id,
            ]);

            foreach ($relations as $relation) {
                ActivityRelation::query()->firstOrCreate([
                    'activity_id' => $activity->id,
                    'relatable_type' => $relation['type'],
                    'relatable_id' => (int) $relation['id'],
                ]);

                if ($relation['type'] === Lead::class) {
                    Lead::query()->whereKey((int) $relation['id'])->update(['last_care_at' => now()]);
                }
            }

            if (! empty($payload['remind_at'])) {
                ActivityReminder::query()->create([
                    'activity_id' => $activity->id,
                    'remind_at' => $payload['remind_at'],
                    'channel' => 'in_app',
                ]);
            }

            $this->auditLogger->log(
                action: 'activity.created',
                entity: $activity,
                newValues: [
                    'type' => $activity->type,
                    'title' => $activity->title,
                    'relations_count' => count($relations),
                ],
                correlationId: $correlationId,
                actor: $actor,
            );

            return $activity->fresh(['relations']);
        });
    }
}
