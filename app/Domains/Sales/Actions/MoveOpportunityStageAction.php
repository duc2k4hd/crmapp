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

class MoveOpportunityStageAction
{
    public function __construct(
        private readonly OpportunityForecastService $forecastService,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function execute(
        Opportunity $opportunity,
        PipelineStage $targetStage,
        User $actor,
        ?string $reason = null,
        ?string $closeNote = null,
    ): Opportunity {
        $correlationId = (string) Str::uuid();

        return DB::transaction(function () use ($opportunity, $targetStage, $actor, $reason, $closeNote, $correlationId): Opportunity {
            /** @var Opportunity $locked */
            $locked = Opportunity::query()
                ->whereKey($opportunity->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'open') {
                throw ValidationException::withMessages([
                    'stage_id' => 'Cơ hội đã đóng không thể chuyển giai đoạn. Vui lòng mở lại cơ hội trước.',
                ]);
            }

            if ($targetStage->pipeline_id !== $locked->pipeline_id || ! $targetStage->is_active) {
                throw ValidationException::withMessages([
                    'stage_id' => 'Giai đoạn đích không thuộc quy trình bán hàng của cơ hội này.',
                ]);
            }

            if ($locked->stage_id === $targetStage->id) {
                return $locked;
            }

            $this->validateStageRequirements($locked, $targetStage);

            $newStatus = match ($targetStage->forecast_category) {
                'won' => 'won',
                'lost' => 'lost',
                default => 'open',
            };

            if ($newStatus === 'lost' && trim((string) $reason) === '') {
                throw ValidationException::withMessages([
                    'reason' => 'Bắt buộc nhập lý do thất bại khi đóng cơ hội thua.',
                ]);
            }

            $fromStageId = $locked->stage_id;
            $fromStatus = $locked->status;
            $enteredAt = $locked->stage_entered_at ?? $locked->created_at ?? now();
            $durationSeconds = (int) max(0, now()->getTimestamp() - $enteredAt->getTimestamp());

            $probability = (string) $targetStage->default_probability;
            $weighted = $this->forecastService->calculateWeightedValue((string) $locked->official_value, $probability);

            $updates = [
                'stage_id' => $targetStage->id,
                'status' => $newStatus,
                'win_probability' => $probability,
                'weighted_value' => $weighted,
                'stage_entered_at' => now(),
                'updated_by' => $actor->id,
                'version' => $locked->version + 1,
            ];

            if ($newStatus === 'won') {
                $updates['closed_at'] = now();
                $updates['won_reason'] = $reason ? trim($reason) : $locked->won_reason;
                $updates['close_note'] = $closeNote ?? $locked->close_note;
            } elseif ($newStatus === 'lost') {
                $updates['closed_at'] = now();
                $updates['lost_reason'] = trim((string) $reason);
                $updates['close_note'] = $closeNote ?? $locked->close_note;
            }

            $locked->update($updates);

            OpportunityStageHistory::query()->create([
                'opportunity_id' => $locked->id,
                'from_stage_id' => $fromStageId,
                'to_stage_id' => $targetStage->id,
                'from_status' => $fromStatus,
                'to_status' => $newStatus,
                'changed_by' => $actor->id,
                'changed_at' => now(),
                'duration_seconds_in_previous_stage' => $durationSeconds,
                'value_at_change' => $locked->official_value,
                'reason' => $reason ? trim($reason) : null,
            ]);

            $this->auditLogger->log(
                action: 'opportunity.stage_changed',
                entity: $locked,
                oldValues: ['stage_id' => $fromStageId, 'status' => $fromStatus],
                newValues: ['stage_id' => $targetStage->id, 'status' => $newStatus, 'weighted_value' => $weighted],
                reason: $reason,
                correlationId: $correlationId,
                actor: $actor,
            );

            return $locked->fresh(['stage', 'pipeline']);
        });
    }

    private function validateStageRequirements(Opportunity $opportunity, PipelineStage $targetStage): void
    {
        $requiredFields = is_array($targetStage->required_fields) ? $targetStage->required_fields : [];
        $missingFields = [];

        foreach ($requiredFields as $field) {
            $value = $opportunity->getAttribute((string) $field);
            if ($value === null || $value === '' || ($field === 'official_value' && bccomp((string) $value, '0', 2) <= 0)) {
                $missingFields[] = (string) $field;
            }
        }

        if ($missingFields !== []) {
            throw ValidationException::withMessages([
                'stage_id' => 'Cơ hội chưa đủ thông tin bắt buộc để chuyển sang giai đoạn "'.$targetStage->name.'": '.implode(', ', $missingFields).'.',
            ]);
        }

        $requiredChecklist = is_array($targetStage->required_checklist) ? $targetStage->required_checklist : [];
        if ($requiredChecklist !== []) {
            $completed = is_array($opportunity->checklist_progress) ? $opportunity->checklist_progress : [];
            $missingItems = array_diff($requiredChecklist, $completed);
            if ($missingItems !== []) {
                throw ValidationException::withMessages([
                    'stage_id' => 'Chưa hoàn thành checklist bắt buộc của giai đoạn "'.$targetStage->name.'": '.implode(', ', $missingItems).'.',
                ]);
            }
        }
    }
}
