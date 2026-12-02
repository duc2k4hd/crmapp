<?php

namespace App\Domains\CustomerCare\Services;

use App\Domains\System\Services\AuditLoggerService;
use App\Domains\System\Services\NumberSequenceGenerator;
use App\Models\CareCard;
use App\Models\ConsultationCard;
use App\Models\Product;
use App\Models\SupportTicket;
use App\Models\TicketMessage;
use App\Models\User;
use App\Models\Warranty;
use App\Models\WarrantyClaim;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerCareService
{
    public function __construct(
        private readonly NumberSequenceGenerator $sequenceGenerator,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createCareCard(array $data, User $actor): CareCard
    {
        if (! empty($data['trigger_event_key'])) {
            $existing = CareCard::query()->where('trigger_event_key', $data['trigger_event_key'])->first();
            if ($existing !== null) {
                return $existing;
            }
        }

        $card = CareCard::query()->create([
            'code' => 'CS-'.now(config('crm.business_timezone'))->format('Y').'-'.strtoupper(Str::random(6)),
            'customer_id' => $data['customer_id'] ?? null,
            'contact_id' => $data['contact_id'] ?? null,
            'lead_id' => $data['lead_id'] ?? null,
            'order_id' => $data['order_id'] ?? null,
            'care_type' => (string) ($data['care_type'] ?? 'post_purchase'),
            'stage' => (string) ($data['stage'] ?? 'contacted'),
            'objective' => trim((string) $data['objective']),
            'summary' => $data['summary'] ?? null,
            'next_care_date' => $data['next_care_date'] ?? null,
            'owner_id' => $actor->id,
            'assigned_to' => $data['assigned_to'] ?? $actor->id,
            'status' => 'in_progress',
            'trigger_event_key' => $data['trigger_event_key'] ?? null,
            'version' => 1,
        ]);

        $this->auditLogger->log('care_card.created', $card, null, ['code' => $card->code], null, null, 'web', $actor);

        return $card;
    }

    public function completeCareCard(CareCard $card, string $outcome, User $actor): CareCard
    {
        $card->update([
            'status' => 'completed',
            'outcome' => trim($outcome),
            'version' => $card->version + 1,
        ]);

        $this->auditLogger->log('care_card.completed', $card, null, ['status' => 'completed'], trim($outcome), null, 'web', $actor);

        return $card;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createConsultationCard(array $data, User $actor): ConsultationCard
    {
        $card = ConsultationCard::query()->create([
            'code' => 'TV-'.now(config('crm.business_timezone'))->format('Y').'-'.strtoupper(Str::random(6)),
            'customer_id' => $data['customer_id'] ?? null,
            'contact_id' => $data['contact_id'] ?? null,
            'lead_id' => $data['lead_id'] ?? null,
            'care_card_id' => $data['care_card_id'] ?? null,
            'consultation_type' => (string) ($data['consultation_type'] ?? 'technical'),
            'subject' => trim((string) $data['subject']),
            'requirements' => $data['requirements'] ?? null,
            'solution_notes' => $data['solution_notes'] ?? null,
            'next_follow_up_at' => $data['next_follow_up_at'] ?? null,
            'owner_id' => $actor->id,
            'assigned_to' => $data['assigned_to'] ?? $actor->id,
            'status' => 'consulting',
            'version' => 1,
        ]);

        $this->auditLogger->log('consultation_card.created', $card, null, ['code' => $card->code], null, null, 'web', $actor);

        return $card;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createTicket(array $data, User $actor): SupportTicket
    {
        $priority = (string) ($data['priority'] ?? 'medium');
        [$firstRespHours, $resolutionHours] = match ($priority) {
            'urgent' => [1, 4],
            'high' => [2, 8],
            'low' => [8, 48],
            default => [4, 24],
        };

        $now = now();

        $ticket = SupportTicket::query()->create([
            'code' => $this->sequenceGenerator->next('ticket'),
            'customer_id' => (int) $data['customer_id'],
            'contact_id' => $data['contact_id'] ?? null,
            'order_id' => $data['order_id'] ?? null,
            'product_id' => $data['product_id'] ?? null,
            'serial_number' => $data['serial_number'] ?? null,
            'ticket_type' => (string) ($data['ticket_type'] ?? 'support'),
            'subject' => trim((string) $data['subject']),
            'description' => $data['description'] ?? null,
            'priority' => $priority,
            'owner_id' => $actor->id,
            'assigned_to' => $data['assigned_to'] ?? $actor->id,
            'first_response_due_at' => $now->copy()->addHours($firstRespHours),
            'resolution_due_at' => $now->copy()->addHours($resolutionHours),
            'status' => 'new',
            'version' => 1,
        ]);

        $this->auditLogger->log('ticket.created', $ticket, null, ['code' => $ticket->code, 'priority' => $priority], null, null, 'web', $actor);

        return $ticket;
    }

    public function replyTicket(SupportTicket $ticket, string $body, bool $isInternalNote, User $actor): TicketMessage
    {
        $message = TicketMessage::query()->create([
            'ticket_id' => $ticket->id,
            'sender_id' => $actor->id,
            'is_internal_note' => $isInternalNote,
            'body' => trim($body),
        ]);

        $updates = [];
        if (! $isInternalNote && $ticket->first_responded_at === null) {
            $updates['first_responded_at'] = now();
        }
        if ($ticket->status === 'new') {
            $updates['status'] = 'in_progress';
        }
        if ($updates !== []) {
            $ticket->update($updates);
        }

        return $message;
    }

    public function resolveTicket(SupportTicket $ticket, string $resolutionSummary, User $actor): SupportTicket
    {
        if (trim($resolutionSummary) === '') {
            throw ValidationException::withMessages(['resolution_summary' => 'Bắt buộc nhập tóm tắt kết quả xử lý khi đóng/giải quyết ticket.']);
        }

        $ticket->update([
            'status' => 'resolved',
            'resolution_summary' => trim($resolutionSummary),
            'resolved_at' => now(),
            'version' => $ticket->version + 1,
        ]);

        $this->auditLogger->log('ticket.resolved', $ticket, null, ['status' => 'resolved'], trim($resolutionSummary), null, 'web', $actor);

        return $ticket;
    }

    public function reopenTicket(SupportTicket $ticket, string $reason, User $actor): SupportTicket
    {
        if (! in_array($ticket->status, ['resolved', 'closed'], true)) {
            throw ValidationException::withMessages(['status' => 'Chỉ có thể mở lại ticket đã giải quyết hoặc đã đóng.']);
        }

        $ticket->update([
            'status' => 'in_progress',
            'reopen_count' => $ticket->reopen_count + 1,
            'resolved_at' => null,
            'closed_at' => null,
            'version' => $ticket->version + 1,
        ]);

        TicketMessage::query()->create([
            'ticket_id' => $ticket->id,
            'sender_id' => $actor->id,
            'is_internal_note' => true,
            'body' => 'Mở lại ticket: '.trim($reason),
        ]);

        $this->auditLogger->log('ticket.reopened', $ticket, null, ['reopen_count' => $ticket->reopen_count], trim($reason), null, 'web', $actor);

        return $ticket;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function issueWarranty(array $data, User $actor): Warranty
    {
        $product = Product::query()->findOrFail((int) $data['product_id']);
        $months = (int) ($data['warranty_months'] ?? ($product->warranty_months ?: 12));
        $startDate = $data['delivery_date'] ?? $data['purchase_date'] ?? now(config('crm.business_timezone'))->toDateString();
        $expiresAt = Carbon::parse($startDate)->addMonths(max(1, $months))->toDateString();

        $warranty = Warranty::query()->create([
            'code' => $this->sequenceGenerator->next('warranty'),
            'customer_id' => (int) $data['customer_id'],
            'order_id' => $data['order_id'] ?? null,
            'order_line_id' => $data['order_line_id'] ?? null,
            'delivery_id' => $data['delivery_id'] ?? null,
            'product_id' => $product->id,
            'serial_number' => trim((string) $data['serial_number']),
            'purchase_date' => $data['purchase_date'] ?? $startDate,
            'delivery_date' => $data['delivery_date'] ?? $startDate,
            'activated_at' => now(),
            'warranty_months' => $months,
            'expires_at' => $expiresAt,
            'policy_notes' => $data['policy_notes'] ?? null,
            'status' => 'active',
            'version' => 1,
        ]);

        $this->auditLogger->log('warranty.issued', $warranty, null, ['code' => $warranty->code, 'serial' => $warranty->serial_number], null, null, 'web', $actor);

        return $warranty;
    }

    public function createWarrantyClaim(Warranty $warranty, string $issueDescription, User $actor, ?int $ticketId = null): WarrantyClaim
    {
        $claim = WarrantyClaim::query()->create([
            'code' => 'BH-YC-'.now(config('crm.business_timezone'))->format('Y').'-'.strtoupper(Str::random(5)),
            'warranty_id' => $warranty->id,
            'ticket_id' => $ticketId,
            'received_at' => now(),
            'issue_description' => trim($issueDescription),
            'old_serial_snapshot' => $warranty->serial_number,
            'status' => 'received',
            'handled_by' => $actor->id,
        ]);

        $this->auditLogger->log('warranty_claim.created', $claim, null, ['code' => $claim->code], null, null, 'web', $actor);

        return $claim;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function completeWarrantyClaim(WarrantyClaim $claim, array $data, User $actor): WarrantyClaim
    {
        $action = (string) $data['handling_action'];

        if ($action === 'reject' && trim((string) ($data['rejection_reason'] ?? '')) === '') {
            throw ValidationException::withMessages(['rejection_reason' => 'Bắt buộc nhập lý do khi từ chối bảo hành.']);
        }

        if ($action === 'replace' && trim((string) ($data['replacement_serial_number'] ?? '')) === '') {
            throw ValidationException::withMessages(['replacement_serial_number' => 'Bắt buộc nhập số Serial mới khi đổi mới sản phẩm bảo hành.']);
        }

        return DB::transaction(function () use ($claim, $action, $data, $actor): WarrantyClaim {
            $newSerial = ! empty($data['replacement_serial_number']) ? trim((string) $data['replacement_serial_number']) : null;

            $claim->update([
                'handling_action' => $action,
                'inspection_result' => $data['inspection_result'] ?? null,
                'replacement_serial_number' => $newSerial,
                'rejection_reason' => $data['rejection_reason'] ?? null,
                'status' => $action === 'reject' ? 'rejected' : 'completed',
                'completed_at' => now(),
                'handled_by' => $actor->id,
            ]);

            // Đổi serial mới: cập nhật serial hiện hành trên phiếu bảo hành nhưng vẫn lưu old_serial_snapshot trên claim
            if ($action === 'replace' && $newSerial !== null) {
                $claim->warranty->update([
                    'serial_number' => $newSerial,
                    'version' => $claim->warranty->version + 1,
                ]);
            }

            $this->auditLogger->log('warranty_claim.completed', $claim, null, [
                'handling_action' => $action,
                'old_serial' => $claim->old_serial_snapshot,
                'new_serial' => $newSerial,
            ], null, null, 'web', $actor);

            return $claim->fresh();
        });
    }
}
