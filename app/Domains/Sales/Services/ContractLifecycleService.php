<?php

namespace App\Domains\Sales\Services;

use App\Domains\System\Services\AuditLoggerService;
use App\Domains\System\Services\NumberSequenceGenerator;
use App\Models\Contract;
use App\Models\ContractAmendment;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use App\Support\AppFormatter;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ContractLifecycleService
{
    public function __construct(
        private readonly NumberSequenceGenerator $sequenceGenerator,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function save(array $data, User $actor, ?Contract $existing = null): Contract
    {
        $customer = Customer::query()->findOrFail((int) $data['customer_id']);

        return DB::transaction(function () use ($data, $customer, $actor, $existing): Contract {
            $payload = [
                'contract_number' => trim((string) $data['contract_number']),
                'title' => trim((string) $data['title']),
                'contract_type' => (string) ($data['contract_type'] ?? 'one_time'),
                'customer_id' => $customer->id,
                'representative_contact_id' => ! empty($data['representative_contact_id']) ? (int) $data['representative_contact_id'] : null,
                'opportunity_id' => ! empty($data['opportunity_id']) ? (int) $data['opportunity_id'] : null,
                'quotation_id' => ! empty($data['quotation_id']) ? (int) $data['quotation_id'] : null,
                'signed_date' => $data['signed_date'] ?? null,
                'effective_date' => $data['effective_date'] ?? null,
                'expiry_date' => $data['expiry_date'] ?? null,
                'currency_code' => (string) ($data['currency_code'] ?? 'VND'),
                'total_value' => number_format((float) ($data['total_value'] ?? 0), 2, '.', ''),
                'payment_terms' => $data['payment_terms'] ?? null,
                'delivery_terms' => $data['delivery_terms'] ?? null,
                'warranty_terms' => $data['warranty_terms'] ?? null,
                'note' => $data['note'] ?? null,
                'updated_by' => $actor->id,
            ];

            if ($existing === null) {
                $code = $this->sequenceGenerator->next('contract');
                $contract = Contract::query()->create(array_merge($payload, [
                    'code' => $code,
                    'owner_id' => $actor->id,
                    'assigned_to' => $actor->id,
                    'created_by' => $actor->id,
                    'department_id' => $actor->department_id,
                    'status' => 'draft',
                    'search_text_ascii' => AppFormatter::toAsciiSearchText($code.' '.$payload['contract_number'].' '.$payload['title'].' '.$customer->name),
                    'version' => 1,
                ]));
            } else {
                $contract = $existing;
                $contract->update(array_merge($payload, [
                    'search_text_ascii' => AppFormatter::toAsciiSearchText($contract->code.' '.$payload['contract_number'].' '.$payload['title'].' '.$customer->name),
                    'version' => $contract->version + 1,
                ]));
            }

            $this->auditLogger->log(
                $existing === null ? 'contract.created' : 'contract.updated',
                $contract,
                null,
                ['code' => $contract->code, 'contract_number' => $contract->contract_number],
                null,
                null,
                'web',
                $actor,
            );

            return $contract;
        });
    }

    public function sign(Contract $contract, ?string $signedDate, User $actor): Contract
    {
        if (! in_array($contract->status, ['draft', 'pending_approval', 'pending_signature'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Hợp đồng không ở trạng thái cho phép xác nhận ký kết.',
            ]);
        }

        $today = now(config('crm.business_timezone'))->toDateString();

        $contract->update([
            'status' => 'active',
            'signed_date' => $signedDate ?: ($contract->signed_date?->toDateString() ?? $today),
            'effective_date' => $contract->effective_date?->toDateString() ?? $today,
            'approved_by' => $actor->id,
            'approved_at' => now(),
            'updated_by' => $actor->id,
            'version' => $contract->version + 1,
        ]);

        $this->auditLogger->log('contract.signed', $contract, null, ['status' => 'active'], null, null, 'web', $actor);

        return $contract;
    }

    public function liquidate(Contract $contract, User $actor): Contract
    {
        if ($contract->status !== 'active') {
            throw ValidationException::withMessages([
                'status' => 'Chỉ có thể thanh lý hợp đồng đang hiệu lực.',
            ]);
        }

        $contract->update([
            'status' => 'liquidated',
            'updated_by' => $actor->id,
            'version' => $contract->version + 1,
        ]);

        $this->auditLogger->log('contract.liquidated', $contract, ['status' => 'active'], ['status' => 'liquidated'], null, null, 'web', $actor);

        return $contract;
    }

    public function terminate(Contract $contract, string $reason, User $actor): Contract
    {
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Bắt buộc nhập lý do chấm dứt hợp đồng.']);
        }

        if (! in_array($contract->status, ['active', 'pending_signature', 'draft'], true)) {
            throw ValidationException::withMessages(['status' => 'Trạng thái hiện tại không thể chấm dứt.']);
        }

        $contract->update([
            'status' => 'terminated',
            'termination_reason' => trim($reason),
            'updated_by' => $actor->id,
            'version' => $contract->version + 1,
        ]);

        $this->auditLogger->log('contract.terminated', $contract, null, ['status' => 'terminated'], trim($reason), null, 'web', $actor);

        return $contract;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function addAmendment(Contract $contract, array $data, User $actor): ContractAmendment
    {
        return DB::transaction(function () use ($contract, $data, $actor): ContractAmendment {
            $delta = number_format((float) ($data['value_delta'] ?? 0), 2, '.', '');

            $amendment = ContractAmendment::query()->create([
                'contract_id' => $contract->id,
                'amendment_number' => trim((string) $data['amendment_number']),
                'title' => trim((string) $data['title']),
                'signed_date' => $data['signed_date'] ?? null,
                'effective_date' => $data['effective_date'] ?? null,
                'value_delta' => $delta,
                'new_expiry_date' => $data['new_expiry_date'] ?? null,
                'content' => $data['content'] ?? null,
                'created_by' => $actor->id,
            ]);

            $updates = [
                'total_value' => bcadd((string) $contract->total_value, $delta, 2),
                'updated_by' => $actor->id,
                'version' => $contract->version + 1,
            ];

            if (! empty($data['new_expiry_date'])) {
                $updates['expiry_date'] = $data['new_expiry_date'];
            }

            $contract->update($updates);

            $this->auditLogger->log(
                'contract.amendment_added',
                $contract,
                null,
                ['amendment_number' => $amendment->amendment_number, 'value_delta' => $delta],
                null,
                null,
                'web',
                $actor,
            );

            return $amendment;
        });
    }

    public function linkOrder(Contract $contract, Order $order, User $actor): void
    {
        if ($order->customer_id !== $contract->customer_id) {
            throw ValidationException::withMessages([
                'order_id' => 'Đơn hàng phải thuộc cùng khách hàng với hợp đồng.',
            ]);
        }

        $contract->orders()->syncWithoutDetaching([
            $order->id => ['linked_by' => $actor->id],
        ]);

        if ($order->contract_id === null) {
            $order->update(['contract_id' => $contract->id, 'updated_by' => $actor->id]);
        }

        $this->auditLogger->log('contract.order_linked', $contract, null, ['order_id' => $order->id, 'order_code' => $order->code], null, null, 'web', $actor);
    }
}
