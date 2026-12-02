<?php

namespace App\Domains\Finance\Services;

use App\Domains\System\Services\AppSettingsService;
use App\Domains\System\Services\AuditLoggerService;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Receivable;
use App\Models\ReceivableAdjustment;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReceivableService
{
    public function __construct(
        private readonly AppSettingsService $settingsService,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function ensureForOrder(Order $order, User $actor): ?Receivable
    {
        $mode = (string) $this->settingsService->get('sales', 'receivable_recognition_mode', 'on_confirmed_order');
        if ($mode !== 'on_confirmed_order') {
            return null;
        }

        if ($order->order_status === 'cancelled' || bccomp((string) $order->grand_total, '0', 2) <= 0) {
            return null;
        }

        $existing = Receivable::query()
            ->where('source_type', Order::class)
            ->where('source_id', $order->id)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $dueDate = $order->payment_due_date?->toDateString();
        if ($dueDate === null) {
            $debtDays = (int) ($order->customer?->debt_days ?? 0);
            $dueDate = Carbon::parse($order->order_date)->addDays(max(0, $debtDays))->toDateString();
        }

        $receivable = Receivable::query()->create([
            'code' => 'CN-'.now(config('crm.business_timezone'))->format('Y').'-'.strtoupper(Str::random(6)),
            'customer_id' => $order->customer_id,
            'source_type' => Order::class,
            'source_id' => $order->id,
            'issue_date' => $order->order_date->toDateString(),
            'due_date' => $dueDate,
            'original_amount' => (string) $order->grand_total,
            'increase_adjusted_amount' => '0.00',
            'decrease_adjusted_amount' => '0.00',
            'allocated_paid_amount' => '0.00',
            'remaining_balance' => (string) $order->grand_total,
            'currency_code' => $order->currency_code,
            'status' => 'open',
            'version' => 1,
        ]);

        $this->auditLogger->log('receivable.created', $receivable, null, [
            'source_type' => Order::class,
            'source_id' => $order->id,
            'original_amount' => $receivable->original_amount,
        ], null, null, 'web', $actor);

        return $receivable;
    }

    public function ensureForInvoice(Invoice $invoice, User $actor): ?Receivable
    {
        $mode = (string) $this->settingsService->get('sales', 'receivable_recognition_mode', 'on_confirmed_order');
        if ($mode !== 'on_issued_invoice') {
            return null;
        }

        if ($invoice->status !== 'issued' || bccomp((string) $invoice->grand_total, '0', 2) <= 0) {
            return null;
        }

        $existing = Receivable::query()
            ->where('source_type', Invoice::class)
            ->where('source_id', $invoice->id)
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $issueDate = $invoice->invoice_date?->toDateString() ?? now(config('crm.business_timezone'))->toDateString();
        $debtDays = (int) ($invoice->customer?->debt_days ?? 0);

        return Receivable::query()->create([
            'code' => 'CN-'.now(config('crm.business_timezone'))->format('Y').'-'.strtoupper(Str::random(6)),
            'customer_id' => $invoice->customer_id,
            'source_type' => Invoice::class,
            'source_id' => $invoice->id,
            'issue_date' => $issueDate,
            'due_date' => Carbon::parse($issueDate)->addDays(max(0, $debtDays))->toDateString(),
            'original_amount' => (string) $invoice->grand_total,
            'increase_adjusted_amount' => '0.00',
            'decrease_adjusted_amount' => '0.00',
            'allocated_paid_amount' => '0.00',
            'remaining_balance' => (string) $invoice->grand_total,
            'currency_code' => $invoice->currency_code,
            'status' => 'open',
            'version' => 1,
        ]);
    }

    public function adjust(
        Receivable $receivable,
        string $adjustmentType,
        string $amount,
        string $reason,
        User $actor,
        ?string $sourceType = null,
        ?int $sourceId = null,
    ): ReceivableAdjustment {
        $amt = number_format((float) $amount, 2, '.', '');
        if (bccomp($amt, '0', 2) <= 0) {
            throw ValidationException::withMessages(['amount' => 'Số tiền điều chỉnh phải lớn hơn 0.']);
        }

        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Bắt buộc nhập lý do điều chỉnh công nợ.']);
        }

        return DB::transaction(function () use ($receivable, $adjustmentType, $amt, $reason, $actor, $sourceType, $sourceId): ReceivableAdjustment {
            $locked = Receivable::query()->whereKey($receivable->id)->lockForUpdate()->firstOrFail();

            $adjustment = ReceivableAdjustment::query()->create([
                'receivable_id' => $locked->id,
                'adjustment_type' => $adjustmentType,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'amount' => $amt,
                'reason' => trim($reason),
                'approved_by' => $actor->id,
                'adjusted_at' => now(),
            ]);

            $this->recalculateReceivable($locked);

            $this->auditLogger->log('receivable.adjusted', $locked, null, [
                'adjustment_type' => $adjustmentType,
                'amount' => $amt,
                'remaining_balance' => $locked->fresh()->remaining_balance,
            ], trim($reason), null, 'web', $actor);

            return $adjustment;
        });
    }

    public function recalculateReceivable(Receivable $receivable): Receivable
    {
        $increase = '0.00';
        $decrease = '0.00';

        foreach ($receivable->adjustments()->get(['adjustment_type', 'amount']) as $adj) {
            if ($adj->adjustment_type === 'increase') {
                $increase = bcadd($increase, (string) $adj->amount, 2);
            } else {
                $decrease = bcadd($decrease, (string) $adj->amount, 2);
            }
        }

        $paid = '0.00';
        foreach (PaymentAllocation::query()->where('receivable_id', $receivable->id)->where('status', 'active')->pluck('allocated_amount') as $val) {
            $paid = bcadd($paid, (string) $val, 2);
        }

        $netTarget = bcsub(bcadd((string) $receivable->original_amount, $increase, 2), $decrease, 2);
        $remaining = bcsub($netTarget, $paid, 2);

        $status = 'open';
        if (bccomp($remaining, '0', 2) < 0) {
            $status = 'overpaid';
        } elseif (bccomp($remaining, '0', 2) === 0) {
            $status = 'settled';
        } elseif (bccomp($paid, '0', 2) > 0) {
            $status = 'partially_settled';
        }

        $receivable->update([
            'increase_adjusted_amount' => $increase,
            'decrease_adjusted_amount' => $decrease,
            'allocated_paid_amount' => $paid,
            'remaining_balance' => $remaining,
            'status' => $status,
            'version' => $receivable->version + 1,
        ]);

        // Đồng bộ về Đơn hàng nguồn nếu nguồn là Order
        if ($receivable->source_type === Order::class) {
            $order = Order::query()->find($receivable->source_id);
            if ($order !== null) {
                $orderPayStatus = match ($status) {
                    'settled' => 'paid',
                    'overpaid' => 'overpaid',
                    'partially_settled' => 'partially_paid',
                    default => 'unpaid',
                };
                $order->update([
                    'paid_amount' => $paid,
                    'remaining_amount' => bccomp($remaining, '0', 2) > 0 ? $remaining : '0.00',
                    'payment_status' => $orderPayStatus,
                ]);
            }
        }

        return $receivable->fresh();
    }

    /**
     * Debt aging buckets per FINANCIAL_RULES.md.
     *
     * @return array{current: string, overdue_1_30: string, overdue_31_60: string, overdue_61_90: string, overdue_over_90: string, total: string}
     */
    public function agingSummary(?int $customerId = null, ?string $referenceDate = null): array
    {
        $ref = Carbon::parse($referenceDate ?: now(config('crm.business_timezone'))->toDateString())->startOfDay();

        $buckets = [
            'current' => '0.00',
            'overdue_1_30' => '0.00',
            'overdue_31_60' => '0.00',
            'overdue_61_90' => '0.00',
            'overdue_over_90' => '0.00',
            'total' => '0.00',
        ];

        $rows = Receivable::query()
            ->when($customerId !== null, fn ($q) => $q->where('customer_id', $customerId))
            ->whereNotIn('status', ['cancelled', 'settled'])
            ->get(['due_date', 'remaining_balance']);

        foreach ($rows as $row) {
            $rem = (string) $row->remaining_balance;
            if (bccomp($rem, '0', 2) <= 0) {
                continue;
            }

            $buckets['total'] = bcadd($buckets['total'], $rem, 2);

            if ($row->due_date === null || ! $row->due_date->lt($ref)) {
                $buckets['current'] = bcadd($buckets['current'], $rem, 2);

                continue;
            }

            $days = (int) $row->due_date->diffInDays($ref);
            if ($days <= 30) {
                $buckets['overdue_1_30'] = bcadd($buckets['overdue_1_30'], $rem, 2);
            } elseif ($days <= 60) {
                $buckets['overdue_31_60'] = bcadd($buckets['overdue_31_60'], $rem, 2);
            } elseif ($days <= 90) {
                $buckets['overdue_61_90'] = bcadd($buckets['overdue_61_90'], $rem, 2);
            } else {
                $buckets['overdue_over_90'] = bcadd($buckets['overdue_over_90'], $rem, 2);
            }
        }

        return $buckets;
    }

    public function customerReceivableBalance(int $customerId): string
    {
        $sum = '0.00';
        foreach (Receivable::query()->where('customer_id', $customerId)->where('status', '!=', 'cancelled')->pluck('remaining_balance') as $val) {
            if (bccomp((string) $val, '0', 2) > 0) {
                $sum = bcadd($sum, (string) $val, 2);
            }
        }

        return $sum;
    }

    public function customerCollectedAmount(int $customerId): string
    {
        $sum = '0.00';
        foreach (Payment::query()->where('customer_id', $customerId)->where('status', 'verified')->pluck('amount') as $val) {
            $sum = bcadd($sum, (string) $val, 2);
        }

        return $sum;
    }
}
