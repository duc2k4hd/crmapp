<?php

namespace App\Http\Controllers\Pricing;

use App\Domains\Pricing\Services\PriceResolutionService;
use App\Domains\System\Services\NumberSequenceGenerator;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\PricePolicy;
use App\Models\PricePolicyItem;
use App\Models\Product;
use App\Models\ProductUnit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PricePolicyController extends Controller
{
    public function __construct(
        private readonly NumberSequenceGenerator $sequenceGenerator,
        private readonly PriceResolutionService $priceResolver,
    ) {}

    public function index(): View
    {
        $policies = PricePolicy::query()
            ->with(['items.product', 'items.unit'])
            ->orderBy('priority')
            ->orderByDesc('id')
            ->get();

        return view('pricing.price-policies.index', [
            'pageTitle' => config('crm.titles.price_policies'),
            'policies' => $policies,
            'products' => Product::query()->where('status', 'active')->orderBy('name')->get(['id', 'code', 'name']),
            'units' => ProductUnit::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'customerGroups' => CustomerGroup::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'policy_type' => ['required', 'in:retail,wholesale,dealer,customer,project,standard'],
            'priority' => ['required', 'integer', 'min:1', 'max:9999'],
            'valid_from' => ['nullable', 'date'],
            'valid_to' => ['nullable', 'date', 'after_or_equal:valid_from'],
            'currency_code' => ['required', 'string', 'in:VND,USD'],
            'target_scope' => ['required', 'in:all,customer_group,customer'],
            'target_id' => ['nullable', 'integer'],
        ]);

        PricePolicy::query()->create([
            ...$validated,
            'code' => $this->sequenceGenerator->next('price_policy'),
            'status' => 'active',
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);

        return back()->with('status', 'Đã tạo chính sách giá mới.');
    }

    public function storeItem(Request $request, PricePolicy $pricePolicy): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['nullable', 'exists:products,id'],
            'unit_id' => ['nullable', 'exists:product_units,id'],
            'min_quantity' => ['required', 'numeric', 'gt:0'],
            'unit_price' => ['nullable', 'numeric', 'min:0'],
            'discount_type' => ['nullable', 'in:percent,fixed'],
            'discount_value' => ['nullable', 'numeric', 'min:0'],
        ]);

        PricePolicyItem::query()->create([
            'price_policy_id' => $pricePolicy->id,
            'product_id' => $validated['product_id'] ?? null,
            'unit_id' => $validated['unit_id'] ?? null,
            'min_quantity' => $validated['min_quantity'],
            'unit_price' => $validated['unit_price'] ?? null,
            'discount_type' => $validated['discount_type'] ?? null,
            'discount_value' => $validated['discount_value'] ?? 0,
        ]);

        $pricePolicy->increment('version');

        return back()->with('status', "Đã thêm chi tiết giá cho chính sách {$pricePolicy->code}.");
    }

    public function resolveApi(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'quantity' => ['nullable', 'numeric', 'gt:0'],
            'unit_id' => ['nullable', 'exists:product_units,id'],
            'date' => ['nullable', 'date'],
            'currency_code' => ['nullable', 'string', 'in:VND,USD'],
        ]);

        $product = Product::query()->findOrFail((int) $validated['product_id']);
        $customer = ! empty($validated['customer_id']) ? Customer::query()->find((int) $validated['customer_id']) : null;

        $result = $this->priceResolver->resolve(
            $product,
            $customer,
            (string) ($validated['quantity'] ?? '1'),
            isset($validated['unit_id']) ? (int) $validated['unit_id'] : null,
            $validated['date'] ?? null,
            (string) ($validated['currency_code'] ?? 'VND'),
        );

        return response()->json($result);
    }
}
