<?php

namespace App\Domains\Finance\Services;

use App\Domains\System\Services\AuditLoggerService;
use App\Domains\System\Services\NumberSequenceGenerator;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Receivable;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentAllocationService
{
    public function __construct(
        private readonly NumberSequenceGenerator $sequenceGenerator,
        private readonly ReceivableService $receivableService,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    /**
     * Create a payment receipt (pending_verification by default, or verified immediately if verified=true).
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor, bool $verifyImmediately = false): Payment
    {
        $amount = number_format((float) $data['amount'], 2, '.', '');
        if (bccomp($amount, '0', 2) <= 0) {
            throw ValidationException::withMessages(['amount' => 'Số tiền thanh toán phải lớn hơn 0.']);
        }

        return DB::transaction(function () use ($data, $amount, $actor, $verifyImmediately): Payment {
            $payment = Payment::query()->create([
                'code' => $this->sequenceGenerator->next('payment'),
                'customer_id' => (int) $data['customer_id'],
                'payment_date' => $data['payment_date'] ?? now(config('crm.business_timezone'))->toDateString(),
                'accounting_date' => $data['accounting_date'] ?? ($data['payment_date'] ?? now(config('crm.business_timezone'))->toDateString()),
                'amount' => $amount,
                'allocated_amount' => '0.00',
                'unallocated_amount' => $amount,
                'currency_code' => (string) ($data['currency_code'] ?? 'VND'),
                'exchange_rate' => (string) ($data['exchange_rate'] ?? '1'),
                'payment_method' => (string) ($data['payment_method'] ?? 'bank_transfer'),
                'bank_reference' => $data['bank_reference'] ?? null,
                'payment_kind' => (string) ($data['payment_kind'] ?? 'settlement'),
                'status' => $verifyImmediately ? 'verified' : 'pending_verification',
                'owner_id' => $actor->id,
                'created_by' => $actor->id,
                'verified_by' => $verifyImmediately ? $actor->id : null,
                'verified_at' => $verifyImmediately ? now() : null,
                'notes' => $data['notes'] ?? null,
                'version' => 1,
            ]);

            $this->auditLogger->log('payment.created', $payment, null, [
                'code' => $payment->code,
                'amount' => $amount,
                'status' => $payment->status,
            ], null, null, 'web', $actor);

            return $payment;
        });
    }

    public function verify(Payment $payment, User $actor): Payment
    {
        if (! in_array($payment->status, ['draft', 'pending_verification'], true)) {
            throw ValidationException::withMessages(['status' => 'Phiếu thu không ở trạng thái chờ xác minh thực thu.']);
        }

        $payment->update([
            'status' => 'verified',
            'verified_by' => $actor->id,
            'verified_at' => now(),
            'version' => $payment->version + 1,
        ]);

        $this->auditLogger->log('payment.verified', $payment, null, ['status' => 'verified'], null, null, 'web', $actor);

        return $payment;
    }

    /**
     * Allocate a verified payment across one or multiple Receivables (lockForUpdate prevents double allocation).
     *
     * @param  array<int, string|int|float>  $amountsByReceivableId  Map of [receivable_id => amount]
     */
    public function allocate(Payment $payment, array $amountsByReceivableId, User $actor): Payment
    {
        if ($payment->status !== 'verified') {
            throw ValidationException::withMessages([
                'status' => 'Chỉ được phân bổ thanh toán sau khi phiếu thu đã được xác minh thực thu (verified).',
            ]);
        }

        return DB::transaction(function () use ($payment, $amountsByReceivableId, $actor): Payment {
            $lockedPayment = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $totalToAllocate = '0.00';
            $plan = [];

            foreach ($amountsByReceivableId as $receivableId => $rawAmt) {
                $amt = number_format((float) $rawAmt, 2, '.', '');
                if (bccomp($amt, '0', 2) <= 0) {
                    continue;
                }

                $receivable = Receivable::query()->whereKey((int) $receivableId)->lockForUpdate()->firstOrFail();
                if ($receivable->customer_id !== $lockedPayment->customer_id) {
                    throw ValidationException::withMessages([
                        'allocations' => "Khoản phải thu {$receivable->code} không thuộc cùng khách hàng với phiếu thu.",
                    ]);
                }

                if (bccomp($amt, (string) $receivable->remaining_balance, 2) > 0) {
                    throw ValidationException::withMessages([
                        'allocations' => "Số tiền phân bổ ({$amt}) cho {$receivable->code} vượt quá số dư còn phải thu ({$receivable->remaining_balance}).",
                    ]);
                }

                $totalToAllocate = bcadd($totalToAllocate, $amt, 2);
                $plan[] = ['receivable' => $receivable, 'amount' => $amt];
            }

            if ($plan === []) {
                throw ValidationException::withMessages([
                    'allocations' => 'Vui lòng nhập số tiền phân bổ lớn hơn 0 cho ít nhất 1 khoản phải thu.',
                ]);
            }

            if (bccomp($totalToAllocate, (string) $lockedPayment->unallocated_amount, 2) > 0) {
                throw ValidationException::withMessages([
                    'allocations' => "Tổng phân bổ ({$totalToAllocate}) vượt quá số tiền chưa phân bổ của phiếu thu ({$lockedPayment->unallocated_amount}).",
                ]);
            }

            foreach ($plan as $item) {
                /** @var Receivable $rec */
                $rec = $item['receivable'];
                PaymentAllocation::query()->create([
                    'payment_id' => $lockedPayment->id,
                    'receivable_id' => $rec->id,
                    'order_id' => $rec->source_type === Order::class ? $rec->source_id : null,
                    'allocated_amount' => $item['amount'],
                    'status' => 'active',
                    'created_by' => $actor->id,
                ]);

                $this->receivableService->recalculateReceivable($rec);
            }

            $newAllocated = bcadd((string) $lockedPayment->allocated_amount, $totalToAllocate, 2);
            $newUnallocated = bcsub((string) $lockedPayment->amount, $newAllocated, 2);

            $lockedPayment->update([
                'allocated_amount' => $newAllocated,
                'unallocated_amount' => $newUnallocated,
                'version' => $lockedPayment->version + 1,
            ]);

            $this->auditLogger->log('payment.allocated', $lockedPayment, null, [
                'allocated_now' => $totalToAllocate,
                'unallocated_remaining' => $newUnallocated,
            ], null, null, 'web', $actor);

            return $lockedPayment->fresh(['allocations']);
        });
    }
}
