<?php

namespace App\Domains\Pricing\Services;

use App\Models\Customer;
use App\Models\PricePolicy;
use App\Models\Product;
use App\Models\UnitConversion;

class PriceResolutionService
{
    /**
     * Resolve effective unit price with deterministic priority (priority ASC -> lowest price ASC).
     *
     * @return array{
     *     unit_price: string,
     *     applied_policy_id: int|null,
     *     applied_policy_code: string|null,
     *     applied_policy_version: int|null,
     *     resolution_reason: string,
     *     below_floor_price: bool
     * }
     */
    public function resolve(
        Product $product,
        ?Customer $customer = null,
        int|string $quantity = '1',
        ?int $unitId = null,
        ?string $date = null,
        string $currencyCode = 'VND',
    ): array {
        $effectiveDate = $date ?? now(config('crm.business_timezone'))->toDateString();
        $qty = bcadd(preg_replace('/[^0-9.]/', '', (string) $quantity) ?: '1', '0', 4);
        $targetUnitId = $unitId ?? $product->base_unit_id;

        $baseUnitPrice = $this->resolveBasePriceForUnit($product, $targetUnitId);

        $policies = PricePolicy::query()
            ->where('status', 'active')
            ->where('currency_code', $currencyCode)
            ->where(function ($q) use ($effectiveDate): void {
                $q->whereNull('valid_from')->orWhere('valid_from', '<=', $effectiveDate);
            })
            ->where(function ($q) use ($effectiveDate): void {
                $q->whereNull('valid_to')->orWhere('valid_to', '>=', $effectiveDate);
            })
            ->where(function ($q) use ($customer): void {
                $q->where('target_scope', 'all');
                if ($customer !== null) {
                    $q->orWhere(function ($sub) use ($customer): void {
                        $sub->where('target_scope', 'customer')->where('target_id', $customer->id);
                    });
                    if ($customer->customer_group_id !== null) {
                        $q->orWhere(function ($sub) use ($customer): void {
                            $sub->where('target_scope', 'customer_group')->where('target_id', $customer->customer_group_id);
                        });
                    }
                }
            })
            ->with(['items' => function ($q) use ($product, $targetUnitId, $qty): void {
                $q->where('min_quantity', '<=', $qty)
                    ->where(function ($sub) use ($product): void {
                        $sub->where('product_id', $product->id);
                        if ($product->category_id !== null) {
                            $sub->orWhere(function ($cat) use ($product): void {
                                $cat->whereNull('product_id')->where('category_id', $product->category_id);
                            });
                        }
                        $sub->orWhere(function ($all): void {
                            $all->whereNull('product_id')->whereNull('category_id');
                        });
                    })
                    ->where(function ($sub) use ($targetUnitId): void {
                        $sub->whereNull('unit_id')->orWhere('unit_id', $targetUnitId);
                    });
            }])
            ->orderBy('priority')
            ->get();

        $candidates = [];

        foreach ($policies as $policy) {
            foreach ($policy->items as $item) {
                $candidatePrice = $item->unit_price !== null
                    ? bcadd((string) $item->unit_price, '0', 2)
                    : $this->applyPolicyDiscount($baseUnitPrice, $item->discount_type, (string) $item->discount_value);

                $candidates[] = [
                    'priority' => $policy->priority,
                    'unit_price' => $candidatePrice,
                    'policy' => $policy,
                ];
            }
        }

        if ($candidates !== []) {
            usort($candidates, function (array $a, array $b): int {
                if ($a['priority'] !== $b['priority']) {
                    return $a['priority'] <=> $b['priority'];
                }

                return bccomp($a['unit_price'], $b['unit_price'], 2);
            });

            $winner = $candidates[0];
            /** @var PricePolicy $policy */
            $policy = $winner['policy'];
            $finalPrice = $winner['unit_price'];

            return [
                'unit_price' => $finalPrice,
                'applied_policy_id' => $policy->id,
                'applied_policy_code' => $policy->code,
                'applied_policy_version' => $policy->version,
                'resolution_reason' => "Áp dụng chính sách giá {$policy->code} ({$policy->name}, ưu tiên {$policy->priority})",
                'below_floor_price' => $this->isBelowFloor($product, $finalPrice, $targetUnitId),
            ];
        }

        return [
            'unit_price' => $baseUnitPrice,
            'applied_policy_id' => null,
            'applied_policy_code' => null,
            'applied_policy_version' => null,
            'resolution_reason' => 'Áp dụng giá bán tiêu chuẩn từ danh mục hàng hóa',
            'below_floor_price' => $this->isBelowFloor($product, $baseUnitPrice, $targetUnitId),
        ];
    }

    private function resolveBasePriceForUnit(Product $product, int $unitId): string
    {
        if ($unitId === $product->base_unit_id) {
            return bcadd((string) $product->sale_price, '0', 2);
        }

        $conversion = UnitConversion::query()
            ->where('product_id', $product->id)
            ->where('unit_id', $unitId)
            ->where('is_active', true)
            ->first();

        if ($conversion === null) {
            return bcadd((string) $product->sale_price, '0', 2);
        }

        if ($conversion->sale_price_override !== null) {
            return bcadd((string) $conversion->sale_price_override, '0', 2);
        }

        return bcmul((string) $product->sale_price, (string) $conversion->conversion_factor, 2);
    }

    private function applyPolicyDiscount(string $basePrice, ?string $discountType, string $discountValue): string
    {
        if ($discountType === 'fixed') {
            $res = bcsub($basePrice, $discountValue, 2);

            return bccomp($res, '0.00', 2) < 0 ? '0.00' : $res;
        }

        if ($discountType === 'percent') {
            $factor = bcsub('1', bcdiv($discountValue, '100', 6), 6);
            $res = bcmul($basePrice, $factor, 2);

            return bccomp($res, '0.00', 2) < 0 ? '0.00' : $res;
        }

        return $basePrice;
    }

    private function isBelowFloor(Product $product, string $unitPrice, int $unitId): bool
    {
        $floor = bcadd((string) $product->floor_price, '0', 2);
        if (bccomp($floor, '0.00', 2) <= 0) {
            return false;
        }

        if ($unitId !== $product->base_unit_id) {
            $conversion = UnitConversion::query()
                ->where('product_id', $product->id)
                ->where('unit_id', $unitId)
                ->first();
            if ($conversion !== null) {
                $floor = bcmul($floor, (string) $conversion->conversion_factor, 2);
            }
        }

        return bccomp($unitPrice, $floor, 2) < 0;
    }
}
