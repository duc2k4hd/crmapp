<?php

namespace App\Http\Controllers\Finance;

use App\Domains\Finance\Services\PaymentAllocationService;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Receivable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        private readonly PaymentAllocationService $paymentService,
    ) {}

    public function index(): View
    {
        $payments = Payment::query()
            ->with(['customer', 'verifier'])
            ->orderByDesc('payment_date')
            ->orderByDesc('id')
            ->paginate(25);

        return view('finance.payments.index', [
            'pageTitle' => 'Quản Lý Thanh Toán & Thực Thu | CRM App',
            'payments' => $payments,
            'customers' => Customer::query()->whereNull('merged_into_id')->orderBy('name')->get(['id', 'code', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'payment_date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'gt:0'],
            'payment_method' => ['required', 'in:cash,bank_transfer,card,offset'],
            'payment_kind' => ['nullable', 'in:settlement,deposit,advance'],
            'bank_reference' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'verify_now' => ['nullable', 'boolean'],
        ]);

        $payment = $this->paymentService->create(
            $validated,
            $request->user(),
            $request->boolean('verify_now'),
        );

        return redirect()->route('payments.show', $payment)
            ->with('status', "Đã tạo Phiếu thu {$payment->code}.");
    }

    public function show(Payment $payment): View
    {
        $payment->load(['customer', 'verifier', 'allocations.receivable']);

        $openReceivables = Receivable::query()
            ->where('customer_id', $payment->customer_id)
            ->whereIn('status', ['open', 'partially_settled'])
            ->orderBy('due_date')
            ->orderBy('id')
            ->get();

        return view('finance.payments.show', [
            'pageTitle' => "{$payment->code} | Thanh Toán | CRM App",
            'payment' => $payment,
            'openReceivables' => $openReceivables,
        ]);
    }

    public function verify(Request $request, Payment $payment): RedirectResponse
    {
        $this->paymentService->verify($payment, $request->user());

        return back()->with('status', "Đã xác minh thực thu cho Phiếu thu {$payment->code}.");
    }

    public function allocate(Request $request, Payment $payment): RedirectResponse
    {
        $validated = $request->validate([
            'allocations' => ['required', 'array', 'min:1'],
            'allocations.*' => ['nullable', 'numeric', 'min:0'],
        ]);

        $this->paymentService->allocate($payment, $validated['allocations'], $request->user());

        return back()->with('status', "Đã phân bổ thanh toán từ Phiếu thu {$payment->code}.");
    }
}
