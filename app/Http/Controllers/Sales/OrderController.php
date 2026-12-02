<?php

namespace App\Http\Controllers\Sales;

use App\Domains\Sales\Actions\SaveOrderAction;
use App\Domains\Sales\Services\OrderLifecycleService;
use App\Domains\SalesRecognition\Services\SalesRecognitionService;
use App\Domains\System\Services\AppSettingsService;
use App\Domains\System\Services\DataScopeService;
use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Customer;
use App\Models\Opportunity;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use App\Support\AppFormatter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function __construct(
        private readonly SaveOrderAction $saveAction,
        private readonly OrderLifecycleService $lifecycleService,
        private readonly SalesRecognitionService $salesRecognitionService,
        private readonly AppSettingsService $settingsService,
        private readonly DataScopeService $dataScope,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $orderStatus = trim((string) $request->query('order_status', ''));
        $salesStatus = trim((string) $request->query('sales_status', ''));
        $sortBy = (string) $request->query('sort', 'id');
        $sortDir = strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $perPage = (int) $request->query('per_page', config('crm.ui.default_per_page', 25));

        if (! in_array($sortBy, ['id', 'code', 'order_date', 'grand_total', 'order_status'], true)) {
            $sortBy = 'id';
        }

        $query = $this->dataScope->applyScope(
            Order::query()->with(['customer', 'owner']),
            $request->user()
        );

        if ($search !== '') {
            $safeLike = '%'.addcslashes($search, '%_\\').'%';
            $asciiLike = '%'.addcslashes(AppFormatter::toAsciiSearchText($search), '%_\\').'%';
            $query->where(function ($b) use ($safeLike, $asciiLike): void {
                $b->where('code', 'like', $safeLike)
                    ->orWhere('customer_po', 'like', $safeLike)
                    ->orWhere('title', 'like', $safeLike)
                    ->orWhere('customer_name_snapshot', 'like', $safeLike)
                    ->orWhere('search_text_ascii', 'like', $asciiLike);
            });
        }

        if ($orderStatus !== '') {
            $query->where('order_status', $orderStatus);
        }

        if ($salesStatus !== '') {
            $query->where('sales_status', $salesStatus);
        }

        $orders = $query->orderBy($sortBy, $sortDir)->paginate($perPage)->withQueryString();

        return view('sales.orders.index', [
            'pageTitle' => config('crm.titles.orders'),
            'orders' => $orders,
            'search' => $search,
            'orderStatus' => $orderStatus,
            'salesStatus' => $salesStatus,
            'sortBy' => $sortBy,
            'sortDir' => $sortDir,
            'perPage' => $perPage,
        ]);
    }

    public function create(Request $request): View
    {
        $today = now(config('crm.business_timezone'));

        return view('sales.orders.form', [
            'pageTitle' => 'Tạo Đơn Hàng Mới | CRM App',
            'order' => new Order([
                'customer_id' => $request->integer('customer_id') ?: null,
                'opportunity_id' => $request->integer('opportunity_id') ?: null,
                'contract_id' => $request->integer('contract_id') ?: null,
                'order_date' => $today->toDateString(),
                'currency_code' => 'VND',
                'exchange_rate' => '1',
                'tax_inclusive' => false,
                'order_discount_type' => 'fixed',
                'order_discount_value' => 0,
                'shipping_fee' => 0,
            ]),
            'initialLines' => [],
            'customers' => Customer::query()->whereNull('merged_into_id')->with('contacts')->orderBy('name')->get(['id', 'code', 'name']),
            'opportunities' => Opportunity::query()->orderByDesc('id')->limit(100)->get(['id', 'code', 'name', 'customer_id']),
            'contracts' => Contract::query()->whereIn('status', ['active', 'draft'])->orderByDesc('id')->limit(100)->get(['id', 'code', 'contract_number', 'title', 'customer_id']),
            'products' => Product::query()->with('baseUnit')->where('status', 'active')->orderBy('name')->limit(100)->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateRequest($request);
        /** @var User $actor */
        $actor = $request->user();

        $order = $this->saveAction->execute($validated['header'], $validated['lines'], $actor);

        return redirect()->route('orders.show', $order)
            ->with('status', "Đã tạo Đơn hàng {$order->code}.");
    }

    public function show(Request $request, Order $order): View
    {
        $this->dataScope->authorizeRecord($request->user(), $order);

        $order->load([
            'customer', 'contact', 'quotation', 'opportunity', 'contract', 'contracts', 'owner', 'lines',
            'salesRecognitionRequests', 'salesRecognitionEntries.allocations.user', 'salesRecognitionReversals',
            'deliveries.warehouse', 'purchaseRequests',
        ]);

        return view('sales.orders.show', [
            'pageTitle' => "{$order->code} | Đơn Hàng | CRM App",
            'order' => $order,
            'netRecognizedSales' => $this->salesRecognitionService->netSalesForOrder($order->id),
            'warehouses' => Warehouse::query()->where('is_active', true)->where('is_quarantine', false)->orderByDesc('is_default')->get(),
        ]);
    }

    public function edit(Request $request, Order $order): View|RedirectResponse
    {
        $this->dataScope->authorizeRecord($request->user(), $order);

        if (! $order->isEditable()) {
            return redirect()->route('orders.show', $order)
                ->withErrors(['order_status' => 'Đơn hàng đã xác nhận hoặc đã phát sinh doanh số nên không thể chỉnh sửa.']);
        }

        $order->load('lines');

        $initialLines = $order->lines->map(fn ($line): array => [
            'product_id' => $line->product_id,
            'product_sku_snapshot' => $line->product_sku_snapshot,
            'product_name_snapshot' => $line->product_name_snapshot,
            'unit_id' => $line->unit_id,
            'unit_name_snapshot' => $line->unit_name_snapshot,
            'ordered_qty' => (string) (float) $line->ordered_qty,
            'unit_price' => (string) (float) $line->unit_price,
            'discount_type' => $line->discount_type,
            'discount_value' => (string) (float) $line->discount_value,
            'tax_type' => $line->tax_type,
            'tax_rate' => (string) (float) $line->tax_rate,
            'is_gift' => $line->is_gift,
            'note' => $line->note,
        ])->values()->all();

        return view('sales.orders.form', [
            'pageTitle' => "Sửa Đơn Hàng {$order->code} | CRM App",
            'order' => $order,
            'initialLines' => $initialLines,
            'customers' => Customer::query()->whereNull('merged_into_id')->with('contacts')->orderBy('name')->get(['id', 'code', 'name']),
            'opportunities' => Opportunity::query()->orderByDesc('id')->limit(100)->get(['id', 'code', 'name', 'customer_id']),
            'contracts' => Contract::query()->whereIn('status', ['active', 'draft'])->orderByDesc('id')->limit(100)->get(['id', 'code', 'contract_number', 'title', 'customer_id']),
            'products' => Product::query()->with('baseUnit')->where('status', 'active')->orderBy('name')->limit(100)->get(),
        ]);
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        $this->dataScope->authorizeRecord($request->user(), $order);

        $validated = $this->validateRequest($request);
        /** @var User $actor */
        $actor = $request->user();

        $updated = $this->saveAction->execute($validated['header'], $validated['lines'], $actor, $order);

        return redirect()->route('orders.show', $updated)
            ->with('status', "Đã cập nhật Đơn hàng {$updated->code}.");
    }

    public function confirm(Request $request, Order $order): RedirectResponse
    {
        $this->lifecycleService->confirm($order, $request->user());

        return back()->with('status', "Đã xác nhận Đơn hàng {$order->code}.");
    }

    public function process(Request $request, Order $order): RedirectResponse
    {
        $this->lifecycleService->startProcessing($order, $request->user());

        return back()->with('status', "Đơn hàng {$order->code} đã chuyển sang Đang thực hiện.");
    }

    public function complete(Request $request, Order $order): RedirectResponse
    {
        $this->lifecycleService->complete($order, $request->user());

        return back()->with('status', "Đã hoàn tất Đơn hàng {$order->code}.");
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $this->lifecycleService->cancel($order, $validated['reason'], $request->user());

        return back()->with('status', "Đã hủy Đơn hàng {$order->code}.");
    }

    public function print(Request $request, Order $order): View
    {
        $this->dataScope->authorizeRecord($request->user(), $order);

        $order->load(['customer', 'contact', 'owner', 'lines']);

        return view('sales.orders.print', [
            'pageTitle' => "In Đơn Hàng {$order->code} | CRM App",
            'order' => $order,
            'company' => $this->settingsService->getGroup('company'),
        ]);
    }

    /**
     * @return array{header: array<string, mixed>, lines: list<array<string, mixed>>}
     */
    private function validateRequest(Request $request): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'customer_po' => ['nullable', 'string', 'max:80'],
            'customer_id' => ['required', 'exists:customers,id'],
            'contact_id' => ['nullable', 'exists:contacts,id'],
            'opportunity_id' => ['nullable', 'exists:opportunities,id'],
            'contract_id' => ['nullable', 'exists:contracts,id'],
            'order_date' => ['required', 'date'],
            'expected_delivery_date' => ['nullable', 'date'],
            'payment_due_date' => ['nullable', 'date'],
            'currency_code' => ['required', 'string', 'in:VND,USD'],
            'exchange_rate' => ['nullable', 'numeric', 'gt:0'],
            'tax_inclusive' => ['nullable', 'boolean'],
            'order_discount_type' => ['nullable', 'in:fixed,percent'],
            'order_discount_value' => ['nullable', 'numeric', 'min:0'],
            'shipping_fee' => ['nullable', 'numeric', 'min:0'],
            'billing_address_snapshot' => ['nullable', 'string', 'max:500'],
            'shipping_address_snapshot' => ['nullable', 'string', 'max:500'],
            'receiver_name' => ['nullable', 'string', 'max:150'],
            'receiver_phone' => ['nullable', 'string', 'max:32'],
            'payment_terms' => ['nullable', 'string', 'max:1000'],
            'delivery_terms' => ['nullable', 'string', 'max:1000'],
            'shipping_method' => ['nullable', 'string', 'max:100'],
            'internal_note' => ['nullable', 'string', 'max:2000'],
            'customer_note' => ['nullable', 'string', 'max:2000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.product_id' => ['nullable', 'exists:products,id'],
            'lines.*.product_name_snapshot' => ['required', 'string', 'max:200'],
            'lines.*.product_sku_snapshot' => ['nullable', 'string', 'max:64'],
            'lines.*.unit_id' => ['nullable', 'exists:product_units,id'],
            'lines.*.unit_name_snapshot' => ['nullable', 'string', 'max:64'],
            'lines.*.ordered_qty' => ['required', 'numeric', 'gt:0'],
            'lines.*.unit_price' => ['required', 'numeric', 'min:0'],
            'lines.*.discount_type' => ['nullable', 'in:percent,fixed'],
            'lines.*.discount_value' => ['nullable', 'numeric', 'min:0'],
            'lines.*.tax_type' => ['nullable', 'in:taxable,exempt,non_taxable'],
            'lines.*.tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'lines.*.is_gift' => ['nullable', 'boolean'],
            'lines.*.note' => ['nullable', 'string', 'max:500'],
        ]);

        $lines = $validated['lines'];
        unset($validated['lines']);
        $validated['tax_inclusive'] = $request->boolean('tax_inclusive');

        return [
            'header' => $validated,
            'lines' => array_values($lines),
        ];
    }
}
