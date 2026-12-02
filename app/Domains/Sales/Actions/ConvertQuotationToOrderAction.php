<?php

namespace App\Domains\Sales\Actions;

use App\Domains\System\Services\AppSettingsService;
use App\Domains\System\Services\AuditLoggerService;
use App\Models\Order;
use App\Models\Quotation;
use App\Models\QuotationLine;
use App\Models\QuotationOrderAllocation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ConvertQuotationToOrderAction
{
    public function __construct(
        private readonly SaveOrderAction $saveOrderAction,
        private readonly AppSettingsService $settingsService,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    /**
     * Convert a Quotation (full or partial) into a Sales Order with pessimistic locking
     * on quotation lines to prevent over-allocation / double-click race conditions.
     *
     * @param  array<int, string|int|float>  $quantitiesByLineId  Map of [quotation_line_id => qty_to_convert]
     * @param  array<string, mixed>  $overrides
     */
    public function execute(
        Quotation $quotation,
        array $quantitiesByLineId,
        User $actor,
        array $overrides = [],
    ): Order {
        $requireApproved = (bool) $this->settingsService->get('sales', 'require_approved_quotation_for_order', true);

        if (in_array($quotation->lifecycle_status, ['cancelled', 'expired', 'rejected_by_customer'], true)) {
            throw ValidationException::withMessages([
                'quotation' => 'Không thể chuyển đổi báo giá đã hủy, hết hiệu lực hoặc bị khách từ chối.',
            ]);
        }

        if ($requireApproved && $quotation->approval_status !== 'approved') {
            throw ValidationException::withMessages([
                'quotation' => 'Báo giá cần được phê duyệt trước khi chuyển đổi thành Đơn hàng.',
            ]);
        }

        $correlationId = (string) Str::uuid();

        return DB::transaction(function () use ($quotation, $quantitiesByLineId, $overrides, $actor, $correlationId): Order {
            // Khóa hàng báo giá hiện hành chống chuyển đổi đồng thời vượt số lượng
            $lockedLines = QuotationLine::query()
                ->where('quotation_id', $quotation->id)
                ->where('quotation_revision_id', $quotation->current_revision_id)
                ->orderBy('sort_order')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $orderLinesInput = [];
            $allocationsPlan = [];

            foreach ($quantitiesByLineId as $lineId => $rawQty) {
                $qtyStr = number_format((float) $rawQty, 4, '.', '');
                if (bccomp($qtyStr, '0', 4) <= 0) {
                    continue;
                }

                /** @var QuotationLine|null $qLine */
                $qLine = $lockedLines->get((int) $lineId);
                if ($qLine === null) {
                    throw ValidationException::withMessages([
                        'lines' => "Dòng báo giá #{$lineId} không thuộc phiên bản hiện hành.",
                    ]);
                }

                $alreadyAllocated = number_format(
                    (float) QuotationOrderAllocation::query()
                        ->where('quotation_line_id', $qLine->id)
                        ->where('status', 'active')
                        ->sum('allocated_qty'),
                    4,
                    '.',
                    ''
                );

                $remaining = bcsub((string) $qLine->quantity, $alreadyAllocated, 4);
                if (bccomp($qtyStr, $remaining, 4) > 0) {
                    throw ValidationException::withMessages([
                        'lines' => "Số lượng chuyển đổi của '{$qLine->product_name_snapshot}' ({$qtyStr}) vượt quá số lượng còn lại ({$remaining}).",
                    ]);
                }

                $orderLinesInput[] = [
                    'quotation_line_id' => $qLine->id,
                    'product_id' => $qLine->product_id,
                    'product_sku_snapshot' => $qLine->product_sku_snapshot,
                    'product_name_snapshot' => $qLine->product_name_snapshot,
                    'unit_id' => $qLine->unit_id,
                    'unit_name_snapshot' => $qLine->unit_name_snapshot,
                    'ordered_qty' => $qtyStr,
                    'unit_price' => (string) $qLine->unit_price,
                    'discount_type' => $qLine->discount_type,
                    'discount_value' => (string) $qLine->discount_value,
                    'tax_type' => $qLine->tax_type,
                    'tax_rate' => (string) $qLine->tax_rate,
                    'is_gift' => $qLine->is_gift,
                    'note' => $qLine->note,
                ];

                $allocationsPlan[] = [
                    'quotation_line_id' => $qLine->id,
                    'allocated_qty' => $qtyStr,
                ];
            }

            if ($orderLinesInput === []) {
                throw ValidationException::withMessages([
                    'lines' => 'Vui lòng chọn ít nhất 1 dòng hàng hóa có số lượng chuyển đổi lớn hơn 0.',
                ]);
            }

            $today = now(config('crm.business_timezone'))->toDateString();

            $orderHeader = [
                'title' => trim((string) ($overrides['title'] ?? '')) ?: "Đơn hàng từ {$quotation->code} — {$quotation->title}",
                'customer_po' => $overrides['customer_po'] ?? null,
                'customer_id' => $quotation->customer_id,
                'contact_id' => $quotation->contact_id,
                'quotation_id' => $quotation->id,
                'quotation_revision_id' => $quotation->current_revision_id,
                'opportunity_id' => $quotation->opportunity_id,
                'contract_id' => $overrides['contract_id'] ?? null,
                'order_date' => $overrides['order_date'] ?? $today,
                'expected_delivery_date' => $overrides['expected_delivery_date'] ?? null,
                'payment_due_date' => $overrides['payment_due_date'] ?? null,
                'currency_code' => $quotation->currency_code,
                'exchange_rate' => (string) $quotation->exchange_rate,
                'tax_inclusive' => $quotation->tax_inclusive,
                'billing_address_snapshot' => $quotation->billing_address_snapshot,
                'shipping_address_snapshot' => $quotation->shipping_address_snapshot,
                'payment_terms' => $quotation->payment_terms,
                'delivery_terms' => $quotation->delivery_terms,
                'order_discount_type' => $quotation->order_discount_type,
                'order_discount_value' => $overrides['apply_order_discount'] ?? true ? (string) $quotation->order_discount_value : '0',
                'shipping_fee' => $overrides['shipping_fee'] ?? (string) $quotation->shipping_fee,
                'customer_note' => $quotation->customer_note,
                'internal_note' => $quotation->internal_note,
            ];

            $order = $this->saveOrderAction->execute($orderHeader, $orderLinesInput, $actor);

            $orderLinesByQuotationLine = $order->lines->keyBy('quotation_line_id');
            foreach ($allocationsPlan as $plan) {
                $createdOrderLine = $orderLinesByQuotationLine->get($plan['quotation_line_id']);
                QuotationOrderAllocation::query()->create([
                    'quotation_id' => $quotation->id,
                    'quotation_revision_id' => $quotation->current_revision_id,
                    'quotation_line_id' => $plan['quotation_line_id'],
                    'order_id' => $order->id,
                    'order_line_id' => $createdOrderLine->id,
                    'allocated_qty' => $plan['allocated_qty'],
                    'status' => 'active',
                    'created_by' => $actor->id,
                ]);
            }

            // Kiểm tra toàn bộ dòng báo giá đã được chuyển đổi đủ chưa
            $allConverted = true;
            foreach ($lockedLines as $qLine) {
                $sumAllocated = number_format(
                    (float) QuotationOrderAllocation::query()
                        ->where('quotation_line_id', $qLine->id)
                        ->where('status', 'active')
                        ->sum('allocated_qty'),
                    4,
                    '.',
                    ''
                );
                if (bccomp($sumAllocated, (string) $qLine->quantity, 4) < 0) {
                    $allConverted = false;
                    break;
                }
            }

            if ($allConverted) {
                $quotation->update([
                    'lifecycle_status' => 'converted',
                    'updated_by' => $actor->id,
                    'version' => $quotation->version + 1,
                ]);
            }

            $this->auditLogger->log(
                'quotation.converted_to_order',
                $quotation,
                null,
                ['order_id' => $order->id, 'order_code' => $order->code, 'all_converted' => $allConverted],
                null,
                $correlationId,
                'web',
                $actor,
            );

            return $order;
        });
    }
}
