<?php

namespace App\Http\Controllers\Pricing;

use App\Domains\System\Services\AuditLoggerService;
use App\Domains\System\Services\NumberSequenceGenerator;
use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductUnit;
use App\Models\UnitConversion;
use App\Support\AppFormatter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        private readonly NumberSequenceGenerator $sequenceGenerator,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $type = trim((string) $request->query('product_type', ''));
        $status = trim((string) $request->query('status', ''));
        $sortBy = (string) $request->query('sort', 'id');
        $sortDir = strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        $perPage = (int) $request->query('per_page', config('crm.ui.default_per_page', 25));

        if (! in_array($sortBy, ['id', 'code', 'sku', 'name', 'sale_price', 'status'], true)) {
            $sortBy = 'id';
        }

        $query = Product::query()->with(['category', 'brand', 'baseUnit']);

        if ($search !== '') {
            $safeLike = '%'.addcslashes($search, '%_\\').'%';
            $asciiLike = '%'.addcslashes(AppFormatter::toAsciiSearchText($search), '%_\\').'%';
            $query->where(function ($b) use ($safeLike, $asciiLike): void {
                $b->where('code', 'like', $safeLike)
                    ->orWhere('sku', 'like', $safeLike)
                    ->orWhere('barcode', 'like', $safeLike)
                    ->orWhere('model', 'like', $safeLike)
                    ->orWhere('name', 'like', $safeLike)
                    ->orWhere('search_text_ascii', 'like', $asciiLike);
            });
        }

        if ($type !== '') {
            $query->where('product_type', $type);
        }

        if ($status !== '') {
            $query->where('status', $status);
        }

        $products = $query->orderBy($sortBy, $sortDir)->paginate($perPage)->withQueryString();

        return view('pricing.products.index', [
            'pageTitle' => config('crm.titles.products'),
            'products' => $products,
            'search' => $search,
            'type' => $type,
            'status' => $status,
            'sortBy' => $sortBy,
            'sortDir' => $sortDir,
            'perPage' => $perPage,
        ]);
    }

    public function create(): View
    {
        return view('pricing.products.form', [
            'pageTitle' => 'Thêm Hàng Hóa | CRM App',
            'product' => new Product([
                'product_type' => 'goods',
                'tax_rate' => 10,
                'tax_type' => 'taxable',
                'track_inventory' => true,
                'is_sales_recognized' => true,
                'status' => 'active',
            ]),
            'categories' => ProductCategory::query()->where('is_active', true)->orderBy('name')->get(),
            'brands' => Brand::query()->where('is_active', true)->orderBy('name')->get(),
            'units' => ProductUnit::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateProduct($request);
        $isService = $validated['product_type'] === 'service';

        $code = $this->sequenceGenerator->next('product');
        $sku = trim((string) ($validated['sku'] ?? '')) ?: $code;

        $product = Product::query()->create([
            ...$validated,
            'code' => $code,
            'sku' => strtoupper($sku),
            'is_tax_inclusive_price' => $request->boolean('is_tax_inclusive_price'),
            'track_inventory' => $isService ? false : $request->boolean('track_inventory', true),
            'track_serial' => $isService ? false : $request->boolean('track_serial'),
            'track_lot' => $isService ? false : $request->boolean('track_lot'),
            'is_sales_recognized' => $request->boolean('is_sales_recognized', true),
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
            'search_text_ascii' => AppFormatter::toAsciiSearchText(
                implode(' ', array_filter([$code, $sku, $validated['name'], $validated['model'] ?? null, $validated['barcode'] ?? null]))
            ),
        ]);

        $this->auditLogger->log(
            action: 'product.created',
            entity: $product,
            newValues: ['code' => $product->code, 'sku' => $product->sku, 'sale_price' => $product->sale_price],
            actor: $request->user(),
            request: $request,
        );

        return redirect()->route('products.show', $product)->with('status', "Đã tạo Hàng hóa {$product->code}.");
    }

    public function show(Product $product): View
    {
        $product->load(['category', 'brand', 'baseUnit', 'unitConversions.unit']);

        return view('pricing.products.show', [
            'pageTitle' => "{$product->name} | Hàng Hóa | CRM App",
            'product' => $product,
            'units' => ProductUnit::query()->where('is_active', true)->where('id', '!=', $product->base_unit_id)->orderBy('name')->get(),
        ]);
    }

    public function edit(Product $product): View
    {
        return view('pricing.products.form', [
            'pageTitle' => "Chỉnh Sửa {$product->code} | CRM App",
            'product' => $product,
            'categories' => ProductCategory::query()->where('is_active', true)->orderBy('name')->get(),
            'brands' => Brand::query()->where('is_active', true)->orderBy('name')->get(),
            'units' => ProductUnit::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $this->validateProduct($request, $product->id);
        $isService = $validated['product_type'] === 'service';
        $oldValues = $product->only(['name', 'sale_price', 'floor_price', 'tax_rate', 'status']);

        $product->update([
            ...$validated,
            'sku' => strtoupper(trim((string) $validated['sku'])),
            'is_tax_inclusive_price' => $request->boolean('is_tax_inclusive_price'),
            'track_inventory' => $isService ? false : $request->boolean('track_inventory'),
            'track_serial' => $isService ? false : $request->boolean('track_serial'),
            'track_lot' => $isService ? false : $request->boolean('track_lot'),
            'is_sales_recognized' => $request->boolean('is_sales_recognized'),
            'updated_by' => $request->user()->id,
            'search_text_ascii' => AppFormatter::toAsciiSearchText(
                implode(' ', array_filter([$product->code, $validated['sku'], $validated['name'], $validated['model'] ?? null, $validated['barcode'] ?? null]))
            ),
            'version' => $product->version + 1,
        ]);

        $this->auditLogger->log(
            action: 'product.updated',
            entity: $product,
            oldValues: $oldValues,
            newValues: $product->only(['name', 'sale_price', 'floor_price', 'tax_rate', 'status']),
            actor: $request->user(),
            request: $request,
        );

        return redirect()->route('products.show', $product)->with('status', "Đã cập nhật Hàng hóa {$product->code}.");
    }

    public function storeConversion(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'unit_id' => ['required', 'exists:product_units,id', 'different:'.$product->base_unit_id],
            'conversion_factor' => ['required', 'numeric', 'gt:0'],
            'sale_price_override' => ['nullable', 'numeric', 'min:0'],
        ]);

        if ((int) $validated['unit_id'] === $product->base_unit_id) {
            return back()->withErrors(['unit_id' => 'Đơn vị quy đổi không được trùng đơn vị tính cơ bản.']);
        }

        UnitConversion::query()->updateOrCreate(
            ['product_id' => $product->id, 'unit_id' => (int) $validated['unit_id']],
            [
                'conversion_factor' => $validated['conversion_factor'],
                'sale_price_override' => $validated['sale_price_override'] ?? null,
                'is_active' => true,
            ]
        );

        return back()->with('status', 'Đã lưu quy đổi đơn vị tính.');
    }

    public function searchApi(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $safeLike = '%'.addcslashes($q, '%_\\').'%';
        $asciiLike = '%'.addcslashes(AppFormatter::toAsciiSearchText($q), '%_\\').'%';

        $items = Product::query()
            ->with(['baseUnit', 'brand'])
            ->where('status', 'active')
            ->when($q !== '', function ($builder) use ($safeLike, $asciiLike): void {
                $builder->where(function ($sub) use ($safeLike, $asciiLike): void {
                    $sub->where('code', 'like', $safeLike)
                        ->orWhere('sku', 'like', $safeLike)
                        ->orWhere('model', 'like', $safeLike)
                        ->orWhere('name', 'like', $safeLike)
                        ->orWhere('search_text_ascii', 'like', $asciiLike);
                });
            })
            ->orderBy('name')
            ->limit(20)
            ->get()
            ->map(fn (Product $p): array => [
                'id' => $p->id,
                'code' => $p->code,
                'sku' => $p->sku,
                'name' => $p->name,
                'model' => $p->model,
                'brand' => $p->brand?->name,
                'unit_id' => $p->base_unit_id,
                'unit_name' => $p->baseUnit?->name,
                'sale_price' => (string) $p->sale_price,
                'floor_price' => (string) $p->floor_price,
                'tax_rate' => (string) $p->tax_rate,
                'tax_type' => $p->tax_type,
                'is_tax_inclusive_price' => $p->is_tax_inclusive_price,
                'warranty_months' => $p->warranty_months,
            ]);

        return response()->json(['items' => $items]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateProduct(Request $request, ?int $ignoreId = null): array
    {
        $skuUnique = $ignoreId ? "unique:products,sku,{$ignoreId}" : 'unique:products,sku';
        $barcodeUnique = $ignoreId ? "unique:products,barcode,{$ignoreId}" : 'unique:products,barcode';

        return $request->validate([
            'sku' => ['nullable', 'string', 'max:64', $skuUnique],
            'barcode' => ['nullable', 'string', 'max:64', $barcodeUnique],
            'name' => ['required', 'string', 'max:200'],
            'english_name' => ['nullable', 'string', 'max:200'],
            'model' => ['nullable', 'string', 'max:120'],
            'brand_id' => ['nullable', 'exists:brands,id'],
            'category_id' => ['nullable', 'exists:product_categories,id'],
            'product_type' => ['required', 'in:goods,service,combo,material'],
            'base_unit_id' => ['required', 'exists:product_units,id'],
            'sale_price' => ['required', 'numeric', 'min:0'],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'reference_cost_price' => ['nullable', 'numeric', 'min:0'],
            'floor_price' => ['nullable', 'numeric', 'min:0', 'lte:sale_price'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'tax_type' => ['required', 'in:taxable,exempt,non_taxable'],
            'warranty_months' => ['nullable', 'integer', 'min:0', 'max:240'],
            'expected_lead_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'origin' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
            'specifications' => ['nullable', 'string', 'max:3000'],
            'status' => ['required', 'in:active,inactive,discontinued'],
        ]);
    }
}
