<?php

namespace App\Domains\SalesRecognition\Services;

use App\Domains\System\Services\AppSettingsService;
use App\Domains\System\Services\AuditLoggerService;
use App\Models\Currency;
use App\Models\Order;
use App\Models\SalesRecognitionAllocation;
use App\Models\SalesRecognitionEntry;
use App\Models\SalesRecognitionRequest;
use App\Models\SalesRecognitionReversal;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SalesRecognitionService
{
    public function __construct(
        private readonly SalesRecognitionCalculator $calculator,
        private readonly SalesAllocationSplitter $splitter,
        private readonly AppSettingsService $settingsService,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    /**
     * Step 1: Request sales recognition for an order (draft|rejected -> requested).
     *
     * @param  list<array{user_id: int, department_id?: int|null, role_in_deal?: string, share_percent: string|int|float}>|null  $allocations
     */
    public function request(Order $order, ?array $allocations, ?string $note, User $actor): SalesRecognitionRequest
    {
        if ($order->order_status === 'cancelled') {
            throw ValidationException::withMessages([
                'sales_status' => 'Không thể đề nghị ghi doanh số cho đơn hàng đã hủy.',
            ]);
        }

        if (! in_array($order->sales_status, ['draft', 'rejected'], true)) {
            throw ValidationException::withMessages([
                'sales_status' => 'Đơn hàng không ở trạng thái cho phép đề nghị ghi doanh số.',
            ]);
        }

        $policyBasis = (string) $this->settingsService->get('sales', 'sales_recognition_basis', 'pre_tax');
        if (! in_array($policyBasis, ['pre_tax', 'post_tax'], true)) {
            $policyBasis = 'pre_tax';
        }

        $proposedAmount = $this->calculator->calculateForOrder($order, $policyBasis);
        if (bccomp($proposedAmount, '0', 2) <= 0) {
            throw ValidationException::withMessages([
                'sales_status' => 'Đơn hàng không có dòng hàng hóa hợp lệ để ghi nhận doanh số (giá trị tính doanh số = 0).',
            ]);
        }

        $defaultAllocations = $allocations && count($allocations) > 0
            ? $allocations
            : [[
                'user_id' => $order->owner_id ?? $actor->id,
                'department_id' => $order->department_id ?? $actor->department_id,
                'role_in_deal' => 'owner',
                'share_percent' => 100,
            ]];

        // Xác thực tổng tỷ lệ chia = 100% ngay lúc đề nghị
        $currency = Currency::query()->find($order->currency_code);
        $decimalPlaces = $currency?->decimal_places ?? ($order->currency_code === 'VND' ? 0 : 2);
        $validatedAllocations = $this->splitter->split($proposedAmount, $defaultAllocations, $decimalPlaces);

        return DB::transaction(function () use ($order, $proposedAmount, $policyBasis, $validatedAllocations, $note, $actor): SalesRecognitionRequest {
            $request = SalesRecognitionRequest::query()->create([
                'order_id' => $order->id,
                'requested_by' => $actor->id,
                'requested_at' => now(),
                'proposed_amount' => $proposedAmount,
                'policy_basis' => $policyBasis,
                'allocations_json' => $validatedAllocations,
                'status' => 'pending',
                'note' => $note,
            ]);

            $order->update([
                'sales_status' => 'requested',
                'updated_by' => $actor->id,
                'version' => $order->version + 1,
            ]);

            $this->auditLogger->log(
                'sales_recognition.requested',
                $order,
                null,
                ['request_id' => $request->id, 'proposed_amount' => $proposedAmount, 'policy_basis' => $policyBasis],
                $note,
                null,
                'web',
                $actor,
            );

            return $request;
        });
    }

    /**
     * Step 2: Approve and post immutable Sales Recognition Entry + Allocations (requested -> recorded).
     *
     * @param  list<array{user_id: int, department_id?: int|null, role_in_deal?: string, share_percent: string|int|float}>|null  $allocationsOverride
     */
    public function approve(
        Order $order,
        ?string $recognitionDate,
        ?array $allocationsOverride,
        ?string $idempotencyKey,
        User $actor,
        ?string $note = null,
    ): SalesRecognitionEntry {
        $idemKey = trim((string) $idempotencyKey) !== ''
            ? trim((string) $idempotencyKey)
            : 'sr-approve-order-'.$order->id.'-v'.$order->version;

        $existingByKey = SalesRecognitionEntry::query()->where('idempotency_key', $idemKey)->first();
        if ($existingByKey !== null) {
            return $existingByKey->load('allocations');
        }

        if ($order->sales_status !== 'requested') {
            throw ValidationException::withMessages([
                'sales_status' => 'Chỉ có thể ghi doanh số đối với đơn hàng đang ở trạng thái Đề nghị ghi doanh số.',
            ]);
        }

        return DB::transaction(function () use ($order, $recognitionDate, $allocationsOverride, $idemKey, $actor, $note): SalesRecognitionEntry {
            $lockedOrder = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($lockedOrder->sales_status !== 'requested') {
                throw ValidationException::withMessages([
                    'sales_status' => 'Trạng thái doanh số đơn hàng đã thay đổi.',
                ]);
            }

            $pendingRequest = SalesRecognitionRequest::query()
                ->where('order_id', $lockedOrder->id)
                ->where('status', 'pending')
                ->latest('id')
                ->first();

            $policyBasis = $pendingRequest?->policy_basis
                ?? (string) $this->settingsService->get('sales', 'sales_recognition_basis', 'pre_tax');

            $recognizedAmount = $this->calculator->calculateForOrder($lockedOrder, $policyBasis);

            $rawAllocations = $allocationsOverride && count($allocationsOverride) > 0
                ? $allocationsOverride
                : ($pendingRequest?->allocations_json ?: [[
                    'user_id' => $lockedOrder->owner_id ?? $actor->id,
                    'department_id' => $lockedOrder->department_id ?? $actor->department_id,
                    'role_in_deal' => 'owner',
                    'share_percent' => 100,
                ]]);

            $currency = Currency::query()->find($lockedOrder->currency_code);
            $decimalPlaces = $currency?->decimal_places ?? ($lockedOrder->currency_code === 'VND' ? 0 : 2);
            $splitAllocations = $this->splitter->split($recognizedAmount, $rawAllocations, $decimalPlaces);

            $recDate = $recognitionDate ?: now(config('crm.business_timezone'))->toDateString();
            $entryNo = 'DS-'.now(config('crm.business_timezone'))->format('Y').'-'.str_pad((string) (SalesRecognitionEntry::query()->count() + 1), 5, '0', STR_PAD_LEFT).'-'.strtoupper(Str::random(3));

            $entry = SalesRecognitionEntry::query()->create([
                'order_id' => $lockedOrder->id,
                'request_id' => $pendingRequest?->id,
                'customer_id' => $lockedOrder->customer_id,
                'entry_no' => $entryNo,
                'recognition_date' => $recDate,
                'policy_basis' => $policyBasis,
                'recognized_amount' => $recognizedAmount,
                'approved_by' => $actor->id,
                'approved_at' => now(),
                'idempotency_key' => $idemKey,
                'status' => 'active',
                'note' => $note,
            ]);

            foreach ($splitAllocations as $alloc) {
                SalesRecognitionAllocation::query()->create([
                    'entry_id' => $entry->id,
                    'user_id' => $alloc['user_id'],
                    'department_id' => $alloc['department_id'],
                    'role_in_deal' => $alloc['role_in_deal'],
                    'share_percent' => $alloc['share_percent'],
                    'allocated_amount' => $alloc['allocated_amount'],
                ]);
            }

            if ($pendingRequest !== null) {
                $pendingRequest->update(['status' => 'approved']);
            }

            $lockedOrder->update([
                'sales_status' => 'recorded',
                'updated_by' => $actor->id,
                'version' => $lockedOrder->version + 1,
            ]);

            $this->auditLogger->log(
                'sales_recognition.recorded',
                $lockedOrder,
                ['sales_status' => 'requested'],
                ['sales_status' => 'recorded', 'entry_no' => $entry->entry_no, 'recognized_amount' => $recognizedAmount],
                $note,
                null,
                'web',
                $actor,
            );

            return $entry->load('allocations');
        });
    }

    /**
     * Step 3: Reject sales recognition request (requested -> rejected).
     */
    public function reject(Order $order, string $reason, User $actor): Order
    {
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Bắt buộc nhập lý do từ chối ghi doanh số.']);
        }

        if ($order->sales_status !== 'requested') {
            throw ValidationException::withMessages(['sales_status' => 'Đơn hàng không ở trạng thái Đề nghị ghi doanh số.']);
        }

        return DB::transaction(function () use ($order, $reason, $actor): Order {
            SalesRecognitionRequest::query()
                ->where('order_id', $order->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'rejected',
                    'rejected_by' => $actor->id,
                    'rejected_at' => now(),
                    'reject_reason' => trim($reason),
                ]);

            $order->update([
                'sales_status' => 'rejected',
                'updated_by' => $actor->id,
                'version' => $order->version + 1,
            ]);

            $this->auditLogger->log('sales_recognition.rejected', $order, ['sales_status' => 'requested'], ['sales_status' => 'rejected'], trim($reason), null, 'web', $actor);

            return $order;
        });
    }

    /**
     * Step 4: Cancel recorded sales recognition by posting an immutable Reversal Entry (recorded -> cancelled).
     * Does NOT delete the original entry and does NOT cancel the Order itself.
     */
    public function cancel(Order $order, string $reason, ?string $reversalDate, User $actor): SalesRecognitionReversal
    {
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Bắt buộc nhập lý do hủy ghi nhận doanh số.']);
        }

        if ($order->sales_status !== 'recorded') {
            throw ValidationException::withMessages(['sales_status' => 'Chỉ có thể hủy doanh số của đơn hàng đã ghi nhận doanh số.']);
        }

        return DB::transaction(function () use ($order, $reason, $reversalDate, $actor): SalesRecognitionReversal {
            $entry = SalesRecognitionEntry::query()
                ->where('order_id', $order->id)
                ->where('status', 'active')
                ->latest('id')
                ->lockForUpdate()
                ->firstOrFail();

            $alreadyReversed = $this->sumReversalsForEntry($entry->id);
            $remainingToReverse = bcsub((string) $entry->recognized_amount, $alreadyReversed, 2);

            if (bccomp($remainingToReverse, '0', 2) <= 0) {
                throw ValidationException::withMessages(['sales_status' => 'Bút toán doanh số đã được đảo toàn phần trước đó.']);
            }

            $reversal = SalesRecognitionReversal::query()->create([
                'original_entry_id' => $entry->id,
                'order_id' => $order->id,
                'customer_id' => $order->customer_id,
                'source_type' => 'manual_cancel',
                'source_id' => $order->id,
                'reversal_date' => $reversalDate ?: now(config('crm.business_timezone'))->toDateString(),
                'reversal_amount' => $remainingToReverse,
                'reason' => trim($reason),
                'created_by' => $actor->id,
                'idempotency_key' => 'sr-cancel-entry-'.$entry->id.'-'.Str::uuid(),
            ]);

            $entry->update(['status' => 'reversed']);

            $order->update([
                'sales_status' => 'cancelled',
                'updated_by' => $actor->id,
                'version' => $order->version + 1,
            ]);

            $this->auditLogger->log(
                'sales_recognition.cancelled',
                $order,
                ['sales_status' => 'recorded'],
                ['sales_status' => 'cancelled', 'reversal_amount' => $remainingToReverse],
                trim($reason),
                null,
                'web',
                $actor,
            );

            return $reversal;
        });
    }

    /**
     * Step 5: Partial sales reversal (used by Sales Return in Phase 10).
     */
    public function reversePartial(
        Order $order,
        string $amount,
        string $sourceType,
        ?int $sourceId,
        string $reason,
        ?string $reversalDate,
        User $actor,
        ?string $idempotencyKey = null,
    ): ?SalesRecognitionReversal {
        if (bccomp($amount, '0', 2) <= 0) {
            return null;
        }

        $entry = SalesRecognitionEntry::query()
            ->where('order_id', $order->id)
            ->latest('id')
            ->first();

        if ($entry === null) {
            return null;
        }

        $idemKey = $idempotencyKey ?: "sr-rev-{$sourceType}-{$sourceId}-entry-{$entry->id}";
        $existing = SalesRecognitionReversal::query()->where('idempotency_key', $idemKey)->first();
        if ($existing !== null) {
            return $existing;
        }

        $alreadyReversed = $this->sumReversalsForEntry($entry->id);
        $remaining = bcsub((string) $entry->recognized_amount, $alreadyReversed, 2);
        $actualReversal = bccomp($amount, $remaining, 2) > 0 ? $remaining : $amount;

        if (bccomp($actualReversal, '0', 2) <= 0) {
            return null;
        }

        return SalesRecognitionReversal::query()->create([
            'original_entry_id' => $entry->id,
            'order_id' => $order->id,
            'customer_id' => $order->customer_id,
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'reversal_date' => $reversalDate ?: now(config('crm.business_timezone'))->toDateString(),
            'reversal_amount' => $actualReversal,
            'reason' => trim($reason),
            'created_by' => $actor->id,
            'idempotency_key' => $idemKey,
        ]);
    }

    public function netSalesForCustomer(int $customerId): string
    {
        $entries = SalesRecognitionEntry::query()
            ->where('customer_id', $customerId)
            ->pluck('recognized_amount');
        $reversals = SalesRecognitionReversal::query()
            ->where('customer_id', $customerId)
            ->pluck('reversal_amount');

        return $this->computeNet($entries, $reversals);
    }

    public function netSalesForOrder(int $orderId): string
    {
        $entries = SalesRecognitionEntry::query()
            ->where('order_id', $orderId)
            ->pluck('recognized_amount');
        $reversals = SalesRecognitionReversal::query()
            ->where('order_id', $orderId)
            ->pluck('reversal_amount');

        return $this->computeNet($entries, $reversals);
    }

    public function netSalesTotal(): string
    {
        $entries = SalesRecognitionEntry::query()->pluck('recognized_amount');
        $reversals = SalesRecognitionReversal::query()->pluck('reversal_amount');

        return $this->computeNet($entries, $reversals);
    }

    private function sumReversalsForEntry(int $entryId): string
    {
        $reversals = SalesRecognitionReversal::query()
            ->where('original_entry_id', $entryId)
            ->pluck('reversal_amount');

        $sum = '0.00';
        foreach ($reversals as $val) {
            $sum = bcadd($sum, (string) $val, 2);
        }

        return $sum;
    }

    /**
     * @param  iterable<int, mixed>  $entries
     * @param  iterable<int, mixed>  $reversals
     */
    private function computeNet(iterable $entries, iterable $reversals): string
    {
        $sumEntries = '0.00';
        foreach ($entries as $val) {
            $sumEntries = bcadd($sumEntries, (string) $val, 2);
        }

        $sumReversals = '0.00';
        foreach ($reversals as $val) {
            $sumReversals = bcadd($sumReversals, (string) $val, 2);
        }

        return bcsub($sumEntries, $sumReversals, 2);
    }
}
