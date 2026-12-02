<?php

namespace App\Domains\Sales\Services;

use App\Domains\Finance\Services\ReceivableService;
use App\Domains\Inventory\Services\InventoryLedgerService;
use App\Domains\SalesRecognition\Services\SalesRecognitionService;
use App\Domains\System\Services\AuditLoggerService;
use App\Domains\System\Services\NumberSequenceGenerator;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\Receivable;
use App\Models\SalesRecognitionEntry;
use App\Models\SalesReturn;
use App\Models\SalesReturnLine;
use App\Models\SalesReturnReceipt;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SalesReturnService
{
    public function __construct(
        private readonly NumberSequenceGenerator $sequenceGenerator,
        private readonly InventoryLedgerService $inventoryLedger,
        private readonly SalesRecognitionService $salesRecognitionService,
        private readonly ReceivableService $receivableService,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    /**
     * Step 1: Create Sales Return request using historical pricing/discount/tax snapshots of the OrderLine.
     *
     * @param  array<int, string|int|float>  $quantitiesByOrderLineId
     * @param  array<string, mixed>  $meta
     */
    public function createFromOrder(
        Order $order,
        array $quantitiesByOrderLineId,
        array $meta,
        User $actor,
    ): SalesReturn {
        if ($order->order_status === 'cancelled' || $order->order_status === 'draft') {
            throw ValidationException::withMessages([
                'order_status' => 'Không thể lập đề nghị trả hàng cho đơn hàng Nháp hoặc Đã hủy.',
            ]);
        }

        return DB::transaction(function () use ($order, $quantitiesByOrderLineId, $meta, $actor): SalesReturn {
            $lockedLines = OrderLine::query()
                ->where('order_id', $order->id)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $linesPlan = [];
            $subtotalReturn = '0.00';
            $taxReturn = '0.00';
            $totalReturn = '0.00';

            foreach ($quantitiesByOrderLineId as $orderLineId => $rawQty) {
                $qty = number_format((float) $rawQty, 4, '.', '');
                if (bccomp($qty, '0', 4) <= 0) {
                    continue;
                }

                /** @var OrderLine|null $oLine */
                $oLine = $lockedLines->get((int) $orderLineId);
                if ($oLine === null) {
                    throw ValidationException::withMessages(['quantities' => "Dòng đơn hàng #{$orderLineId} không hợp lệ."]);
                }

                $openPendingQty = number_format(
                    (float) SalesReturnLine::query()
                        ->where('order_line_id', $oLine->id)
                        ->whereHas('salesReturn', fn ($q) => $q->whereNotIn('status', ['completed', 'rejected', 'cancelled']))
                        ->sum('return_qty'),
                    4,
                    '.',
                    ''
                );

                $returnable = bcsub(bcsub((string) $oLine->delivered_qty, (string) $oLine->returned_qty, 4), $openPendingQty, 4);
                if (bccomp($qty, $returnable, 4) > 0) {
                    throw ValidationException::withMessages([
                        'quantities' => "Số lượng trả của '{$oLine->product_name_snapshot}' ({$qty}) vượt quá số lượng đã giao còn quyền trả ({$returnable}).",
                    ]);
                }

                // Tính tiền trả dựa trên snapshot lịch sử dòng đơn gốc (bcmath)
                $orderedQty = (string) $oLine->ordered_qty;
                $ratio = bcdiv($qty, $orderedQty, 10);

                $linePreTax = $this->roundHalfUp(bcmul((string) $oLine->pre_tax_amount, $ratio, 6), 2);
                $lineTax = $this->roundHalfUp(bcmul((string) $oLine->tax_amount, $ratio, 6), 2);
                $lineTotal = bcadd($linePreTax, $lineTax, 2);

                $subtotalReturn = bcadd($subtotalReturn, $linePreTax, 2);
                $taxReturn = bcadd($taxReturn, $lineTax, 2);
                $totalReturn = bcadd($totalReturn, $lineTotal, 2);

                $linesPlan[] = [
                    'order_line' => $oLine,
                    'return_qty' => $qty,
                    'pre_tax' => $linePreTax,
                    'tax' => $lineTax,
                    'total' => $lineTotal,
                ];
            }

            if ($linesPlan === []) {
                throw ValidationException::withMessages([
                    'quantities' => 'Vui lòng chọn ít nhất 1 dòng hàng hóa có số lượng trả lớn hơn 0.',
                ]);
            }

            $return = SalesReturn::query()->create([
                'code' => $this->sequenceGenerator->next('sales_return'),
                'customer_id' => $order->customer_id,
                'order_id' => $order->id,
                'return_date' => $meta['return_date'] ?? now(config('crm.business_timezone'))->toDateString(),
                'reason_type' => (string) ($meta['reason_type'] ?? 'defective'),
                'reason_note' => $meta['reason_note'] ?? null,
                'handling_method' => (string) ($meta['handling_method'] ?? 'credit_note'),
                'subtotal_return' => $subtotalReturn,
                'tax_return' => $taxReturn,
                'total_return_amount' => $totalReturn,
                'sales_reversal_amount' => '0.00',
                'status' => 'pending_approval',
                'approval_status' => 'pending',
                'owner_id' => $actor->id,
                'created_by' => $actor->id,
                'version' => 1,
            ]);

            foreach ($linesPlan as $item) {
                /** @var OrderLine $oLine */
                $oLine = $item['order_line'];
                SalesReturnLine::query()->create([
                    'sales_return_id' => $return->id,
                    'order_line_id' => $oLine->id,
                    'product_id' => $oLine->product_id,
                    'product_sku_snapshot' => $oLine->product_sku_snapshot,
                    'product_name_snapshot' => $oLine->product_name_snapshot,
                    'return_qty' => $item['return_qty'],
                    'unit_price_snapshot' => (string) $oLine->unit_price,
                    'tax_rate_snapshot' => (string) $oLine->tax_rate,
                    'return_pre_tax_amount' => $item['pre_tax'],
                    'return_tax_amount' => $item['tax'],
                    'return_total_amount' => $item['total'],
                    'item_condition' => 'good',
                ]);
            }

            $this->auditLogger->log('sales_return.created', $return, null, [
                'code' => $return->code,
                'order_id' => $order->id,
                'total_return_amount' => $totalReturn,
            ], $return->reason_note, null, 'web', $actor);

            return $return->load('lines');
        });
    }

    /**
     * Step 2: Approve sales return (pending_approval -> approved). Does NOT touch stock or finance yet.
     */
    public function approve(SalesReturn $return, User $actor): SalesReturn
    {
        if (! in_array($return->status, ['draft', 'pending_approval'], true)) {
            throw ValidationException::withMessages(['status' => 'Đề nghị trả hàng không ở trạng thái chờ duyệt.']);
        }

        $return->update([
            'status' => 'approved',
            'approval_status' => 'approved',
            'approved_by' => $actor->id,
            'approved_at' => now(),
            'version' => $return->version + 1,
        ]);

        $this->auditLogger->log('sales_return.approved', $return, null, ['status' => 'approved'], null, null, 'web', $actor);

        return $return;
    }

    /**
     * Step 3: Receive physical goods, inspect quality, and route good vs damaged stock to separate warehouses.
     *
     * @param  array<int, array{passed_qty: string|int|float, damaged_qty: string|int|float}>  $inspectionByReturnLineId
     */
    public function receiveAndInspect(
        SalesReturn $return,
        Warehouse $goodWarehouse,
        Warehouse $quarantineWarehouse,
        array $inspectionByReturnLineId,
        ?string $note,
        User $actor,
    ): SalesReturn {
        if ($return->status !== 'approved') {
            throw ValidationException::withMessages(['status' => 'Đề nghị trả hàng phải được duyệt trước khi nhận và kiểm hàng nhập kho.']);
        }

        return DB::transaction(function () use ($return, $goodWarehouse, $quarantineWarehouse, $inspectionByReturnLineId, $note, $actor): SalesReturn {
            $return->load('lines.product');

            $totalPassed = '0.0000';
            $totalDamaged = '0.0000';

            foreach ($return->lines as $line) {
                $insp = $inspectionByReturnLineId[$line->id] ?? [
                    'passed_qty' => (string) $line->return_qty,
                    'damaged_qty' => '0',
                ];

                $passed = number_format((float) ($insp['passed_qty'] ?? 0), 4, '.', '');
                $damaged = number_format((float) ($insp['damaged_qty'] ?? 0), 4, '.', '');

                if (bccomp(bcadd($passed, $damaged, 4), (string) $line->return_qty, 4) !== 0) {
                    throw ValidationException::withMessages([
                        'inspection' => "Tổng số lượng đạt chuẩn ({$passed}) + lỗi ({$damaged}) của '{$line->product_name_snapshot}' phải bằng số lượng trả ({$line->return_qty}).",
                    ]);
                }

                if ($line->product !== null && $line->product->track_inventory) {
                    if (bccomp($passed, '0', 4) > 0) {
                        $this->inventoryLedger->receive(
                            warehouse: $goodWarehouse,
                            product: $line->product,
                            quantity: $passed,
                            movementType: 'return_in',
                            referenceType: SalesReturn::class,
                            referenceId: $return->id,
                            note: "Nhập kho hàng trả đạt chuẩn từ {$return->code}",
                            actor: $actor,
                            idempotencyKey: "return-good-{$return->id}-line-{$line->id}",
                        );
                    }

                    if (bccomp($damaged, '0', 4) > 0) {
                        $this->inventoryLedger->receive(
                            warehouse: $quarantineWarehouse,
                            product: $line->product,
                            quantity: $damaged,
                            movementType: 'quarantine_in',
                            referenceType: SalesReturn::class,
                            referenceId: $return->id,
                            note: "Nhập kho cách ly hàng trả lỗi từ {$return->code}",
                            actor: $actor,
                            idempotencyKey: "return-dmg-{$return->id}-line-{$line->id}",
                        );
                    }
                }

                $condition = bccomp($damaged, '0', 4) === 0
                    ? 'good'
                    : (bccomp($passed, '0', 4) === 0 ? 'damaged' : 'mixed');

                $line->update([
                    'passed_qty' => $passed,
                    'damaged_qty' => $damaged,
                    'item_condition' => $condition,
                ]);

                $totalPassed = bcadd($totalPassed, $passed, 4);
                $totalDamaged = bcadd($totalDamaged, $damaged, 4);
            }

            SalesReturnReceipt::query()->create([
                'sales_return_id' => $return->id,
                'good_warehouse_id' => $goodWarehouse->id,
                'quarantine_warehouse_id' => $quarantineWarehouse->id,
                'inspected_by' => $actor->id,
                'inspected_at' => now(),
                'passed_qty' => $totalPassed,
                'damaged_qty' => $totalDamaged,
                'note' => $note,
            ]);

            $return->update([
                'status' => 'inspecting',
                'warehouse_received_at' => now(),
                'version' => $return->version + 1,
            ]);

            $this->auditLogger->log('sales_return.received', $return, null, [
                'passed_qty' => $totalPassed,
                'damaged_qty' => $totalDamaged,
            ], $note, null, 'web', $actor);

            return $return->fresh(['lines', 'receipts']);
        });
    }

    /**
     * Step 4: Finalize financial adjustments (sales reversal + receivable offset + order return status).
     */
    public function finalizeFinance(SalesReturn $return, User $actor): SalesReturn
    {
        if ($return->status !== 'inspecting') {
            throw ValidationException::withMessages([
                'status' => 'Cần hoàn tất bước nhận và kiểm hàng nhập kho trước khi điều chỉnh doanh số và công nợ.',
            ]);
        }

        return DB::transaction(function () use ($return, $actor): SalesReturn {
            $return->load(['lines.orderLine', 'order.lines']);
            $order = $return->order;

            // 1. Cập nhật returned_qty trên order_lines và return_status trên orders
            foreach ($return->lines as $rLine) {
                $oLine = $rLine->orderLine;
                if ($oLine !== null) {
                    $oLine->update([
                        'returned_qty' => bcadd((string) $oLine->returned_qty, (string) $rLine->return_qty, 4),
                    ]);
                }
            }

            $order->load('lines');
            $allReturned = true;
            $anyReturned = false;
            foreach ($order->lines as $oLine) {
                if (bccomp((string) $oLine->returned_qty, '0', 4) > 0) {
                    $anyReturned = true;
                }
                if (bccomp((string) $oLine->returned_qty, (string) $oLine->delivered_qty, 4) < 0) {
                    $allReturned = false;
                }
            }
            $order->update([
                'return_status' => $allReturned && $anyReturned ? 'fully_returned' : ($anyReturned ? 'partially_returned' : 'none'),
                'updated_by' => $actor->id,
            ]);

            // 2. Giảm trừ doanh số khớp với policy_basis của bút toán ghi nhận gốc
            $origEntry = SalesRecognitionEntry::query()->where('order_id', $order->id)->latest('id')->first();
            $reversalAmount = '0.00';
            if ($origEntry !== null) {
                $reversalAmount = $origEntry->policy_basis === 'post_tax'
                    ? (string) $return->total_return_amount
                    : (string) $return->subtotal_return;

                $this->salesRecognitionService->reversePartial(
                    order: $order,
                    amount: $reversalAmount,
                    sourceType: 'sales_return',
                    sourceId: $return->id,
                    reason: "Giảm doanh số do trả lại hàng bán ({$return->code})",
                    reversalDate: $return->return_date->toDateString(),
                    actor: $actor,
                    idempotencyKey: "sr-return-{$return->id}",
                );
            }

            // 3. Bù trừ giảm công nợ phải thu
            $receivable = Receivable::query()
                ->where('source_type', Order::class)
                ->where('source_id', $order->id)
                ->first();

            if ($receivable !== null) {
                $this->receivableService->adjust(
                    receivable: $receivable,
                    adjustmentType: 'return_offset',
                    amount: (string) $return->total_return_amount,
                    reason: "Bù trừ công nợ do trả lại hàng bán ({$return->code})",
                    actor: $actor,
                    sourceType: SalesReturn::class,
                    sourceId: $return->id,
                );
            }

            $return->update([
                'sales_reversal_amount' => $reversalAmount,
                'status' => 'completed',
                'finance_finalized_at' => now(),
                'version' => $return->version + 1,
            ]);

            $this->auditLogger->log('sales_return.completed', $return, null, [
                'sales_reversal_amount' => $reversalAmount,
                'total_return_amount' => $return->total_return_amount,
            ], null, null, 'web', $actor);

            return $return->fresh();
        });
    }

    private function roundHalfUp(string $value, int $precision): string
    {
        $factor = bcpow('10', (string) $precision, 0);
        $shifted = bcmul($value, $factor, $precision + 4);
        $isNegative = str_starts_with($shifted, '-');
        $absShifted = $isNegative ? substr($shifted, 1) : $shifted;
        $added = bcadd($absShifted, '0.5', $precision + 4);
        $truncated = bcdiv($added, '1', 0);
        $result = bcdiv($truncated, $factor, $precision);

        return $isNegative && bccomp($result, '0', $precision) > 0 ? '-'.$result : $result;
    }
}
