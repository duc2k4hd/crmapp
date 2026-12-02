<?php

namespace App\Http\Controllers\Pricing;

use App\Domains\System\Services\NumberSequenceGenerator;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\PromotionRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PromotionController extends Controller
{
    public function __construct(private readonly NumberSequenceGenerator $sequenceGenerator) {}

    public function index(): View
    {
        $promotions = Promotion::query()
            ->with(['rules.product', 'rules.giftProduct'])
            ->orderBy('priority')
            ->orderByDesc('id')
            ->get();

        return view('pricing.promotions.index', [
            'pageTitle' => 'Khuyến Mại & Chiết Khấu | CRM App',
            'promotions' => $promotions,
            'products' => Product::query()->where('status', 'active')->orderBy('name')->get(['id', 'code', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'promo_type' => ['required', 'in:percent_discount,fixed_discount,buy_x_get_y,order_threshold'],
            'valid_from' => ['nullable', 'date'],
            'valid_to' => ['nullable', 'date', 'after_or_equal:valid_from'],
            'priority' => ['required', 'integer', 'min:1', 'max:999'],
            'max_discount_amount' => ['nullable', 'numeric', 'min:0'],
            'min_order_amount' => ['nullable', 'numeric', 'min:0'],
            'discount_type' => ['nullable', 'in:percent,fixed'],
            'discount_value' => ['nullable', 'numeric', 'min:0'],
            'gift_product_id' => ['nullable', 'exists:products,id'],
            'gift_qty' => ['nullable', 'numeric', 'min:0'],
        ]);

        $promo = Promotion::query()->create([
            'code' => $this->sequenceGenerator->next('promotion'),
            'name' => trim($validated['name']),
            'promo_type' => $validated['promo_type'],
            'valid_from' => $validated['valid_from'] ?? null,
            'valid_to' => $validated['valid_to'] ?? null,
            'is_stackable' => $request->boolean('is_stackable'),
            'priority' => (int) $validated['priority'],
            'max_discount_amount' => $validated['max_discount_amount'] ?? null,
            'status' => 'active',
            'created_by' => $request->user()->id,
        ]);

        PromotionRule::query()->create([
            'promotion_id' => $promo->id,
            'min_order_amount' => $validated['min_order_amount'] ?? 0,
            'discount_type' => $validated['discount_type'] ?? null,
            'discount_value' => $validated['discount_value'] ?? 0,
            'gift_product_id' => $validated['gift_product_id'] ?? null,
            'gift_qty' => $validated['gift_qty'] ?? 0,
        ]);

        return back()->with('status', "Đã tạo chương trình khuyến mại {$promo->code}.");
    }
}
