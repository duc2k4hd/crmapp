<?php

namespace App\Domains\Sales\Actions;

use App\Domains\Sales\Services\OpportunityForecastService;
use App\Domains\System\Services\AuditLoggerService;
use App\Models\Opportunity;
use App\Models\OpportunityStageHistory;
use App\Models\PipelineStage;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReopenOpportunityAction
{
    public function __construct(
        private readonly OpportunityForecastService $forecastService,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function execute(Opportunity $opportunity, string $reason, User $actor, ?int $targetStageId = null): Opportunity
    {
        if (trim($reason) === '') {
            throw ValidationException::withMessages([
                'reason' => 'Bắt buộc nhập lý do mở lại cơ hội.',
            ]);
        }

        $correlationId = (string) Str::uuid();

        return DB::transaction(function () use ($opportunity, $reason, $actor, $targetStageId, $correlationId): Opportunity {
            /** @var Opportunity $locked */
            $locked = Opportunity::query()
                ->whereKey($opportunity->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status === 'open') {
                throw ValidationException::withMessages([
                    'status' => 'Cơ hội đang ở trạng thái mở.',
                ]);
            }

            $stage = $targetStageId !== null
                ? PipelineStage::query()
                    ->where('pipeline_id', $locked->pipeline_id)
                    ->where('forecast_category', 'open')
                    ->find($targetStageId)
                : PipelineStage::query()
                    ->where('pipeline_id', $locked->pipeline_id)
                    ->where('forecast_category', 'open')
                    ->orderBy('sort_order')
                    ->first();

            if ($stage === null) {
                throw ValidationException::withMessages([
                    'stage_id' => 'Không tìm thấy giai đoạn mở hợp lệ trong quy trình.',
                ]);
            }

            $fromStageId = $locked->stage_id;
            $fromStatus = $locked->status;
            $probability = (string) $stage->default_probability;
            $weighted = $this->forecastService->calculateWeightedValue((string) $locked->official_value, $probability);

            $locked->update([
                'stage_id' => $stage->id,
                'status' => 'open',
                'closed_at' => null,
                'win_probability' => $probability,
                'weighted_value' => $weighted,
                'stage_entered_at' => now(),
                'updated_by' => $actor->id,
                'version' => $locked->version + 1,
            ]);

            OpportunityStageHistory::query()->create([
                'opportunity_id' => $locked->id,
                'from_stage_id' => $fromStageId,
                'to_stage_id' => $stage->id,
                'from_status' => $fromStatus,
                'to_status' => 'open',
                'changed_by' => $actor->id,
                'changed_at' => now(),
                'duration_seconds_in_previous_stage' => 0,
                'value_at_change' => $locked->official_value,
                'reason' => trim($reason),
            ]);

            $this->auditLogger->log(
                action: 'opportunity.reopened',
                entity: $locked,
                oldValues: ['stage_id' => $fromStageId, 'status' => $fromStatus],
                newValues: ['stage_id' => $stage->id, 'status' => 'open'],
                reason: trim($reason),
                correlationId: $correlationId,
                actor: $actor,
            );

            return $locked->fresh(['stage', 'pipeline']);
        });
    }
}
