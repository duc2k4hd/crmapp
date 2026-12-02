<?php

namespace App\Http\Controllers\Finance;

use App\Domains\Finance\Services\InvoiceService;
use App\Http\Controllers\Controller;
use App\Models\Invoice;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function __construct(
        private readonly InvoiceService $invoiceService,
    ) {}

    public function index(): View
    {
        $invoices = Invoice::query()
            ->with(['customer', 'orderAllocations.order'])
            ->orderByDesc('id')
            ->paginate(25);

        return view('finance.invoices.index', [
            'pageTitle' => 'Quản Lý Hóa Đơn | CRM App',
            'invoices' => $invoices,
        ]);
    }

    public function requestForOrder(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'invoice_kind' => ['nullable', 'in:internal,commercial,einvoice'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $invoice = $this->invoiceService->requestForOrders([$order->id], $validated, $request->user());

        return redirect()->route('invoices.index')
            ->with('status', "Đã tạo Đề nghị xuất hóa đơn {$invoice->code} cho Đơn hàng {$order->code}.");
    }

    public function issue(Request $request, Invoice $invoice): RedirectResponse
    {
        $validated = $request->validate([
            'invoice_number' => ['required', 'string', 'max:60'],
            'invoice_series' => ['nullable', 'string', 'max:30'],
            'invoice_date' => ['nullable', 'date'],
            'lookup_code' => ['nullable', 'string', 'max:100'],
        ]);

        $this->invoiceService->issue($invoice, $validated, $request->user());

        return back()->with('status', "Đã phát hành Hóa đơn số {$validated['invoice_number']}.");
    }
}
