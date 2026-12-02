<?php

namespace App\Http\Controllers\Sales;

use App\Domains\Sales\Actions\ConvertQuotationToOrderAction;
use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QuotationConversionController extends Controller
{
    public function __construct(
        private readonly ConvertQuotationToOrderAction $convertAction,
    ) {}

    public function create(Quotation $quotation): View
    {
        $quotation->load(['customer', 'currentLines.orderAllocations']);

        $contracts = Contract::query()
            ->where('customer_id', $quotation->customer_id)
            ->whereIn('status', ['active', 'draft'])
            ->orderByDesc('id')
            ->get(['id', 'code', 'contract_number', 'title']);

        return view('sales.orders.convert-from-quotation', [
            'pageTitle' => "Chuyển Báo Giá {$quotation->code} Thành Đơn Hàng | CRM App",
            'quotation' => $quotation,
            'contracts' => $contracts,
        ]);
    }

    public function store(Request $request, Quotation $quotation): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:200'],
            'customer_po' => ['nullable', 'string', 'max:80'],
            'contract_id' => ['nullable', 'exists:contracts,id'],
            'order_date' => ['required', 'date'],
            'expected_delivery_date' => ['nullable', 'date'],
            'payment_due_date' => ['nullable', 'date'],
            'quantities' => ['required', 'array', 'min:1'],
            'quantities.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        $order = $this->convertAction->execute(
            $quotation,
            $validated['quantities'],
            $actor,
            [
                'title' => $validated['title'] ?? null,
                'customer_po' => $validated['customer_po'] ?? null,
                'contract_id' => $validated['contract_id'] ?? null,
                'order_date' => $validated['order_date'],
                'expected_delivery_date' => $validated['expected_delivery_date'] ?? null,
                'payment_due_date' => $validated['payment_due_date'] ?? null,
            ]
        );

        return redirect()->route('orders.show', $order)
            ->with('status', "Đã chuyển đổi Báo giá {$quotation->code} sang Đơn hàng {$order->code}.");
    }
}
