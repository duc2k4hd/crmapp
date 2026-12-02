<?php

namespace App\Domains\Inventory\Services;

use App\Domains\System\Services\AuditLoggerService;
use App\Models\OrderLine;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\StockReservation;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InventoryLedgerService
{
    public function __construct(
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function receive(
        Warehouse $warehouse,
        Product $product,
        string $quantity,
        string $movementType,
        ?string $referenceType,
        ?int $referenceId,
        ?string $note,
        User $actor,
        ?string $idempotencyKey = null,
    ): StockMovement {
        if (! $product->track_inventory) {
            throw ValidationException::withMessages([
                'product_id' => "Sản phẩm '{$product->name}' không theo dõi tồn kho.",
            ]);
        }

        $qty = number_format((float) $quantity, 4, '.', '');
        if (bccomp($qty, '0', 4) <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Số lượng nhập kho phải lớn hơn 0.']);
        }

        $idemKey = $idempotencyKey ?: 'sm-in-'.$warehouse->id.'-'.$product->id.'-'.Str::uuid();
        $existing = StockMovement::query()->where('idempotency_key', $idemKey)->first();
        if ($existing !== null) {
            return $existing;
        }

        return DB::transaction(function () use ($warehouse, $product, $qty, $movementType, $referenceType, $referenceId, $note, $actor, $idemKey): StockMovement {
            $balance = $this->lockOrCreateBalance($warehouse->id, $product->id);

            $newOnHand = bcadd((string) $balance->on_hand_qty, $qty, 4);
            $newAvailable = bcsub($newOnHand, (string) $balance->reserved_qty, 4);

            $balance->update([
                'on_hand_qty' => $newOnHand,
                'available_qty' => $newAvailable,
            ]);

            $movement = StockMovement::query()->create([
                'movement_no' => $this->nextMovementNo('NK'),
                'warehouse_id' => $warehouse->id,
                'product_id' => $product->id,
                'unit_id' => $product->base_unit_id,
                'movement_type' => $movementType,
                'qty_delta' => $qty,
                'balance_after' => $newOnHand,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'note' => $note,
                'idempotency_key' => $idemKey,
                'created_by' => $actor->id,
                'moved_at' => now(),
            ]);

            $this->auditLogger->log('inventory.received', $movement, null, [
                'warehouse_id' => $warehouse->id,
                'product_id' => $product->id,
                'qty' => $qty,
                'balance_after' => $newOnHand,
            ], $note, null, 'web', $actor);

            return $movement;
        });
    }

    public function issue(
        Warehouse $warehouse,
        Product $product,
        string $quantity,
        string $movementType,
        ?string $referenceType,
        ?int $referenceId,
        ?string $note,
        User $actor,
        ?string $idempotencyKey = null,
        ?OrderLine $consumeReservationLine = null,
    ): StockMovement {
        if (! $product->track_inventory) {
            throw ValidationException::withMessages([
                'product_id' => "Sản phẩm '{$product->name}' không theo dõi tồn kho.",
            ]);
        }

        $qty = number_format((float) $quantity, 4, '.', '');
        if (bccomp($qty, '0', 4) <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Số lượng xuất kho phải lớn hơn 0.']);
        }

        $idemKey = $idempotencyKey ?: 'sm-out-'.$warehouse->id.'-'.$product->id.'-'.Str::uuid();
        $existing = StockMovement::query()->where('idempotency_key', $idemKey)->first();
        if ($existing !== null) {
            return $existing;
        }

        return DB::transaction(function () use (
            $warehouse, $product, $qty, $movementType, $referenceType, $referenceId, $note, $actor, $idemKey, $consumeReservationLine
        ): StockMovement {
            $balance = $this->lockOrCreateBalance($warehouse->id, $product->id);

            // Nếu xuất kho cho một dòng đơn hàng đã giữ hàng -> tiêu thụ phần giữ hàng tương ứng
            $consumedReserved = '0.0000';
            if ($consumeReservationLine !== null) {
                $reservations = StockReservation::query()
                    ->where('warehouse_id', $warehouse->id)
                    ->where('order_line_id', $consumeReservationLine->id)
                    ->whereIn('status', ['active', 'partially_fulfilled'])
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                $leftToConsume = $qty;
                foreach ($reservations as $res) {
                    if (bccomp($leftToConsume, '0', 4) <= 0) {
                        break;
                    }
                    $remRes = $res->remainingReserved();
                    $take = bccomp($leftToConsume, $remRes, 4) >= 0 ? $remRes : $leftToConsume;
                    if (bccomp($take, '0', 4) > 0) {
                        $newFulfilled = bcadd((string) $res->fulfilled_qty, $take, 4);
                        $res->update([
                            'fulfilled_qty' => $newFulfilled,
                            'status' => bccomp($newFulfilled, (string) $res->reserved_qty, 4) >= 0 ? 'fulfilled' : 'partially_fulfilled',
                        ]);
                        $consumedReserved = bcadd($consumedReserved, $take, 4);
                        $leftToConsume = bcsub($leftToConsume, $take, 4);
                    }
                }

                if (bccomp($consumedReserved, '0', 4) > 0) {
                    $newLineReserved = bcsub((string) $consumeReservationLine->reserved_qty, $consumedReserved, 4);
                    $consumeReservationLine->update([
                        'reserved_qty' => bccomp($newLineReserved, '0', 4) > 0 ? $newLineReserved : '0.0000',
                    ]);
                }
            }

            $newOnHand = bcsub((string) $balance->on_hand_qty, $qty, 4);
            $newReserved = bcsub((string) $balance->reserved_qty, $consumedReserved, 4);
            if (bccomp($newReserved, '0', 4) < 0) {
                $newReserved = '0.0000';
            }
            $newAvailable = bcsub($newOnHand, $newReserved, 4);

            if (! $warehouse->allow_negative_stock && (bccomp($newOnHand, '0', 4) < 0 || bccomp($newAvailable, '0', 4) < 0)) {
                throw ValidationException::withMessages([
                    'quantity' => "Không đủ tồn kho khả dụng cho '{$product->name}' tại kho {$warehouse->name} (tồn vật lý: {$balance->on_hand_qty}, khả dụng: {$balance->available_qty}).",
                ]);
            }

            $balance->update([
                'on_hand_qty' => $newOnHand,
                'reserved_qty' => $newReserved,
                'available_qty' => $newAvailable,
            ]);

            $movement = StockMovement::query()->create([
                'movement_no' => $this->nextMovementNo('XK'),
                'warehouse_id' => $warehouse->id,
                'product_id' => $product->id,
                'unit_id' => $product->base_unit_id,
                'movement_type' => $movementType,
                'qty_delta' => bcmul($qty, '-1', 4),
                'balance_after' => $newOnHand,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'note' => $note,
                'idempotency_key' => $idemKey,
                'created_by' => $actor->id,
                'moved_at' => now(),
            ]);

            $this->auditLogger->log('inventory.issued', $movement, null, [
                'warehouse_id' => $warehouse->id,
                'product_id' => $product->id,
                'qty' => $qty,
                'balance_after' => $newOnHand,
            ], $note, null, 'web', $actor);

            return $movement;
        });
    }

    /**
     * Reserve available stock for an OrderLine. Reduces available_qty without touching on_hand_qty.
     */
    public function reserve(Warehouse $warehouse, OrderLine $orderLine, string $quantity, User $actor): StockReservation
    {
        $product = $orderLine->product;
        if ($product === null || ! $product->track_inventory) {
            throw ValidationException::withMessages([
                'order_line_id' => 'Dòng hàng không theo dõi tồn kho nên không cần giữ hàng.',
            ]);
        }

        $qty = number_format((float) $quantity, 4, '.', '');
        if (bccomp($qty, '0', 4) <= 0) {
            throw ValidationException::withMessages(['quantity' => 'Số lượng giữ hàng phải lớn hơn 0.']);
        }

        return DB::transaction(function () use ($warehouse, $orderLine, $product, $qty, $actor): StockReservation {
            $balance = $this->lockOrCreateBalance($warehouse->id, $product->id);

            if (bccomp($qty, (string) $balance->available_qty, 4) > 0) {
                throw ValidationException::withMessages([
                    'quantity' => "Không đủ tồn khả dụng để giữ hàng cho '{$product->name}' (khả dụng: {$balance->available_qty}, yêu cầu: {$qty}).",
                ]);
            }

            $newReserved = bcadd((string) $balance->reserved_qty, $qty, 4);
            $newAvailable = bcsub((string) $balance->on_hand_qty, $newReserved, 4);

            $balance->update([
                'reserved_qty' => $newReserved,
                'available_qty' => $newAvailable,
            ]);

            $orderLine->update([
                'reserved_qty' => bcadd((string) $orderLine->reserved_qty, $qty, 4),
            ]);

            $reservation = StockReservation::query()->create([
                'warehouse_id' => $warehouse->id,
                'product_id' => $product->id,
                'order_id' => $orderLine->order_id,
                'order_line_id' => $orderLine->id,
                'reserved_qty' => $qty,
                'fulfilled_qty' => '0.0000',
                'status' => 'active',
                'reserved_by' => $actor->id,
            ]);

            $this->auditLogger->log('inventory.reserved', $reservation, null, [
                'warehouse_id' => $warehouse->id,
                'product_id' => $product->id,
                'order_id' => $orderLine->order_id,
                'reserved_qty' => $qty,
            ], null, null, 'web', $actor);

            return $reservation;
        });
    }

    public function releaseReservation(StockReservation $reservation, User $actor): void
    {
        if (! in_array($reservation->status, ['active', 'partially_fulfilled'], true)) {
            return;
        }

        DB::transaction(function () use ($reservation, $actor): void {
            $lockedRes = StockReservation::query()->whereKey($reservation->id)->lockForUpdate()->firstOrFail();
            $toRelease = $lockedRes->remainingReserved();

            if (bccomp($toRelease, '0', 4) > 0) {
                $balance = $this->lockOrCreateBalance($lockedRes->warehouse_id, $lockedRes->product_id);
                $newReserved = bcsub((string) $balance->reserved_qty, $toRelease, 4);
                if (bccomp($newReserved, '0', 4) < 0) {
                    $newReserved = '0.0000';
                }
                $balance->update([
                    'reserved_qty' => $newReserved,
                    'available_qty' => bcsub((string) $balance->on_hand_qty, $newReserved, 4),
                ]);

                $line = $lockedRes->orderLine;
                if ($line !== null) {
                    $newLineRes = bcsub((string) $line->reserved_qty, $toRelease, 4);
                    $line->update(['reserved_qty' => bccomp($newLineRes, '0', 4) > 0 ? $newLineRes : '0.0000']);
                }
            }

            $lockedRes->update([
                'status' => 'released',
                'released_at' => now(),
            ]);

            $this->auditLogger->log('inventory.reservation_released', $lockedRes, null, ['released_qty' => $toRelease], null, null, 'web', $actor);
        });
    }

    public function rebuildBalance(int $warehouseId, int $productId): StockBalance
    {
        return DB::transaction(function () use ($warehouseId, $productId): StockBalance {
            $balance = $this->lockOrCreateBalance($warehouseId, $productId);

            $onHand = '0.0000';
            foreach (StockMovement::query()->where('warehouse_id', $warehouseId)->where('product_id', $productId)->pluck('qty_delta') as $delta) {
                $onHand = bcadd($onHand, (string) $delta, 4);
            }

            $reserved = '0.0000';
            $activeRes = StockReservation::query()
                ->where('warehouse_id', $warehouseId)
                ->where('product_id', $productId)
                ->whereIn('status', ['active', 'partially_fulfilled'])
                ->get();
            foreach ($activeRes as $res) {
                $reserved = bcadd($reserved, $res->remainingReserved(), 4);
            }

            $balance->update([
                'on_hand_qty' => $onHand,
                'reserved_qty' => $reserved,
                'available_qty' => bcsub($onHand, $reserved, 4),
            ]);

            return $balance->fresh();
        });
    }

    private function lockOrCreateBalance(int $warehouseId, int $productId): StockBalance
    {
        $balance = StockBalance::query()
            ->where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->lockForUpdate()
            ->first();

        if ($balance !== null) {
            return $balance;
        }

        StockBalance::query()->create([
            'warehouse_id' => $warehouseId,
            'product_id' => $productId,
            'on_hand_qty' => '0.0000',
            'reserved_qty' => '0.0000',
            'available_qty' => '0.0000',
            'incoming_qty' => '0.0000',
        ]);

        return StockBalance::query()
            ->where('warehouse_id', $warehouseId)
            ->where('product_id', $productId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function nextMovementNo(string $prefix): string
    {
        return $prefix.'-'.now(config('crm.business_timezone'))->format('Ymd').'-'.strtoupper(Str::random(6));
    }
}
