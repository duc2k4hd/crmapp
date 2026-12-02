<?php

namespace App\Http\Controllers\Sales;

use App\Domains\Sales\Services\SalesReturnService;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\SalesReturn;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SalesReturnController extends Controller
{
    public function __construct(
        private readonly SalesReturnService $returnService,
    ) {}

    public function index(): View
    {
        $returns = SalesReturn::query()
            ->with(['customer', 'order'])
            ->orderByDesc('return_date')
            ->orderByDesc('id')
            ->paginate(25);

        return view('sales.returns.index', [
            'pageTitle' => 'Trả Lại Hàng Bán | CRM App',
            'returns' => $returns,
        ]);
    }

    public function createFromOrder(Order $order): View
    {
        $order->load(['customer', 'lines']);

        return view('sales.returns.create-from-order', [
            'pageTitle' => "Đề Nghị Trả Hàng cho {$order->code} | CRM App",
            'order' => $order,
        ]);
    }

    public function storeFromOrder(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'return_date' => ['required', 'date'],
            'reason_type' => ['required', 'in:defective,wrong_item,customer_change,damaged_in_transit,other'],
            'reason_note' => ['nullable', 'string', 'max:500'],
            'handling_method' => ['required', 'in:credit_note,refund,exchange'],
            'quantities' => ['required', 'array', 'min:1'],
            'quantities.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        $return = $this->returnService->createFromOrder(
            $order,
            $validated['quantities'],
            $validated,
            $request->user(),
        );

        return redirect()->route('sales-returns.show', $return)
            ->with('status', "Đã lập Đề nghị trả hàng {$return->code}.");
    }

    public function show(SalesReturn $salesReturn): View
    {
        $salesReturn->load(['customer', 'order', 'lines', 'receipts.inspector']);

        return view('sales.returns.show', [
            'pageTitle' => "{$salesReturn->code} | Trả Lại Hàng Bán | CRM App",
            'salesReturn' => $salesReturn,
            'goodWarehouses' => Warehouse::query()->where('is_active', true)->where('is_quarantine', false)->orderByDesc('is_default')->get(),
            'quarantineWarehouses' => Warehouse::query()->where('is_active', true)->orderByDesc('is_quarantine')->get(),
        ]);
    }

    public function approve(Request $request, SalesReturn $salesReturn): RedirectResponse
    {
        $this->returnService->approve($salesReturn, $request->user());

        return back()->with('status', "Đã phê duyệt Đề nghị trả hàng {$salesReturn->code}.");
    }

    public function receive(Request $request, SalesReturn $salesReturn): RedirectResponse
    {
        $validated = $request->validate([
            'good_warehouse_id' => ['required', 'exists:warehouses,id'],
            'quarantine_warehouse_id' => ['required', 'exists:warehouses,id'],
            'note' => ['nullable', 'string', 'max:500'],
            'inspection' => ['required', 'array'],
            'inspection.*.passed_qty' => ['required', 'numeric', 'min:0'],
            'inspection.*.damaged_qty' => ['required', 'numeric', 'min:0'],
        ]);

        $goodWh = Warehouse::query()->findOrFail((int) $validated['good_warehouse_id']);
        $quarWh = Warehouse::query()->findOrFail((int) $validated['quarantine_warehouse_id']);

        $this->returnService->receiveAndInspect(
            $salesReturn,
            $goodWh,
            $quarWh,
            $validated['inspection'],
            $validated['note'] ?? null,
            $request->user(),
        );

        return back()->with('status', "Đã nhận và kiểm hàng nhập kho cho {$salesReturn->code}.");
    }

    public function finalize(Request $request, SalesReturn $salesReturn): RedirectResponse
    {
        $this->returnService->finalizeFinance($salesReturn, $request->user());

        return back()->with('status', "Đã hoàn tất điều chỉnh doanh số và công nợ cho {$salesReturn->code}.");
    }
}
