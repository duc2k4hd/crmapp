<?php

namespace App\Domains\CustomerCare\Actions;

use App\Domains\System\Services\AuditLoggerService;
use App\Models\Activity;
use App\Models\User;

class RescheduleActivityPlannedDateAction
{
    public function __construct(private readonly AuditLoggerService $auditLogger) {}

    /**
     * Move planned_date without altering the original due_date.
     */
    public function execute(Activity $activity, string $newPlannedDate, User $actor): Activity
    {
        $oldPlannedDate = $activity->planned_date?->toDateString();

        $activity->update([
            'planned_date' => $newPlannedDate,
            'updated_by' => $actor->id,
            'version' => $activity->version + 1,
        ]);

        $this->auditLogger->log(
            action: 'activity.rescheduled',
            entity: $activity,
            oldValues: ['planned_date' => $oldPlannedDate, 'due_date' => $activity->due_date?->toDateTimeString()],
            newValues: ['planned_date' => $newPlannedDate, 'due_date' => $activity->due_date?->toDateTimeString()],
            actor: $actor,
        );

        return $activity;
    }
}
