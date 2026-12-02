<?php

namespace App\Domains\Sales\Services;

use App\Models\Contract;

class ContractProgressService
{
    /**
     * Compute contract execution progress from linked non-cancelled orders using bcmath.
     *
     * @return array{
     *     linked_orders_count: int,
     *     linked_orders_total: string,
     *     remaining_value: string,
     *     progress_percent: string
     * }
     */
    public function calculate(Contract $contract): array
    {
        $validOrders = $contract->orders()
            ->where('orders.order_status', '!=', 'cancelled')
            ->get(['orders.id', 'orders.grand_total']);

        $sum = '0.00';
        foreach ($validOrders as $order) {
            $sum = bcadd($sum, (string) $order->grand_total, 2);
        }

        $contractTotal = (string) $contract->total_value;
        $remaining = bcsub($contractTotal, $sum, 2);
        if (bccomp($remaining, '0', 2) < 0) {
            $remaining = '0.00';
        }

        $percent = '0.00';
        if (bccomp($contractTotal, '0', 2) > 0) {
            $percent = bcdiv(bcmul($sum, '100', 4), $contractTotal, 2);
        }

        return [
            'linked_orders_count' => $validOrders->count(),
            'linked_orders_total' => $sum,
            'remaining_value' => $remaining,
            'progress_percent' => $percent,
        ];
    }
}
