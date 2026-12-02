<?php

namespace App\Domains\Pricing\Services;

use App\Models\Customer;
use App\Models\Promotion;

class PromotionEvaluationService
{
    /**
     * Evaluate active promotions eligible for a given order subtotal and customer.
     *
     * @return list<array{
     *     promotion_id: int,
     *     code: string,
     *     name: string,
     *     promo_type: string,
     *     discount_amount: string,
     *     is_stackable: bool,
     *     gifts: list<array{product_id: int, quantity: string}>
     * }>
     */
    public function evaluate(
        string $orderAmount,
        ?Customer $customer = null,
        ?string $date = null,
    ): array {
        $effectiveDate = $date ?? now(config('crm.business_timezone'))->toDateString();
        $cleanAmount = bcadd(preg_replace('/[^0-9.]/', '', $orderAmount) ?: '0', '0', 2);

        $promotions = Promotion::query()
            ->where('status', 'active')
            ->where(function ($q) use ($effectiveDate): void {
                $q->whereNull('valid_from')->orWhere('valid_from', '<=', $effectiveDate);
            })
            ->where(function ($q) use ($effectiveDate): void {
                $q->whereNull('valid_to')->orWhere('valid_to', '>=', $effectiveDate);
            })
            ->where(function ($q): void {
                $q->whereNull('usage_limit')->orWhereColumn('used_count', '<', 'usage_limit');
            })
            ->where(function ($q) use ($customer): void {
                $q->where('customer_scope', 'all');
                if ($customer !== null) {
                    $q->orWhere(function ($sub) use ($customer): void {
                        $sub->where('customer_scope', 'customer')->where('customer_scope_id', $customer->id);
                    });
                    if ($customer->customer_group_id !== null) {
                        $q->orWhere(function ($sub) use ($customer): void {
                            $sub->where('customer_scope', 'customer_group')->where('customer_scope_id', $customer->customer_group_id);
                        });
                    }
                }
            })
            ->with('rules')
            ->orderBy('priority')
            ->get();

        $eligible = [];

        foreach ($promotions as $promo) {
            $discount = '0.00';
            $gifts = [];
            $matched = false;

            foreach ($promo->rules as $rule) {
                if (bccomp($cleanAmount, (string) $rule->min_order_amount, 2) < 0) {
                    continue;
                }

                $matched = true;

                if ($rule->discount_type === 'fixed') {
                    $discount = bcadd($discount, (string) $rule->discount_value, 2);
                } elseif ($rule->discount_type === 'percent') {
                    $pctAmount = bcdiv(bcmul($cleanAmount, (string) $rule->discount_value, 6), '100', 2);
                    $discount = bcadd($discount, $pctAmount, 2);
                }

                if ($rule->gift_product_id !== null && bccomp((string) $rule->gift_qty, '0.0000', 4) > 0) {
                    $gifts[] = [
                        'product_id' => $rule->gift_product_id,
                        'quantity' => (string) $rule->gift_qty,
                    ];
                }
            }

            if (! $matched) {
                continue;
            }

            if ($promo->max_discount_amount !== null && bccomp($discount, (string) $promo->max_discount_amount, 2) > 0) {
                $discount = bcadd((string) $promo->max_discount_amount, '0', 2);
            }

            if (bccomp($discount, $cleanAmount, 2) > 0) {
                $discount = $cleanAmount;
            }

            $eligible[] = [
                'promotion_id' => $promo->id,
                'code' => $promo->code,
                'name' => $promo->name,
                'promo_type' => $promo->promo_type,
                'discount_amount' => $discount,
                'is_stackable' => $promo->is_stackable,
                'gifts' => $gifts,
            ];
        }

        return $eligible;
    }
}
