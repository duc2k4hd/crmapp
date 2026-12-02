<?php

namespace App\Domains\SalesRecognition\Services;

use App\Models\Order;

class SalesRecognitionCalculator
{
    /**
     * Calculate recognizable sales amount for an Order based on policy_basis ('pre_tax' | 'post_tax').
     * Excludes gift lines and lines marked is_sales_recognized = false.
     */
    public function calculateForOrder(Order $order, string $policyBasis = 'pre_tax'): string
    {
        $order->loadMissing('lines');

        $total = '0.00';
        foreach ($order->lines as $line) {
            if ($line->is_gift || ! $line->is_sales_recognized) {
                continue;
            }

            $lineValue = $policyBasis === 'post_tax'
                ? (string) $line->line_total
                : (string) $line->pre_tax_amount;

            $total = bcadd($total, $lineValue, 2);
        }

        return $total;
    }
}
