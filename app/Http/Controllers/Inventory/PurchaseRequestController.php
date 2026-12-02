<?php

namespace App\Http\Controllers\Inventory;

use App\Domains\Inventory\Services\PurchaseRequestService;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PurchaseRequest;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PurchaseRequestController extends Controller
{
    public function __construct(
        private readonly PurchaseRequestService $prService,
    ) {}

    public function index(): View
    {
        $requests = PurchaseRequest::query()
            ->with(['order', 'owner', 'lines.product'])
            ->orderByDesc('id')
            ->paginate(25);

        return view('inventory.purchase-requests.index', [
            'pageTitle' => 'Yêu Cầu Mua Hàng | CRM App',
            'requests' => $requests,
            'warehouses' => Warehouse::query()->where('is_active', true)->where('is_quarantine', false)->orderByDesc('is_default')->get(),
        ]);
    }

    public function storeFromOrder(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
            'needed_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $warehouse = Warehouse::query()->findOrFail((int) $validated['warehouse_id']);

        $pr = $this->prService->createFromOrder(
            $order,
            $warehouse,
            $request->user(),
            $validated['needed_date'] ?? null,
            $validated['notes'] ?? null,
        );

        return redirect()->route('purchase-requests.index')
            ->with('status', "Đã lập Yêu cầu mua hàng {$pr->code} cho phần thiếu tồn của đơn {$order->code}.");
    }

    public function approve(Request $request, PurchaseRequest $purchaseRequest): RedirectResponse
    {
        $this->prService->approve($purchaseRequest, $request->user());

        return back()->with('status', "Đã phê duyệt Yêu cầu mua hàng {$purchaseRequest->code}.");
    }

    public function receive(Request $request, PurchaseRequest $purchaseRequest): RedirectResponse
    {
        $validated = $request->validate([
            'warehouse_id' => ['required', 'exists:warehouses,id'],
        ]);

        $warehouse = Warehouse::query()->findOrFail((int) $validated['warehouse_id']);
        $this->prService->receiveGoods($purchaseRequest, $warehouse, $request->user());

        return back()->with('status', "Đã nhập kho hàng hóa từ Yêu cầu mua hàng {$purchaseRequest->code}.");
    }
}
