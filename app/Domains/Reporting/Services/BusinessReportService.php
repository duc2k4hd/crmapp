<?php

namespace App\Domains\Reporting\Services;

use App\Domains\Finance\Services\ReceivableService;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Opportunity;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\Payment;
use App\Models\Quotation;
use App\Models\SalesRecognitionAllocation;
use App\Models\SalesRecognitionEntry;
use App\Models\SalesRecognitionReversal;
use App\Models\SalesTarget;
use Illuminate\Support\Facades\DB;

class BusinessReportService
{
    public function __construct(
        private readonly ReceivableService $receivableService,
    ) {}

    public function netSalesInPeriod(string $fromDate, string $toDate, ?int $userId = null): string
    {
        if ($userId !== null) {
            $allocated = '0.00';
            $rows = SalesRecognitionAllocation::query()
                ->where('user_id', $userId)
                ->whereHas('entry', fn ($q) => $q->whereDate('recognition_date', '>=', $fromDate)->whereDate('recognition_date', '<=', $toDate))
                ->pluck('allocated_amount');
            foreach ($rows as $v) {
                $allocated = bcadd($allocated, (string) $v, 2);
            }

            return $allocated;
        }

        $entriesSum = '0.00';
        foreach (SalesRecognitionEntry::query()->whereDate('recognition_date', '>=', $fromDate)->whereDate('recognition_date', '<=', $toDate)->pluck('recognized_amount') as $v) {
            $entriesSum = bcadd($entriesSum, (string) $v, 2);
        }

        $reversalsSum = '0.00';
        foreach (SalesRecognitionReversal::query()->whereDate('reversal_date', '>=', $fromDate)->whereDate('reversal_date', '<=', $toDate)->pluck('reversal_amount') as $v) {
            $reversalsSum = bcadd($reversalsSum, (string) $v, 2);
        }

        return bcsub($entriesSum, $reversalsSum, 2);
    }

    public function collectedInPeriod(string $fromDate, string $toDate): string
    {
        $sum = '0.00';
        foreach (Payment::query()->where('status', 'verified')->whereDate('payment_date', '>=', $fromDate)->whereDate('payment_date', '<=', $toDate)->pluck('amount') as $v) {
            $sum = bcadd($sum, (string) $v, 2);
        }

        return $sum;
    }

    /**
     * @return array{total_receivable: string, overdue_receivable: string}
     */
    public function receivableSummary(?string $referenceDate = null): array
    {
        $aging = $this->receivableService->agingSummary(null, $referenceDate);
        $overdue = bcsub($aging['total'], $aging['current'], 2);

        return [
            'total_receivable' => $aging['total'],
            'overdue_receivable' => bccomp($overdue, '0', 2) > 0 ? $overdue : '0.00',
        ];
    }

    /**
     * Pipeline, Win Rate, Lead Conversion & Quotation Conversion per REPORT_FORMULAS.md.
     *
     * @return array<string, mixed>
     */
    public function executiveSummary(string $fromDate, string $toDate): array
    {
        $netSales = $this->netSalesInPeriod($fromDate, $toDate);
        $collected = $this->collectedInPeriod($fromDate, $toDate);
        $aging = $this->receivableService->agingSummary(null, $toDate);

        $ordersCount = Order::query()
            ->whereIn('order_status', ['confirmed', 'processing', 'completed'])
            ->whereDate('order_date', '>=', $fromDate)
            ->whereDate('order_date', '<=', $toDate)
            ->count();

        $distinctBuyingCustomers = Order::query()
            ->where('order_status', '!=', 'cancelled')
            ->whereDate('order_date', '>=', $fromDate)
            ->whereDate('order_date', '<=', $toDate)
            ->distinct('customer_id')
            ->count('customer_id');

        $openPipeline = Opportunity::query()
            ->where('status', 'open')
            ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(official_value), 0) as total_val, COALESCE(SUM(weighted_value), 0) as weighted_val')
            ->first();

        $wonCount = Opportunity::query()->where('status', 'won')->count();
        $lostCount = Opportunity::query()->where('status', 'lost')->count();
        $closedTotal = $wonCount + $lostCount;
        $winRate = $closedTotal > 0 ? bcdiv(bcmul((string) $wonCount, '100', 4), (string) $closedTotal, 2) : '0.00';

        $totalLeads = Lead::query()->count();
        $convertedLeads = Lead::query()->where('status', 'converted')->count();
        $leadConversionRate = $totalLeads > 0 ? bcdiv(bcmul((string) $convertedLeads, '100', 4), (string) $totalLeads, 2) : '0.00';

        $sentQuotations = Quotation::query()->whereNotIn('lifecycle_status', ['draft', 'cancelled'])->count();
        $convertedQuotations = Quotation::query()
            ->whereHas('orders', fn ($q) => $q->where('order_status', '!=', 'cancelled'))
            ->count();
        $quotationConversionRate = $sentQuotations > 0 ? bcdiv(bcmul((string) $convertedQuotations, '100', 4), (string) $sentQuotations, 2) : '0.00';

        $topCustomers = DB::table('orders')
            ->join('customers', 'customers.id', '=', 'orders.customer_id')
            ->whereIn('orders.order_status', ['confirmed', 'processing', 'completed'])
            ->whereBetween('orders.order_date', [$fromDate, $toDate])
            ->groupBy('customers.id', 'customers.code', 'customers.name')
            ->selectRaw('customers.id, customers.code, customers.name, COUNT(orders.id) as orders_count, SUM(orders.grand_total) as total_ordered')
            ->orderByDesc('total_ordered')
            ->limit(10)
            ->get();

        $topProducts = OrderLine::query()
            ->join('orders', 'orders.id', '=', 'order_lines.order_id')
            ->whereIn('orders.order_status', ['confirmed', 'processing', 'completed'])
            ->whereBetween('orders.order_date', [$fromDate, $toDate])
            ->groupBy('order_lines.product_sku_snapshot', 'order_lines.product_name_snapshot')
            ->selectRaw('order_lines.product_sku_snapshot as sku, order_lines.product_name_snapshot as name, SUM(order_lines.ordered_qty) as total_qty, SUM(order_lines.line_total) as total_value')
            ->orderByDesc('total_value')
            ->limit(10)
            ->get();

        return [
            'net_sales' => $netSales,
            'collected_amount' => $collected,
            'aging' => $aging,
            'orders_count' => $ordersCount,
            'distinct_buying_customers' => $distinctBuyingCustomers,
            'open_pipeline_count' => (int) ($openPipeline?->cnt ?? 0),
            'open_pipeline_value' => number_format((float) ($openPipeline?->total_val ?? 0), 2, '.', ''),
            'weighted_forecast' => number_format((float) ($openPipeline?->weighted_val ?? 0), 2, '.', ''),
            'win_rate' => $winRate,
            'lead_conversion_rate' => $leadConversionRate,
            'quotation_conversion_rate' => $quotationConversionRate,
            'top_customers' => $topCustomers,
            'top_products' => $topProducts,
        ];
    }

    /**
     * Evaluate a SalesTarget against real ledger data using bcmath.
     *
     * @return array{actual_value: string, remaining_value: string, attainment_percent: string}
     */
    public function evaluateTarget(SalesTarget $target): array
    {
        $from = $target->period_start->toDateString();
        $to = $target->period_end->toDateString();

        $actual = match ($target->target_type) {
            'collected_amount' => $this->collectedInPeriod($from, $to),
            'new_customers' => number_format((float) Customer::query()->whereNull('merged_into_id')->whereBetween('created_at', [$from.' 00:00:00', $to.' 23:59:59'])->count(), 2, '.', ''),
            'won_opportunities' => number_format((float) Opportunity::query()->where('status', 'won')->whereBetween('updated_at', [$from.' 00:00:00', $to.' 23:59:59'])->count(), 2, '.', ''),
            default => $this->netSalesInPeriod($from, $to, $target->user_id),
        };

        $targetVal = (string) $target->target_value;
        $remaining = bcsub($targetVal, $actual, 2);
        if (bccomp($remaining, '0', 2) < 0) {
            $remaining = '0.00';
        }

        $percent = bccomp($targetVal, '0', 2) > 0
            ? bcdiv(bcmul($actual, '100', 4), $targetVal, 2)
            : '0.00';

        return [
            'actual_value' => $actual,
            'remaining_value' => $remaining,
            'attainment_percent' => $percent,
        ];
    }
}
