<?php

namespace App\Domains\CrmCore\Actions;

use App\Domains\CrmCore\Services\LeadScoringService;
use App\Domains\System\Services\AuditLoggerService;
use App\Domains\System\Services\NumberSequenceGenerator;
use App\Models\Lead;
use App\Models\LeadPool;
use App\Models\Note;
use App\Models\User;
use App\Support\AppFormatter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ClaimLeadPoolAction
{
    public function __construct(
        private readonly NumberSequenceGenerator $sequenceGenerator,
        private readonly LeadScoringService $scoringService,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function claimToLead(LeadPool $pool, User $actor): Lead
    {
        $correlationId = (string) Str::uuid();

        return DB::transaction(function () use ($pool, $actor, $correlationId): Lead {
            /** @var LeadPool $locked */
            $locked = LeadPool::query()
                ->whereKey($pool->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($locked->status, ['claimed', 'converted', 'cancelled'], true)) {
                throw ValidationException::withMessages([
                    'status' => 'Bản ghi Ao cơ hội này đã được tiếp nhận hoặc đã chuyển đổi trước đó.',
                ]);
            }

            $lead = Lead::query()->create([
                'code' => $this->sequenceGenerator->next('lead'),
                'full_name' => $locked->full_name,
                'company_name' => $locked->company_name,
                'entity_type' => $locked->company_name ? 'organization' : 'individual',
                'phone' => $locked->phone,
                'normalized_phone' => AppFormatter::normalizePhone($locked->phone),
                'email' => $locked->email,
                'normalized_email' => AppFormatter::normalizeEmail($locked->email),
                'need' => $locked->need_description,
                'interested_products' => $locked->interested_products,
                'source_id' => $locked->source_id,
                'source_lead_pool_id' => $locked->id,
                'owner_id' => $actor->id,
                'assigned_to' => $actor->id,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
                'department_id' => $actor->department_id,
                'status' => 'uncontacted',
                'notes' => $locked->notes,
                'search_text_ascii' => AppFormatter::toAsciiSearchText(
                    implode(' ', array_filter([$locked->full_name, $locked->company_name, $locked->phone, $locked->email]))
                ),
            ]);

            $eval = $this->scoringService->evaluate($lead);
            $lead->update([
                'score' => $eval['score'],
                'rating' => $eval['rating'],
                'score_breakdown' => $eval['breakdown'],
            ]);

            if ($locked->notes) {
                Note::query()->create([
                    'notable_type' => Lead::class,
                    'notable_id' => $lead->id,
                    'content' => '[Từ Ao cơ hội '.$locked->code.'] '.$locked->notes,
                    'created_by' => $actor->id,
                ]);
            }

            foreach ($locked->noteEntries as $note) {
                Note::query()->create([
                    'notable_type' => Lead::class,
                    'notable_id' => $lead->id,
                    'content' => '[Từ Ao cơ hội '.$locked->code.'] '.$note->content,
                    'created_by' => $note->created_by ?? $actor->id,
                ]);
            }

            $oldStatus = $locked->status;
            $locked->update([
                'status' => 'converted',
                'assigned_to' => $actor->id,
                'updated_by' => $actor->id,
                'converted_to_type' => Lead::class,
                'converted_to_id' => $lead->id,
                'version' => $locked->version + 1,
            ]);

            $this->auditLogger->log(
                action: 'lead_pool.converted_to_lead',
                entity: $locked,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => 'converted', 'lead_id' => $lead->id, 'lead_code' => $lead->code],
                correlationId: $correlationId,
                actor: $actor,
            );

            return $lead;
        });
    }
}
