<?php

namespace App\Domains\Inventory\Services;

use App\Domains\System\Services\AuditLoggerService;
use App\Domains\System\Services\NumberSequenceGenerator;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\Product;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestLine;
use App\Models\StockBalance;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseRequestService
{
    public function __construct(
        private readonly NumberSequenceGenerator $sequenceGenerator,
        private readonly InventoryLedgerService $inventoryLedger,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    /**
     * Compute real shortage per order line:
     * shortage_qty = max(0, remaining_to_deliver - available_qty - already_requested_open_qty).
     *
     * @return list<array{order_line: OrderLine, product: Product, shortage_qty: string, available_qty: string}>
     */
    public function calculateShortages(Order $order, Warehouse $warehouse): array
    {
        $order->loadMissing('lines.product');

        $shortages = [];
        foreach ($order->lines as $line) {
            if ($line->product === null || ! $line->product->track_inventory) {
                continue;
            }

            $remainingToDeliver = $line->remainingToDeliver();
            if (bccomp($remainingToDeliver, '0', 4) <= 0) {
                continue;
            }

            $balance = StockBalance::query()
                ->where('warehouse_id', $warehouse->id)
                ->where('product_id', $line->product_id)
                ->first();
            $available = (string) ($balance?->available_qty ?? '0.0000');

            $openRequested = number_format(
                (float) PurchaseRequestLine::query()
                    ->where('order_line_id', $line->id)
                    ->whereHas('purchaseRequest', fn ($q) => $q->whereNotIn('status', ['cancelled', 'rejected', 'received']))
                    ->sum('requested_qty'),
                4,
                '.',
                ''
            );

            $need = bcsub(bcsub($remainingToDeliver, $available, 4), $openRequested, 4);
            if (bccomp($need, '0', 4) > 0) {
                $shortages[] = [
                    'order_line' => $line,
                    'product' => $line->product,
                    'shortage_qty' => $need,
                    'available_qty' => $available,
                ];
            }
        }

        return $shortages;
    }

    public function createFromOrder(
        Order $order,
        Warehouse $warehouse,
        User $actor,
        ?string $neededDate = null,
        ?string $notes = null,
    ): PurchaseRequest {
        $shortages = $this->calculateShortages($order, $warehouse);

        if ($shortages === []) {
            throw ValidationException::withMessages([
                'purchase_request' => 'Đơn hàng hiện không có dòng hàng nào thiếu tồn kho chưa được lập yêu cầu mua hàng.',
            ]);
        }

        return DB::transaction(function () use ($order, $shortages, $actor, $neededDate, $notes): PurchaseRequest {
            $pr = PurchaseRequest::query()->create([
                'code' => $this->sequenceGenerator->next('purchase_request'),
                'request_date' => now(config('crm.business_timezone'))->toDateString(),
                'needed_date' => $neededDate ?? $order->expected_delivery_date,
                'order_id' => $order->id,
                'owner_id' => $actor->id,
                'created_by' => $actor->id,
                'status' => 'draft',
                'notes' => $notes,
                'version' => 1,
            ]);

            foreach ($shortages as $item) {
                PurchaseRequestLine::query()->create([
                    'purchase_request_id' => $pr->id,
                    'order_id' => $order->id,
                    'order_line_id' => $item['order_line']->id,
                    'product_id' => $item['product']->id,
                    'product_name_snapshot' => $item['product']->name,
                    'requested_qty' => $item['shortage_qty'],
                    'estimated_unit_cost' => (string) $item['product']->purchase_price,
                ]);
            }

            $this->auditLogger->log('purchase_request.created', $pr, null, ['code' => $pr->code, 'order_id' => $order->id], $notes, null, 'web', $actor);

            return $pr->load('lines');
        });
    }

    public function approve(PurchaseRequest $pr, User $actor): PurchaseRequest
    {
        if (! in_array($pr->status, ['draft', 'pending_approval'], true)) {
            throw ValidationException::withMessages(['status' => 'Yêu cầu mua hàng không ở trạng thái chờ duyệt.']);
        }

        $pr->update([
            'status' => 'approved',
            'approved_by' => $actor->id,
            'approved_at' => now(),
            'version' => $pr->version + 1,
        ]);

        $this->auditLogger->log('purchase_request.approved', $pr, null, ['status' => 'approved'], null, null, 'web', $actor);

        return $pr;
    }

    public function receiveGoods(PurchaseRequest $pr, Warehouse $warehouse, User $actor): PurchaseRequest
    {
        if (! in_array($pr->status, ['approved', 'ordered', 'partially_received'], true)) {
            throw ValidationException::withMessages(['status' => 'Yêu cầu mua hàng phải được duyệt trước khi nhập kho.']);
        }

        return DB::transaction(function () use ($pr, $warehouse, $actor): PurchaseRequest {
            $pr->load('lines.product');

            foreach ($pr->lines as $line) {
                $remaining = bcsub((string) $line->requested_qty, (string) $line->received_qty, 4);
                if (bccomp($remaining, '0', 4) > 0 && $line->product !== null && $line->product->track_inventory) {
                    $this->inventoryLedger->receive(
                        warehouse: $warehouse,
                        product: $line->product,
                        quantity: $remaining,
                        movementType: 'receipt',
                        referenceType: PurchaseRequest::class,
                        referenceId: $pr->id,
                        note: "Nhập kho từ Yêu cầu mua hàng {$pr->code}",
                        actor: $actor,
                        idempotencyKey: "pr-receive-{$pr->id}-line-{$line->id}",
                    );

                    $line->update([
                        'purchased_qty' => $line->requested_qty,
                        'received_qty' => $line->requested_qty,
                    ]);
                }
            }

            $pr->update([
                'status' => 'received',
                'version' => $pr->version + 1,
            ]);

            $this->auditLogger->log('purchase_request.received', $pr, null, ['status' => 'received', 'warehouse_id' => $warehouse->id], null, null, 'web', $actor);

            return $pr->fresh();
        });
    }
}
