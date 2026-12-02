<?php

namespace App\Http\Controllers\Inventory;

use App\Domains\Inventory\Services\InventoryLedgerService;
use App\Http\Controllers\Controller;
use App\Models\OrderLine;
use App\Models\Product;
use App\Models\StockBalance;
use App\Models\StockMovement;
use App\Models\StockReservation;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function __construct(
        private readonly InventoryLedgerService $ledgerService,
    ) {}

    public function index(Request $request): View
    {
        $warehouseId = $request->integer('warehouse_id') ?: null;

        $balancesQuery = StockBalance::query()->with(['warehouse', 'product.baseUnit']);
        if ($warehouseId) {
            $balancesQuery->where('warehouse_id', $warehouseId);
        }

        $balances = $balancesQuery->orderByDesc('updated_at')->paginate(25)->withQueryString();

        $movements = StockMovement::query()
            ->with(['warehouse', 'product', 'creator'])
            ->when($warehouseId, fn ($q) => $q->where('warehouse_id', $warehouseId))
            ->orderByDesc('moved_at')
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        return view('inventory.index', [
            'pageTitle' => 'Kho & Sổ Cái Tồn Kho | CRM App',
            'warehouses' => Warehouse::query()->where('is_active', true)->orderByDesc('is_default')->orderBy('name')->get(),
            'products' => Product::query()->where('status', 'active')->where('track_inventory', true)->orderBy('name')->get(['id', 'sku', 'name']),
            'selectedWarehouseId' => $warehouseId,
            'balances' => $balances,
            'movements' => $movements,
        ]);
    }

    public function receive(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['required', 'numeric', 'gt:0'],
            'movement_type' => ['required', 'in:opening,receipt,adjustment'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $warehouse = Warehouse::query()->findOrFail((int) $validated['warehouse_id']);
        $product = Product::query()->findOrFail((int) $validated['product_id']);

        $this->ledgerService->receive(
            warehouse: $warehouse,
            product: $product,
            quantity: (string) $validated['quantity'],
            movementType: $validated['movement_type'],
            referenceType: null,
            referenceId: null,
            note: $validated['note'] ?? 'Nhập kho thủ công',
            actor: $actor,
        );

        return back()->with('status', "Đã nhập kho {$validated['quantity']} {$product->name} vào {$warehouse->name}.");
    }

    public function reserveOrderLine(Request $request, OrderLine $orderLine): RedirectResponse
    {
        $validated = $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'quantity' => ['required', 'numeric', 'gt:0'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $warehouse = Warehouse::query()->findOrFail((int) $validated['warehouse_id']);

        $this->ledgerService->reserve($warehouse, $orderLine, (string) $validated['quantity'], $actor);

        return back()->with('status', "Đã giữ hàng {$validated['quantity']} cho dòng {$orderLine->product_name_snapshot}.");
    }

    public function releaseReservation(Request $request, StockReservation $reservation): RedirectResponse
    {
        $this->ledgerService->releaseReservation($reservation, $request->user());

        return back()->with('status', 'Đã giải phóng giữ hàng.');
    }
}
