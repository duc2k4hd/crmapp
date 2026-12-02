<?php

namespace App\Http\Controllers\Sales;

use App\Domains\Sales\Services\ContractLifecycleService;
use App\Domains\Sales\Services\ContractProgressService;
use App\Http\Controllers\Controller;
use App\Models\Contract;
use App\Models\Customer;
use App\Models\Opportunity;
use App\Models\Order;
use App\Models\Quotation;
use App\Models\User;
use App\Support\AppFormatter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ContractController extends Controller
{
    public function __construct(
        private readonly ContractLifecycleService $lifecycleService,
        private readonly ContractProgressService $progressService,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = trim((string) $request->query('status', ''));
        $sortBy = (string) $request->query('sort', 'id');
        $sortDir = strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $perPage = (int) $request->query('per_page', config('crm.ui.default_per_page', 25));

        if (! in_array($sortBy, ['id', 'code', 'contract_number', 'signed_date', 'expiry_date', 'total_value', 'status'], true)) {
            $sortBy = 'id';
        }

        $query = Contract::query()->with(['customer', 'owner']);

        if ($search !== '') {
            $safeLike = '%'.addcslashes($search, '%_\\').'%';
            $asciiLike = '%'.addcslashes(AppFormatter::toAsciiSearchText($search), '%_\\').'%';
            $query->where(function ($b) use ($safeLike, $asciiLike): void {
                $b->where('code', 'like', $safeLike)
                    ->orWhere('contract_number', 'like', $safeLike)
                    ->orWhere('title', 'like', $safeLike)
                    ->orWhere('search_text_ascii', 'like', $asciiLike);
            });
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        $contracts = $query->orderBy($sortBy, $sortDir)->paginate($perPage)->withQueryString();

        return view('sales.contracts.index', [
            'pageTitle' => config('crm.titles.contracts'),
            'contracts' => $contracts,
            'search' => $search,
            'status' => $status,
            'sortBy' => $sortBy,
            'sortDir' => $sortDir,
            'perPage' => $perPage,
        ]);
    }

    public function create(Request $request): View
    {
        return view('sales.contracts.form', [
            'pageTitle' => 'Tạo Hợp Đồng Mới | CRM App',
            'contract' => new Contract([
                'customer_id' => $request->integer('customer_id') ?: null,
                'quotation_id' => $request->integer('quotation_id') ?: null,
                'contract_type' => 'one_time',
                'currency_code' => 'VND',
                'total_value' => 0,
            ]),
            'customers' => Customer::query()->whereNull('merged_into_id')->orderBy('name')->get(['id', 'code', 'name']),
            'opportunities' => Opportunity::query()->orderByDesc('id')->limit(100)->get(['id', 'code', 'name']),
            'quotations' => Quotation::query()->orderByDesc('id')->limit(100)->get(['id', 'code', 'title']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateRequest($request);
        /** @var User $actor */
        $actor = $request->user();

        $contract = $this->lifecycleService->save($validated, $actor);

        return redirect()->route('contracts.show', $contract)
            ->with('status', "Đã tạo Hợp đồng {$contract->code}.");
    }

    public function show(Contract $contract): View
    {
        $contract->load(['customer', 'representativeContact', 'opportunity', 'quotation', 'owner', 'amendments.creator', 'orders']);

        $progress = $this->progressService->calculate($contract);
        $linkableOrders = Order::query()
            ->where('customer_id', $contract->customer_id)
            ->where('order_status', '!=', 'cancelled')
            ->orderByDesc('id')
            ->limit(50)
            ->get(['id', 'code', 'title', 'grand_total']);

        return view('sales.contracts.show', [
            'pageTitle' => "{$contract->code} | Hợp Đồng | CRM App",
            'contract' => $contract,
            'progress' => $progress,
            'linkableOrders' => $linkableOrders,
        ]);
    }

    public function edit(Contract $contract): View
    {
        return view('sales.contracts.form', [
            'pageTitle' => "Sửa Hợp Đồng {$contract->code} | CRM App",
            'contract' => $contract,
            'customers' => Customer::query()->whereNull('merged_into_id')->orderBy('name')->get(['id', 'code', 'name']),
            'opportunities' => Opportunity::query()->orderByDesc('id')->limit(100)->get(['id', 'code', 'name']),
            'quotations' => Quotation::query()->orderByDesc('id')->limit(100)->get(['id', 'code', 'title']),
        ]);
    }

    public function update(Request $request, Contract $contract): RedirectResponse
    {
        $validated = $this->validateRequest($request, $contract);
        /** @var User $actor */
        $actor = $request->user();

        $this->lifecycleService->save($validated, $actor, $contract);

        return redirect()->route('contracts.show', $contract)
            ->with('status', "Đã cập nhật Hợp đồng {$contract->code}.");
    }

    public function sign(Request $request, Contract $contract): RedirectResponse
    {
        $validated = $request->validate(['signed_date' => ['nullable', 'date']]);
        $this->lifecycleService->sign($contract, $validated['signed_date'] ?? null, $request->user());

        return back()->with('status', "Đã xác nhận ký kết Hợp đồng {$contract->code}.");
    }

    public function liquidate(Request $request, Contract $contract): RedirectResponse
    {
        $this->lifecycleService->liquidate($contract, $request->user());

        return back()->with('status', "Đã thanh lý Hợp đồng {$contract->code}.");
    }

    public function terminate(Request $request, Contract $contract): RedirectResponse
    {
        $validated = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $this->lifecycleService->terminate($contract, $validated['reason'], $request->user());

        return back()->with('status', "Đã chấm dứt Hợp đồng {$contract->code}.");
    }

    public function storeAmendment(Request $request, Contract $contract): RedirectResponse
    {
        $validated = $request->validate([
            'amendment_number' => ['required', 'string', 'max:60'],
            'title' => ['required', 'string', 'max:200'],
            'signed_date' => ['nullable', 'date'],
            'effective_date' => ['nullable', 'date'],
            'value_delta' => ['nullable', 'numeric'],
            'new_expiry_date' => ['nullable', 'date'],
            'content' => ['nullable', 'string', 'max:2000'],
        ]);

        $this->lifecycleService->addAmendment($contract, $validated, $request->user());

        return back()->with('status', 'Đã thêm phụ lục hợp đồng.');
    }

    public function linkOrder(Request $request, Contract $contract): RedirectResponse
    {
        $validated = $request->validate(['order_id' => ['required', 'exists:orders,id']]);
        $order = Order::query()->findOrFail((int) $validated['order_id']);

        $this->lifecycleService->linkOrder($contract, $order, $request->user());

        return back()->with('status', "Đã liên kết Đơn hàng {$order->code} vào Hợp đồng.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateRequest(Request $request, ?Contract $existing = null): array
    {
        return $request->validate([
            'contract_number' => [
                'required',
                'string',
                'max:80',
                Rule::unique('contracts', 'contract_number')->ignore($existing?->id),
            ],
            'title' => ['required', 'string', 'max:200'],
            'contract_type' => ['required', 'in:one_time,long_term,framework,installment'],
            'customer_id' => ['required', 'exists:customers,id'],
            'representative_contact_id' => ['nullable', 'exists:contacts,id'],
            'opportunity_id' => ['nullable', 'exists:opportunities,id'],
            'quotation_id' => ['nullable', 'exists:quotations,id'],
            'signed_date' => ['nullable', 'date'],
            'effective_date' => ['nullable', 'date'],
            'expiry_date' => ['nullable', 'date', 'after_or_equal:effective_date'],
            'currency_code' => ['required', 'string', 'in:VND,USD'],
            'total_value' => ['nullable', 'numeric', 'min:0'],
            'payment_terms' => ['nullable', 'string', 'max:1000'],
            'delivery_terms' => ['nullable', 'string', 'max:1000'],
            'warranty_terms' => ['nullable', 'string', 'max:1000'],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
