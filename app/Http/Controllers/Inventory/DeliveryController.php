<?php

namespace App\Http\Controllers\Inventory;

use App\Domains\Inventory\Services\DeliveryFulfillmentService;
use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeliveryController extends Controller
{
    public function __construct(
        private readonly DeliveryFulfillmentService $deliveryService,
    ) {}

    public function index(Request $request): View
    {
        $status = trim((string) $request->query('status', ''));

        $deliveries = Delivery::query()
            ->with(['order', 'customer', 'warehouse'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('inventory.deliveries.index', [
            'pageTitle' => 'Quản Lý Giao Hàng | CRM App',
            'deliveries' => $deliveries,
            'status' => $status,
        ]);
    }

    public function createFromOrder(Order $order): View
    {
        $order->load(['customer', 'lines']);
        $warehouses = Warehouse::query()->where('is_active', true)->where('is_quarantine', false)->orderByDesc('is_default')->get();

        return view('inventory.deliveries.create-from-order', [
            'pageTitle' => "Tạo Phiếu Giao Hàng cho {$order->code} | CRM App",
            'order' => $order,
            'warehouses' => $warehouses,
        ]);
    }

    public function storeFromOrder(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'expected_delivery_date' => ['nullable', 'date'],
            'carrier_name' => ['nullable', 'string', 'max:120'],
            'tracking_number' => ['nullable', 'string', 'max:100'],
            'shipping_fee' => ['nullable', 'numeric', 'min:0'],
            'receiver_name' => ['nullable', 'string', 'max:150'],
            'receiver_phone' => ['nullable', 'string', 'max:32'],
            'shipping_address_snapshot' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'quantities' => ['required', 'array', 'min:1'],
            'quantities.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $warehouse = Warehouse::query()->findOrFail((int) $validated['warehouse_id']);

        $delivery = $this->deliveryService->createFromOrder(
            $order,
            $warehouse,
            $validated['quantities'],
            $validated,
            $actor,
        );

        return redirect()->route('deliveries.show', $delivery)
            ->with('status', "Đã tạo Phiếu giao hàng {$delivery->code}.");
    }

    public function show(Delivery $delivery): View
    {
        $delivery->load(['order', 'customer', 'warehouse', 'handler', 'lines.orderLine']);

        return view('inventory.deliveries.show', [
            'pageTitle' => "{$delivery->code} | Giao Hàng | CRM App",
            'delivery' => $delivery,
            'warehouses' => Warehouse::query()->where('is_active', true)->orderByDesc('is_quarantine')->get(),
        ]);
    }

    public function issue(Request $request, Delivery $delivery): RedirectResponse
    {
        $this->deliveryService->issueStock($delivery, $request->user());

        return back()->with('status', "Đã xuất kho cho Phiếu giao {$delivery->code}.");
    }

    public function markDelivered(Request $request, Delivery $delivery): RedirectResponse
    {
        $this->deliveryService->markDelivered($delivery, $request->user());

        return back()->with('status', "Đã xác nhận giao hàng thành công cho Phiếu giao {$delivery->code}.");
    }

    public function markReturned(Request $request, Delivery $delivery): RedirectResponse
    {
        $validated = $request->validate([
            'return_warehouse_id' => ['required', 'exists:warehouses,id'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $warehouse = Warehouse::query()->findOrFail((int) $validated['return_warehouse_id']);
        $this->deliveryService->markFailedAndReturn($delivery, $warehouse, $validated['reason'], $request->user());

        return back()->with('status', "Đã ghi nhận hoàn hàng nhập kho {$warehouse->name} cho Phiếu giao {$delivery->code}.");
    }

    public function cancel(Request $request, Delivery $delivery): RedirectResponse
    {
        $validated = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $this->deliveryService->cancel($delivery, $validated['reason'], $request->user());

        return back()->with('status', "Đã hủy Phiếu giao {$delivery->code}.");
    }
}
