<?php

namespace App\Domains\Inventory\Services;

use App\Domains\System\Services\AuditLoggerService;
use App\Domains\System\Services\NumberSequenceGenerator;
use App\Models\Delivery;
use App\Models\DeliveryLine;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DeliveryFulfillmentService
{
    public function __construct(
        private readonly NumberSequenceGenerator $sequenceGenerator,
        private readonly InventoryLedgerService $inventoryLedger,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    /**
     * Create a Delivery note from an Order (supports partial & multi-shipment deliveries).
     *
     * @param  array<int, string|int|float>  $quantitiesByOrderLineId
     * @param  array<string, mixed>  $meta
     */
    public function createFromOrder(
        Order $order,
        Warehouse $warehouse,
        array $quantitiesByOrderLineId,
        array $meta,
        User $actor,
    ): Delivery {
        if (in_array($order->order_status, ['draft', 'cancelled'], true)) {
            throw ValidationException::withMessages([
                'order_status' => 'Chỉ có thể tạo phiếu giao hàng cho đơn hàng đã xác nhận.',
            ]);
        }

        return DB::transaction(function () use ($order, $warehouse, $quantitiesByOrderLineId, $meta, $actor): Delivery {
            $lockedLines = OrderLine::query()
                ->where('order_id', $order->id)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $linesToCreate = [];

            foreach ($quantitiesByOrderLineId as $orderLineId => $rawQty) {
                $qty = number_format((float) $rawQty, 4, '.', '');
                if (bccomp($qty, '0', 4) <= 0) {
                    continue;
                }

                /** @var OrderLine|null $oLine */
                $oLine = $lockedLines->get((int) $orderLineId);
                if ($oLine === null) {
                    throw ValidationException::withMessages([
                        'quantities' => "Dòng đơn hàng #{$orderLineId} không hợp lệ.",
                    ]);
                }

                $alreadyScheduled = number_format(
                    (float) DeliveryLine::query()
                        ->where('order_line_id', $oLine->id)
                        ->whereHas('delivery', fn ($q) => $q->whereNotIn('status', ['cancelled', 'returned', 'failed']))
                        ->sum('quantity'),
                    4,
                    '.',
                    ''
                );

                $maxDeliverable = bcsub((string) $oLine->ordered_qty, (string) $oLine->cancelled_qty, 4);
                $remainingAllowed = bcsub($maxDeliverable, $alreadyScheduled, 4);

                if (bccomp($qty, $remainingAllowed, 4) > 0) {
                    throw ValidationException::withMessages([
                        'quantities' => "Số lượng giao của '{$oLine->product_name_snapshot}' ({$qty}) vượt quá số lượng còn lại được phép giao ({$remainingAllowed}).",
                    ]);
                }

                $linesToCreate[] = [
                    'order_line' => $oLine,
                    'quantity' => $qty,
                ];
            }

            if ($linesToCreate === []) {
                throw ValidationException::withMessages([
                    'quantities' => 'Vui lòng nhập số lượng giao lớn hơn 0 cho ít nhất 1 dòng hàng.',
                ]);
            }

            $code = $this->sequenceGenerator->next('delivery');
            $delivery = Delivery::query()->create([
                'code' => $code,
                'order_id' => $order->id,
                'customer_id' => $order->customer_id,
                'warehouse_id' => $warehouse->id,
                'shipping_address_snapshot' => $meta['shipping_address_snapshot'] ?? $order->shipping_address_snapshot,
                'receiver_name' => $meta['receiver_name'] ?? $order->receiver_name,
                'receiver_phone' => $meta['receiver_phone'] ?? $order->receiver_phone,
                'expected_delivery_date' => $meta['expected_delivery_date'] ?? $order->expected_delivery_date,
                'carrier_name' => $meta['carrier_name'] ?? null,
                'tracking_number' => $meta['tracking_number'] ?? null,
                'shipping_fee' => number_format((float) ($meta['shipping_fee'] ?? 0), 2, '.', ''),
                'status' => 'draft',
                'handled_by' => $actor->id,
                'created_by' => $actor->id,
                'updated_by' => $actor->id,
                'notes' => $meta['notes'] ?? null,
                'version' => 1,
            ]);

            foreach ($linesToCreate as $item) {
                /** @var OrderLine $oLine */
                $oLine = $item['order_line'];
                DeliveryLine::query()->create([
                    'delivery_id' => $delivery->id,
                    'order_line_id' => $oLine->id,
                    'product_id' => $oLine->product_id,
                    'product_sku_snapshot' => $oLine->product_sku_snapshot,
                    'product_name_snapshot' => $oLine->product_name_snapshot,
                    'unit_name_snapshot' => $oLine->unit_name_snapshot,
                    'quantity' => $item['quantity'],
                ]);
            }

            $this->auditLogger->log('delivery.created', $delivery, null, ['code' => $delivery->code, 'order_id' => $order->id], null, null, 'web', $actor);

            return $delivery->load('lines');
        });
    }

    /**
     * Step 2: Issue physical stock from warehouse (draft|pending_issue -> issued).
     * Decrements on_hand_qty via InventoryLedgerService without yet marking order_lines as delivered.
     */
    public function issueStock(Delivery $delivery, User $actor): Delivery
    {
        if (! in_array($delivery->status, ['draft', 'pending_issue'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Phiếu giao không ở trạng thái cho phép xuất kho.',
            ]);
        }

        return DB::transaction(function () use ($delivery, $actor): Delivery {
            $delivery->load(['warehouse', 'lines.product', 'lines.orderLine']);

            foreach ($delivery->lines as $line) {
                if ($line->product !== null && $line->product->track_inventory) {
                    $this->inventoryLedger->issue(
                        warehouse: $delivery->warehouse,
                        product: $line->product,
                        quantity: (string) $line->quantity,
                        movementType: 'issue',
                        referenceType: Delivery::class,
                        referenceId: $delivery->id,
                        note: "Xuất kho giao hàng theo phiếu {$delivery->code}",
                        actor: $actor,
                        idempotencyKey: "delivery-issue-{$delivery->id}-line-{$line->id}",
                        consumeReservationLine: $line->orderLine,
                    );
                }
            }

            $delivery->update([
                'status' => 'issued',
                'issued_at' => now(),
                'updated_by' => $actor->id,
                'version' => $delivery->version + 1,
            ]);

            if ($delivery->order && $delivery->order->order_status === 'confirmed') {
                $delivery->order->update(['order_status' => 'processing', 'updated_by' => $actor->id]);
            }

            $this->auditLogger->log('delivery.issued', $delivery, null, ['status' => 'issued'], null, null, 'web', $actor);

            return $delivery->fresh();
        });
    }

    /**
     * Step 3: Confirm customer received goods (issued|in_transit -> delivered).
     * Increments order_lines.delivered_qty and updates orders.delivery_status projection.
     */
    public function markDelivered(Delivery $delivery, User $actor): Delivery
    {
        if (! in_array($delivery->status, ['issued', 'in_transit'], true)) {
            throw ValidationException::withMessages([
                'status' => 'Chỉ xác nhận đã giao đối với phiếu đã xuất kho hoặc đang giao.',
            ]);
        }

        return DB::transaction(function () use ($delivery, $actor): Delivery {
            $delivery->load(['lines.orderLine', 'order.lines']);

            foreach ($delivery->lines as $dLine) {
                $oLine = $dLine->orderLine;
                if ($oLine !== null) {
                    $newDelivered = bcadd((string) $oLine->delivered_qty, (string) $dLine->quantity, 4);
                    $targetQty = bcsub((string) $oLine->ordered_qty, (string) $oLine->cancelled_qty, 4);
                    $fulfillment = bccomp($newDelivered, $targetQty, 4) >= 0 ? 'fulfilled' : 'partial';

                    $oLine->update([
                        'delivered_qty' => $newDelivered,
                        'fulfillment_status' => $fulfillment,
                    ]);
                }
            }

            $delivery->update([
                'status' => 'delivered',
                'delivered_at' => now(),
                'updated_by' => $actor->id,
                'version' => $delivery->version + 1,
            ]);

            $this->syncOrderDeliveryStatus($delivery->order, $actor);

            $this->auditLogger->log('delivery.delivered', $delivery, null, ['status' => 'delivered'], null, null, 'web', $actor);

            return $delivery->fresh();
        });
    }

    /**
     * Step 4: Failed delivery returned to warehouse (or quarantine warehouse).
     */
    public function markFailedAndReturn(Delivery $delivery, Warehouse $returnWarehouse, string $reason, User $actor): Delivery
    {
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Bắt buộc nhập lý do giao thất bại / hoàn hàng.']);
        }

        if (! in_array($delivery->status, ['issued', 'in_transit', 'failed'], true)) {
            throw ValidationException::withMessages(['status' => 'Chỉ hoàn hàng đối với phiếu đã xuất kho chưa hoàn tất giao.']);
        }

        return DB::transaction(function () use ($delivery, $returnWarehouse, $reason, $actor): Delivery {
            $delivery->load(['lines.product']);

            foreach ($delivery->lines as $line) {
                if ($line->product !== null && $line->product->track_inventory) {
                    $this->inventoryLedger->receive(
                        warehouse: $returnWarehouse,
                        product: $line->product,
                        quantity: (string) $line->quantity,
                        movementType: $returnWarehouse->is_quarantine ? 'quarantine_in' : 'return_in',
                        referenceType: Delivery::class,
                        referenceId: $delivery->id,
                        note: "Hoàn hàng từ phiếu giao {$delivery->code}: {$reason}",
                        actor: $actor,
                        idempotencyKey: "delivery-return-{$delivery->id}-line-{$line->id}",
                    );
                }
            }

            $delivery->update([
                'status' => 'returned',
                'notes' => trim(($delivery->notes ? $delivery->notes."\n" : '').'Hoàn hàng: '.trim($reason)),
                'updated_by' => $actor->id,
                'version' => $delivery->version + 1,
            ]);

            $this->auditLogger->log('delivery.returned', $delivery, null, ['status' => 'returned', 'return_warehouse_id' => $returnWarehouse->id], trim($reason), null, 'web', $actor);

            return $delivery->fresh();
        });
    }

    public function cancel(Delivery $delivery, string $reason, User $actor): Delivery
    {
        if (! in_array($delivery->status, ['draft', 'pending_issue'], true)) {
            throw ValidationException::withMessages(['status' => 'Chỉ có thể hủy phiếu giao hàng chưa xuất kho.']);
        }

        $delivery->update([
            'status' => 'cancelled',
            'notes' => trim(($delivery->notes ? $delivery->notes."\n" : '').'Hủy: '.trim($reason)),
            'updated_by' => $actor->id,
            'version' => $delivery->version + 1,
        ]);

        $this->auditLogger->log('delivery.cancelled', $delivery, null, ['status' => 'cancelled'], trim($reason), null, 'web', $actor);

        return $delivery;
    }

    private function syncOrderDeliveryStatus(Order $order, User $actor): void
    {
        $order->load('lines');

        $anyDelivered = false;
        $allDelivered = true;

        foreach ($order->lines as $line) {
            $target = bcsub((string) $line->ordered_qty, (string) $line->cancelled_qty, 4);
            if (bccomp((string) $line->delivered_qty, '0', 4) > 0) {
                $anyDelivered = true;
            }
            if (bccomp((string) $line->delivered_qty, $target, 4) < 0) {
                $allDelivered = false;
            }
        }

        $newStatus = $allDelivered && $anyDelivered
            ? 'delivered'
            : ($anyDelivered ? 'partially_delivered' : 'not_delivered');

        $order->update([
            'delivery_status' => $newStatus,
            'updated_by' => $actor->id,
        ]);
    }
}
