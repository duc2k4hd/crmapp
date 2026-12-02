<?php

namespace App\Domains\Sales\Actions;

use App\Domains\Pricing\Services\PricingEngine;
use App\Domains\System\Services\AuditLoggerService;
use App\Domains\System\Services\NumberSequenceGenerator;
use App\Models\Contract;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderLine;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\User;
use App\Support\AppFormatter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SaveOrderAction
{
    public function __construct(
        private readonly NumberSequenceGenerator $sequenceGenerator,
        private readonly PricingEngine $pricingEngine,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    /**
     * Create or update a Sales Order with server-side PricingEngine and immutable snapshots.
     *
     * @param  array<string, mixed>  $header
     * @param  list<array<string, mixed>>  $rawLines
     */
    public function execute(
        array $header,
        array $rawLines,
        User $actor,
        ?Order $existing = null,
    ): Order {
        if ($existing !== null && ! $existing->isEditable()) {
            throw ValidationException::withMessages([
                'order_status' => 'Đơn hàng đã xác nhận, đã hủy hoặc đã đề nghị/ghi doanh số nên không được phép chỉnh sửa.',
            ]);
        }

        if ($rawLines === []) {
            throw ValidationException::withMessages([
                'lines' => 'Đơn hàng phải có ít nhất 1 dòng hàng hóa.',
            ]);
        }

        $customer = Customer::query()->with('addresses')->findOrFail((int) $header['customer_id']);
        $currencyCode = (string) ($header['currency_code'] ?? 'VND');
        $currency = Currency::query()->find($currencyCode);
        $decimalPlaces = $currency?->decimal_places ?? ($currencyCode === 'VND' ? 0 : 2);

        $productIds = array_values(array_unique(array_filter(array_map(
            fn (array $row): int => (int) ($row['product_id'] ?? 0),
            $rawLines
        ))));
        $productsMap = Product::query()->with('baseUnit')->whereIn('id', $productIds)->get()->keyBy('id');

        $unitIds = array_values(array_unique(array_filter(array_map(
            fn (array $row): int => (int) ($row['unit_id'] ?? 0),
            $rawLines
        ))));
        $unitsMap = ProductUnit::query()->whereIn('id', $unitIds)->get()->keyBy('id');

        $engineInput = [];
        $lineSnapshots = [];
        $totalQuantity = '0.0000';

        foreach (array_values($rawLines) as $idx => $row) {
            /** @var Product|null $product */
            $product = ! empty($row['product_id']) ? $productsMap->get((int) $row['product_id']) : null;
            /** @var ProductUnit|null $unit */
            $unit = ! empty($row['unit_id']) ? $unitsMap->get((int) $row['unit_id']) : $product?->baseUnit;

            $qty = (string) ($row['ordered_qty'] ?? $row['quantity'] ?? '1');
            $totalQuantity = bcadd($totalQuantity, $qty, 4);

            $engineInput[] = [
                'quantity' => $qty,
                'unit_price' => (string) ($row['unit_price'] ?? ($product?->sale_price ?? '0')),
                'discount_type' => (string) ($row['discount_type'] ?? 'percent'),
                'discount_value' => (string) ($row['discount_value'] ?? '0'),
                'tax_rate' => (string) ($row['tax_rate'] ?? ($product?->tax_rate ?? '0')),
                'tax_type' => (string) ($row['tax_type'] ?? ($product?->tax_type ?? 'taxable')),
                'is_gift' => ! empty($row['is_gift']),
                'floor_price' => (string) ($product?->floor_price ?? '0'),
            ];

            $lineSnapshots[$idx] = [
                'quotation_line_id' => ! empty($row['quotation_line_id']) ? (int) $row['quotation_line_id'] : null,
                'sort_order' => $idx + 1,
                'product_id' => $product?->id,
                'product_sku_snapshot' => trim((string) ($row['product_sku_snapshot'] ?? '')) ?: $product?->sku,
                'product_name_snapshot' => trim((string) ($row['product_name_snapshot'] ?? '')) ?: ($product?->name ?? 'Hàng hóa'),
                'unit_id' => $unit?->id,
                'unit_name_snapshot' => trim((string) ($row['unit_name_snapshot'] ?? '')) ?: ($unit?->name ?? 'Cái'),
                'is_sales_recognized' => empty($row['is_gift']) && ($product ? (bool) $product->is_sales_recognized : true),
                'note' => $row['note'] ?? null,
            ];
        }

        $calc = $this->pricingEngine->calculate($engineInput, [
            'tax_inclusive' => ! empty($header['tax_inclusive']),
            'order_discount_type' => (string) ($header['order_discount_type'] ?? 'fixed'),
            'order_discount_value' => (string) ($header['order_discount_value'] ?? '0'),
            'shipping_fee' => (string) ($header['shipping_fee'] ?? '0'),
            'decimal_places' => $decimalPlaces,
        ]);

        $correlationId = (string) Str::uuid();

        return DB::transaction(function () use (
            $existing, $header, $customer, $currencyCode, $calc, $engineInput, $lineSnapshots, $totalQuantity, $actor, $correlationId
        ): Order {
            $defaultBilling = $customer->addresses->firstWhere('address_type', 'billing')?->fullAddress()
                ?? $customer->addresses->firstWhere('is_default', true)?->fullAddress();
            $defaultShipping = $customer->addresses->firstWhere('address_type', 'shipping')?->fullAddress()
                ?? $defaultBilling;

            $billingSnapshot = trim((string) ($header['billing_address_snapshot'] ?? '')) ?: $defaultBilling;
            $shippingSnapshot = trim((string) ($header['shipping_address_snapshot'] ?? '')) ?: $defaultShipping;
            $contractId = ! empty($header['contract_id']) ? (int) $header['contract_id'] : null;

            $commonFields = [
                'customer_po' => $header['customer_po'] ?? null,
                'title' => trim((string) $header['title']),
                'customer_id' => $customer->id,
                'contact_id' => ! empty($header['contact_id']) ? (int) $header['contact_id'] : null,
                'quotation_id' => ! empty($header['quotation_id']) ? (int) $header['quotation_id'] : null,
                'quotation_revision_id' => ! empty($header['quotation_revision_id']) ? (int) $header['quotation_revision_id'] : null,
                'opportunity_id' => ! empty($header['opportunity_id']) ? (int) $header['opportunity_id'] : null,
                'contract_id' => $contractId,
                'order_date' => $header['order_date'],
                'expected_delivery_date' => $header['expected_delivery_date'] ?? null,
                'payment_due_date' => $header['payment_due_date'] ?? null,
                'currency_code' => $currencyCode,
                'exchange_rate' => (string) ($header['exchange_rate'] ?? '1'),
                'tax_inclusive' => $calc['tax_inclusive'],
                'customer_name_snapshot' => $customer->name,
                'customer_tax_code_snapshot' => $customer->tax_code,
                'billing_address_snapshot' => $billingSnapshot,
                'shipping_address_snapshot' => $shippingSnapshot,
                'receiver_name' => $header['receiver_name'] ?? null,
                'receiver_phone' => $header['receiver_phone'] ?? null,
                'payment_terms' => $header['payment_terms'] ?? $customer->payment_terms,
                'delivery_terms' => $header['delivery_terms'] ?? null,
                'shipping_method' => $header['shipping_method'] ?? null,
                'internal_note' => $header['internal_note'] ?? null,
                'customer_note' => $header['customer_note'] ?? null,
                'calculation_version' => $calc['calculation_version'],
                'total_quantity' => $totalQuantity,
                'subtotal' => $calc['subtotal'],
                'line_discount_total' => $calc['line_discount_total'],
                'order_discount_type' => (string) ($header['order_discount_type'] ?? 'fixed'),
                'order_discount_value' => number_format((float) ($header['order_discount_value'] ?? 0), 4, '.', ''),
                'order_discount_total' => $calc['order_discount_total'],
                'discount_total' => $calc['discount_total'],
                'pre_tax_total' => $calc['pre_tax_total'],
                'tax_total' => $calc['tax_total'],
                'shipping_fee' => $calc['shipping_fee'],
                'grand_total' => $calc['grand_total'],
                'has_below_floor_price' => $calc['has_below_floor_price'],
                'updated_by' => $actor->id,
            ];

            if ($existing === null) {
                $code = $this->sequenceGenerator->next('order');
                $order = Order::query()->create(array_merge($commonFields, [
                    'code' => $code,
                    'owner_id' => $actor->id,
                    'assigned_to' => $actor->id,
                    'created_by' => $actor->id,
                    'department_id' => $actor->department_id,
                    'order_status' => 'draft',
                    'approval_status' => $calc['has_below_floor_price'] ? 'not_submitted' : 'not_required',
                    'sales_status' => 'draft',
                    'delivery_status' => 'not_delivered',
                    'invoice_status' => 'not_invoiced',
                    'payment_status' => 'unpaid',
                    'return_status' => 'none',
                    'paid_amount' => '0.00',
                    'remaining_amount' => $calc['grand_total'],
                    'search_text_ascii' => AppFormatter::toAsciiSearchText(
                        $code.' '.$commonFields['title'].' '.$customer->name.' '.($commonFields['customer_po'] ?? '')
                    ),
                    'version' => 1,
                ]));
            } else {
                $order = $existing;
                $remaining = bcsub($calc['grand_total'], (string) $order->paid_amount, 2);
                $order->update(array_merge($commonFields, [
                    'remaining_amount' => bccomp($remaining, '0', 2) > 0 ? $remaining : '0.00',
                    'search_text_ascii' => AppFormatter::toAsciiSearchText(
                        $order->code.' '.$commonFields['title'].' '.$customer->name.' '.($commonFields['customer_po'] ?? '')
                    ),
                    'version' => $order->version + 1,
                ]));
                $order->lines()->delete();
            }

            foreach ($calc['lines'] as $idx => $calcLine) {
                $snap = $lineSnapshots[$idx];
                $rawInput = $engineInput[$idx];
                OrderLine::query()->create([
                    'order_id' => $order->id,
                    'quotation_line_id' => $snap['quotation_line_id'],
                    'sort_order' => $snap['sort_order'],
                    'product_id' => $snap['product_id'],
                    'product_sku_snapshot' => $snap['product_sku_snapshot'],
                    'product_name_snapshot' => $snap['product_name_snapshot'],
                    'unit_id' => $snap['unit_id'],
                    'unit_name_snapshot' => $snap['unit_name_snapshot'],
                    'ordered_qty' => $calcLine['quantity'],
                    'unit_price' => $calcLine['unit_price'],
                    'discount_type' => $rawInput['discount_type'],
                    'discount_value' => $rawInput['discount_value'],
                    'line_discount_amount' => $calcLine['line_discount'],
                    'allocated_order_discount' => $calcLine['allocated_order_discount'],
                    'tax_type' => $rawInput['tax_type'],
                    'tax_rate' => $rawInput['tax_rate'],
                    'pre_tax_amount' => $calcLine['line_pre_tax'],
                    'tax_amount' => $calcLine['line_tax'],
                    'line_total' => $calcLine['line_total'],
                    'is_gift' => $rawInput['is_gift'],
                    'below_floor_price' => $calcLine['below_floor_price'],
                    'is_sales_recognized' => $snap['is_sales_recognized'],
                    'fulfillment_status' => 'pending',
                    'note' => $snap['note'],
                ]);
            }

            if ($contractId !== null && Contract::query()->whereKey($contractId)->exists()) {
                $order->contracts()->syncWithoutDetaching([
                    $contractId => ['linked_by' => $actor->id],
                ]);
            }

            $this->auditLogger->log(
                $existing === null ? 'order.created' : 'order.updated',
                $order,
                null,
                ['code' => $order->code, 'grand_total' => $order->grand_total],
                null,
                $correlationId,
                'web',
                $actor,
            );

            return $order->fresh(['lines', 'customer']);
        });
    }
}
