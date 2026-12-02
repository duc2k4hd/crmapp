<?php

namespace App\Domains\Pricing\Services;

class PricingEngine
{
    public const CALCULATION_VERSION = 'v1';

    /**
     * Calculate exact line totals and document summary using bcmath.
     *
     * @param  list<array{
     *     quantity: int|string,
     *     unit_price: int|string,
     *     discount_type?: string|null,
     *     discount_value?: int|string|null,
     *     tax_rate?: int|string|null,
     *     tax_type?: string|null,
     *     is_gift?: bool,
     *     floor_price?: int|string|null
     * }>  $lines
     * @param  array{
     *     tax_inclusive?: bool,
     *     order_discount_type?: string|null,
     *     order_discount_value?: int|string|null,
     *     shipping_fee?: int|string|null,
     *     decimal_places?: int
     * }  $options
     * @return array{
     *     calculation_version: string,
     *     tax_inclusive: bool,
     *     decimal_places: int,
     *     lines: list<array<string, mixed>>,
     *     subtotal: string,
     *     line_discount_total: string,
     *     order_discount_total: string,
     *     discount_total: string,
     *     pre_tax_total: string,
     *     tax_total: string,
     *     shipping_fee: string,
     *     grand_total: string,
     *     has_below_floor_price: bool
     * }
     */
    public function calculate(array $lines, array $options = []): array
    {
        $taxInclusive = (bool) ($options['tax_inclusive'] ?? false);
        $scale = max(0, (int) ($options['decimal_places'] ?? 0));
        $shippingFee = $this->roundHalfUp($this->normalize((string) ($options['shipping_fee'] ?? '0'), 6), $scale);

        $computedLines = [];
        $totalEligibleBase = $this->zero($scale);
        $hasBelowFloorPrice = false;

        foreach ($lines as $idx => $line) {
            $isGift = (bool) ($line['is_gift'] ?? false);
            $qty = $this->normalize((string) ($line['quantity'] ?? '0'), 4);
            $unitPrice = $isGift ? $this->zero(2) : $this->normalize((string) ($line['unit_price'] ?? '0'), 2);
            $taxType = (string) ($line['tax_type'] ?? 'taxable');
            $taxRate = $taxType === 'taxable' ? $this->normalize((string) ($line['tax_rate'] ?? '0'), 4) : '0.0000';
            $floorPrice = $this->normalize((string) ($line['floor_price'] ?? '0'), 2);

            $belowFloor = ! $isGift
                && bccomp($floorPrice, '0.00', 2) > 0
                && bccomp($unitPrice, $floorPrice, 2) < 0;

            if ($belowFloor) {
                $hasBelowFloorPrice = true;
            }

            if ($isGift || bccomp($qty, '0.0000', 4) <= 0) {
                $computedLines[$idx] = [
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'is_gift' => $isGift,
                    'tax_type' => $taxType,
                    'tax_rate' => $taxRate,
                    'line_gross' => $this->zero($scale),
                    'line_discount' => $this->zero($scale),
                    'eligible_base' => $this->zero($scale),
                    'allocated_order_discount' => $this->zero($scale),
                    'line_pre_tax' => $this->zero($scale),
                    'line_tax' => $this->zero($scale),
                    'line_total' => $this->zero($scale),
                    'below_floor_price' => false,
                ];

                continue;
            }

            $rawGross = bcmul($qty, $unitPrice, 6);
            $lineGross = $this->roundHalfUp($rawGross, $scale);

            $discountType = (string) ($line['discount_type'] ?? 'percent');
            $discountValue = $this->normalize((string) ($line['discount_value'] ?? '0'), 4);

            if ($discountType === 'fixed') {
                $lineDiscount = $this->roundHalfUp($discountValue, $scale);
            } else {
                $clampedPct = bccomp($discountValue, '100.0000', 4) > 0 ? '100.0000' : $discountValue;
                $rawDiscount = bcdiv(bcmul($lineGross, $clampedPct, 6), '100', 6);
                $lineDiscount = $this->roundHalfUp($rawDiscount, $scale);
            }

            if (bccomp($lineDiscount, $lineGross, $scale) > 0) {
                $lineDiscount = $lineGross;
            }
            if (bccomp($lineDiscount, $this->zero($scale), $scale) < 0) {
                $lineDiscount = $this->zero($scale);
            }

            $eligibleBase = bcsub($lineGross, $lineDiscount, $scale);
            $totalEligibleBase = bcadd($totalEligibleBase, $eligibleBase, $scale);

            $computedLines[$idx] = [
                'quantity' => $qty,
                'unit_price' => $unitPrice,
                'is_gift' => false,
                'tax_type' => $taxType,
                'tax_rate' => $taxRate,
                'line_gross' => $lineGross,
                'line_discount' => $lineDiscount,
                'eligible_base' => $eligibleBase,
                'allocated_order_discount' => $this->zero($scale),
                'line_pre_tax' => $this->zero($scale),
                'line_tax' => $this->zero($scale),
                'line_total' => $this->zero($scale),
                'below_floor_price' => $belowFloor,
            ];
        }

        // Tính chiết khấu toàn đơn & phân bổ bằng Largest Remainder Method
        $orderDiscountType = (string) ($options['order_discount_type'] ?? 'fixed');
        $orderDiscountValue = $this->normalize((string) ($options['order_discount_value'] ?? '0'), 4);

        if ($orderDiscountType === 'percent') {
            $clampedOrderPct = bccomp($orderDiscountValue, '100.0000', 4) > 0 ? '100.0000' : $orderDiscountValue;
            $orderDiscountAmount = $this->roundHalfUp(
                bcdiv(bcmul($totalEligibleBase, $clampedOrderPct, 6), '100', 6),
                $scale
            );
        } else {
            $orderDiscountAmount = $this->roundHalfUp($orderDiscountValue, $scale);
        }

        if (bccomp($orderDiscountAmount, $totalEligibleBase, $scale) > 0) {
            $orderDiscountAmount = $totalEligibleBase;
        }
        if (bccomp($orderDiscountAmount, $this->zero($scale), $scale) < 0) {
            $orderDiscountAmount = $this->zero($scale);
        }

        if (bccomp($orderDiscountAmount, $this->zero($scale), $scale) > 0 && bccomp($totalEligibleBase, $this->zero($scale), $scale) > 0) {
            $allocations = $this->allocateByLargestRemainder($computedLines, $orderDiscountAmount, $totalEligibleBase, $scale);
            foreach ($allocations as $idx => $allocated) {
                $computedLines[$idx]['allocated_order_discount'] = $allocated;
            }
        }

        // Hoàn tất tính thuế và thành tiền từng dòng
        $subtotal = $this->zero($scale);
        $lineDiscountTotal = $this->zero($scale);
        $orderDiscountTotal = $this->zero($scale);
        $preTaxTotal = $this->zero($scale);
        $taxTotal = $this->zero($scale);

        foreach ($computedLines as $idx => $row) {
            $afterDiscounts = bcsub($row['eligible_base'], $row['allocated_order_discount'], $scale);
            if (bccomp($afterDiscounts, $this->zero($scale), $scale) < 0) {
                $afterDiscounts = $this->zero($scale);
            }

            if ($row['is_gift']) {
                $linePreTax = $this->zero($scale);
                $lineTax = $this->zero($scale);
                $lineTotal = $this->zero($scale);
            } elseif ($taxInclusive) {
                $lineTotal = $afterDiscounts;
                if ($row['tax_type'] === 'taxable' && bccomp($row['tax_rate'], '0.0000', 4) > 0) {
                    $divisor = bcadd('1', bcdiv($row['tax_rate'], '100', 6), 6);
                    $linePreTax = $this->roundHalfUp(bcdiv($lineTotal, $divisor, 6), $scale);
                    $lineTax = bcsub($lineTotal, $linePreTax, $scale);
                } else {
                    $linePreTax = $lineTotal;
                    $lineTax = $this->zero($scale);
                }
            } else {
                $linePreTax = $afterDiscounts;
                if ($row['tax_type'] === 'taxable' && bccomp($row['tax_rate'], '0.0000', 4) > 0) {
                    $lineTax = $this->roundHalfUp(bcdiv(bcmul($linePreTax, $row['tax_rate'], 6), '100', 6), $scale);
                } else {
                    $lineTax = $this->zero($scale);
                }
                $lineTotal = bcadd($linePreTax, $lineTax, $scale);
            }

            $computedLines[$idx]['line_pre_tax'] = $linePreTax;
            $computedLines[$idx]['line_tax'] = $lineTax;
            $computedLines[$idx]['line_total'] = $lineTotal;

            $subtotal = bcadd($subtotal, $row['line_gross'], $scale);
            $lineDiscountTotal = bcadd($lineDiscountTotal, $row['line_discount'], $scale);
            $orderDiscountTotal = bcadd($orderDiscountTotal, $row['allocated_order_discount'], $scale);
            $preTaxTotal = bcadd($preTaxTotal, $linePreTax, $scale);
            $taxTotal = bcadd($taxTotal, $lineTax, $scale);
        }

        $discountTotal = bcadd($lineDiscountTotal, $orderDiscountTotal, $scale);
        $grandTotal = bcadd(bcadd($preTaxTotal, $taxTotal, $scale), $shippingFee, $scale);

        return [
            'calculation_version' => self::CALCULATION_VERSION,
            'tax_inclusive' => $taxInclusive,
            'decimal_places' => $scale,
            'lines' => array_values($computedLines),
            'subtotal' => $subtotal,
            'line_discount_total' => $lineDiscountTotal,
            'order_discount_total' => $orderDiscountTotal,
            'discount_total' => $discountTotal,
            'pre_tax_total' => $preTaxTotal,
            'tax_total' => $taxTotal,
            'shipping_fee' => $shippingFee,
            'grand_total' => $grandTotal,
            'has_below_floor_price' => $hasBelowFloorPrice,
        ];
    }

    /**
     * Allocate total order discount across eligible lines so SUM(allocated) === totalDiscount exactly.
     *
     * @param  array<int, array<string, mixed>>  $lines
     * @return array<int, string>
     */
    private function allocateByLargestRemainder(
        array $lines,
        string $totalDiscount,
        string $totalEligibleBase,
        int $scale,
    ): array {
        $stepUnit = $scale === 0 ? '1' : '0.'.str_repeat('0', $scale - 1).'1';
        $allocations = [];
        $remainders = [];
        $allocatedSum = $this->zero($scale);

        foreach ($lines as $idx => $line) {
            if ($line['is_gift'] || bccomp($line['eligible_base'], $this->zero($scale), $scale) <= 0) {
                $allocations[$idx] = $this->zero($scale);

                continue;
            }

            $exactShare = bcdiv(bcmul($totalDiscount, $line['eligible_base'], 8), $totalEligibleBase, 8);
            $floored = bcadd($exactShare, '0', $scale);
            $allocations[$idx] = $floored;
            $remainders[$idx] = bcsub($exactShare, $floored, 8);
            $allocatedSum = bcadd($allocatedSum, $floored, $scale);
        }

        $diff = bcsub($totalDiscount, $allocatedSum, $scale);
        if (bccomp($diff, $this->zero($scale), $scale) <= 0 || $remainders === []) {
            return $allocations;
        }

        uasort($remainders, fn (string $a, string $b): int => bccomp($b, $a, 8));

        foreach (array_keys($remainders) as $idx) {
            if (bccomp($diff, $this->zero($scale), $scale) <= 0) {
                break;
            }

            $allocations[$idx] = bcadd($allocations[$idx], $stepUnit, $scale);
            $diff = bcsub($diff, $stepUnit, $scale);
        }

        return $allocations;
    }

    private function normalize(string $input, int $scale): string
    {
        $cleaned = preg_replace('/[^0-9.\-]/', '', trim($input)) ?: '0';

        return bcadd($cleaned, '0', $scale);
    }

    private function roundHalfUp(string $value, int $scale): string
    {
        $isNegative = str_starts_with($value, '-');
        $abs = $isNegative ? substr($value, 1) : $value;
        $half = $scale === 0 ? '0.5' : '0.'.str_repeat('0', $scale).'5';
        $adjusted = bcadd($abs, $half, $scale + 2);
        $truncated = bcadd($adjusted, '0', $scale);

        return $isNegative && bccomp($truncated, $this->zero($scale), $scale) !== 0
            ? '-'.$truncated
            : $truncated;
    }

    private function zero(int $scale): string
    {
        return $scale === 0 ? '0' : '0.'.str_repeat('0', $scale);
    }
}
