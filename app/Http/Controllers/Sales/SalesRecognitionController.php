<?php

namespace App\Http\Controllers\Sales;

use App\Domains\SalesRecognition\Services\SalesRecognitionService;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\SalesRecognitionEntry;
use App\Models\SalesRecognitionReversal;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SalesRecognitionController extends Controller
{
    public function __construct(
        private readonly SalesRecognitionService $recognitionService,
    ) {}

    public function index(Request $request): View
    {
        $pendingOrders = Order::query()
            ->with(['customer', 'owner', 'salesRecognitionRequests'])
            ->where('sales_status', 'requested')
            ->orderByDesc('updated_at')
            ->get();

        $entries = SalesRecognitionEntry::query()
            ->with(['order', 'customer', 'approver', 'allocations.user', 'reversals'])
            ->orderByDesc('recognition_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $reversals = SalesRecognitionReversal::query()
            ->with(['order', 'originalEntry', 'creator'])
            ->orderByDesc('reversal_date')
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        $grossSales = '0.00';
        foreach (SalesRecognitionEntry::query()->pluck('recognized_amount') as $v) {
            $grossSales = bcadd($grossSales, (string) $v, 2);
        }

        $totalReversals = '0.00';
        foreach (SalesRecognitionReversal::query()->pluck('reversal_amount') as $v) {
            $totalReversals = bcadd($totalReversals, (string) $v, 2);
        }

        return view('sales.recognitions.index', [
            'pageTitle' => 'Sổ Cái Ghi Nhận Doanh Số | CRM App',
            'pendingOrders' => $pendingOrders,
            'entries' => $entries,
            'reversals' => $reversals,
            'grossSales' => $grossSales,
            'totalReversals' => $totalReversals,
            'netSales' => bcsub($grossSales, $totalReversals, 2),
        ]);
    }

    public function request(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
            'allocations' => ['nullable', 'array'],
            'allocations.*.user_id' => ['required_with:allocations', 'exists:users,id'],
            'allocations.*.role_in_deal' => ['nullable', 'string', 'max:60'],
            'allocations.*.share_percent' => ['required_with:allocations', 'numeric', 'gt:0', 'lte:100'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $allocations = $validated['allocations'] ?? null;

        $this->recognitionService->request($order, $allocations, $validated['note'] ?? null, $actor);

        return back()->with('status', "Đã gửi đề nghị ghi nhận doanh số cho Đơn hàng {$order->code}.");
    }

    public function approve(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'recognition_date' => ['nullable', 'date'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:500'],
            'allocations' => ['nullable', 'array'],
            'allocations.*.user_id' => ['required_with:allocations', 'exists:users,id'],
            'allocations.*.role_in_deal' => ['nullable', 'string', 'max:60'],
            'allocations.*.share_percent' => ['required_with:allocations', 'numeric', 'gt:0', 'lte:100'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        $entry = $this->recognitionService->approve(
            $order,
            $validated['recognition_date'] ?? null,
            $validated['allocations'] ?? null,
            $validated['idempotency_key'] ?? null,
            $actor,
            $validated['note'] ?? null,
        );

        return back()->with('status', "Đã ghi nhận doanh số ({$entry->entry_no}) cho Đơn hàng {$order->code}.");
    }

    public function reject(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        $this->recognitionService->reject($order, $validated['reason'], $actor);

        return back()->with('status', "Đã từ chối ghi nhận doanh số cho Đơn hàng {$order->code}.");
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
            'reversal_date' => ['nullable', 'date'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        $this->recognitionService->cancel($order, $validated['reason'], $validated['reversal_date'] ?? null, $actor);

        return back()->with('status', "Đã ghi bút toán đảo hủy doanh số cho Đơn hàng {$order->code}.");
    }
}
