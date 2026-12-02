<?php

namespace App\Domains\Sales\Actions;

use App\Domains\Pricing\Services\PricingEngine;
use App\Domains\System\Services\AuditLoggerService;
use App\Domains\System\Services\NumberSequenceGenerator;
use App\Models\Currency;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Quotation;
use App\Models\QuotationLine;
use App\Models\QuotationRevision;
use App\Models\User;
use App\Support\AppFormatter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SaveQuotationAction
{
    public function __construct(
        private readonly NumberSequenceGenerator $sequenceGenerator,
        private readonly PricingEngine $pricingEngine,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    /**
     * Create a new Quotation or update/revise an existing one with server-side PricingEngine.
     *
     * @param  array<string, mixed>  $header
     * @param  list<array<string, mixed>>  $rawLines
     */
    public function execute(
        array $header,
        array $rawLines,
        User $actor,
        ?Quotation $existing = null,
        ?string $revisionReason = null,
    ): Quotation {
        if ($rawLines === []) {
            throw ValidationException::withMessages([
                'lines' => 'Báo giá phải có ít nhất 1 dòng hàng hóa.',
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
        $productsMap = Product::query()
            ->with(['brand', 'baseUnit'])
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');

        $unitIds = array_values(array_unique(array_filter(array_map(
            fn (array $row): int => (int) ($row['unit_id'] ?? 0),
            $rawLines
        ))));
        $unitsMap = ProductUnit::query()->whereIn('id', $unitIds)->get()->keyBy('id');

        // Chuẩn bị input chuẩn cho PricingEngine
        $engineInput = [];
        $lineSnapshots = [];

        foreach (array_values($rawLines) as $idx => $row) {
            /** @var Product|null $product */
            $product = ! empty($row['product_id']) ? $productsMap->get((int) $row['product_id']) : null;
            /** @var ProductUnit|null $unit */
            $unit = ! empty($row['unit_id']) ? $unitsMap->get((int) $row['unit_id']) : $product?->baseUnit;

            $isGift = ! empty($row['is_gift']);
            $floorPrice = (string) ($product?->floor_price ?? '0');

            $engineInput[] = [
                'quantity' => (string) ($row['quantity'] ?? '1'),
                'unit_price' => (string) ($row['unit_price'] ?? ($product?->sale_price ?? '0')),
                'discount_type' => (string) ($row['discount_type'] ?? 'percent'),
                'discount_value' => (string) ($row['discount_value'] ?? '0'),
                'tax_rate' => (string) ($row['tax_rate'] ?? ($product?->tax_rate ?? '0')),
                'tax_type' => (string) ($row['tax_type'] ?? ($product?->tax_type ?? 'taxable')),
                'is_gift' => $isGift,
                'floor_price' => $floorPrice,
            ];

            $lineSnapshots[$idx] = [
                'sort_order' => $idx + 1,
                'product_id' => $product?->id,
                'product_code_snapshot' => $product?->code ?? ($row['product_code_snapshot'] ?? null),
                'product_sku_snapshot' => $product?->sku ?? ($row['product_sku_snapshot'] ?? null),
                'product_name_snapshot' => trim((string) ($row['product_name_snapshot'] ?? $product?->name ?? 'Hàng hóa')),
                'model_snapshot' => $product?->model ?? ($row['model_snapshot'] ?? null),
                'brand_snapshot' => $product?->brand?->name ?? ($row['brand_snapshot'] ?? null),
                'description' => $row['description'] ?? null,
                'unit_id' => $unit?->id,
                'unit_name_snapshot' => $unit?->name ?? ($row['unit_name_snapshot'] ?? null),
                'reference_cost_price' => (string) ($product?->reference_cost_price ?? '0'),
                'floor_price_snapshot' => $floorPrice,
                'applied_policy_id' => ! empty($row['applied_policy_id']) ? (int) $row['applied_policy_id'] : null,
                'applied_policy_version' => ! empty($row['applied_policy_version']) ? (int) $row['applied_policy_version'] : null,
                'discount_type' => (string) ($row['discount_type'] ?? 'percent'),
                'discount_value' => (string) ($row['discount_value'] ?? '0'),
                'is_sales_recognized' => $product ? $product->is_sales_recognized : true,
                'delivery_time' => $row['delivery_time'] ?? null,
                'warranty_months' => (int) ($row['warranty_months'] ?? $product?->warranty_months ?? 0),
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
            $existing, $header, $customer, $currencyCode, $calc, $lineSnapshots, $actor, $revisionReason, $correlationId
        ): Quotation {
            $defaultBilling = $customer->addresses->firstWhere('address_type', 'billing')?->fullAddress()
                ?? $customer->addresses->firstWhere('is_default', true)?->fullAddress();
            $defaultShipping = $customer->addresses->firstWhere('address_type', 'shipping')?->fullAddress()
                ?? $defaultBilling;

            $billingSnapshot = trim((string) ($header['billing_address_snapshot'] ?? '')) ?: $defaultBilling;
            $shippingSnapshot = trim((string) ($header['shipping_address_snapshot'] ?? '')) ?: $defaultShipping;

            $commonFields = [
                'title' => trim((string) $header['title']),
                'customer_id' => $customer->id,
                'contact_id' => ! empty($header['contact_id']) ? (int) $header['contact_id'] : null,
                'opportunity_id' => ! empty($header['opportunity_id']) ? (int) $header['opportunity_id'] : null,
                'quotation_date' => $header['quotation_date'],
                'valid_until' => $header['valid_until'],
                'currency_code' => $currencyCode,
                'exchange_rate' => (string) ($header['exchange_rate'] ?? '1'),
                'tax_inclusive' => $calc['tax_inclusive'],
                'customer_name_snapshot' => $customer->name,
                'customer_tax_code_snapshot' => $customer->tax_code,
                'billing_address_snapshot' => $billingSnapshot,
                'shipping_address_snapshot' => $shippingSnapshot,
                'payment_terms' => $header['payment_terms'] ?? null,
                'delivery_terms' => $header['delivery_terms'] ?? null,
                'delivery_lead_time' => $header['delivery_lead_time'] ?? null,
                'warranty_terms' => $header['warranty_terms'] ?? null,
                'internal_note' => $header['internal_note'] ?? null,
                'customer_note' => $header['customer_note'] ?? null,
                'calculation_version' => $calc['calculation_version'],
                'subtotal' => $calc['subtotal'],
                'line_discount_total' => $calc['line_discount_total'],
                'order_discount_type' => (string) ($header['order_discount_type'] ?? 'fixed'),
                'order_discount_value' => (string) ($header['order_discount_value'] ?? '0'),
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
                $code = $this->sequenceGenerator->next('quotation');

                $quotation = Quotation::query()->create([
                    ...$commonFields,
                    'code' => $code,
                    'revision_number' => 1,
                    'lifecycle_status' => 'draft',
                    'approval_status' => 'not_submitted',
                    'owner_id' => $actor->id,
                    'assigned_to' => $actor->id,
                    'created_by' => $actor->id,
                    'department_id' => $actor->department_id,
                    'search_text_ascii' => AppFormatter::toAsciiSearchText($code.' '.$header['title'].' '.$customer->name),
                ]);

                $revision = $this->createRevisionWithLines(
                    $quotation,
                    1,
                    'Khởi tạo báo giá',
                    $calc,
                    $lineSnapshots,
                    $commonFields,
                    $actor
                );

                $quotation->update(['current_revision_id' => $revision->id]);

                $this->auditLogger->log(
                    action: 'quotation.created',
                    entity: $quotation,
                    newValues: ['code' => $quotation->code, 'grand_total' => $quotation->grand_total, 'revision' => 1],
                    correlationId: $correlationId,
                    actor: $actor,
                );

                return $quotation->fresh(['currentRevision', 'currentLines', 'customer']);
            }

            /** @var Quotation $locked */
            $locked = Quotation::query()->whereKey($existing->id)->lockForUpdate()->firstOrFail();

            if (in_array($locked->lifecycle_status, ['cancelled', 'expired'], true)) {
                throw ValidationException::withMessages([
                    'lifecycle_status' => 'Báo giá đã hủy hoặc hết hiệu lực không thể chỉnh sửa.',
                ]);
            }

            $mustCreateNewRevision = $locked->lifecycle_status !== 'draft'
                || $locked->approval_status === 'approved';

            $oldGrandTotal = (string) $locked->grand_total;

            if ($mustCreateNewRevision) {
                $nextRevNo = $locked->revision_number + 1;
                $revision = $this->createRevisionWithLines(
                    $locked,
                    $nextRevNo,
                    $revisionReason ?: 'Tạo phiên bản mới sau khi điều chỉnh báo giá',
                    $calc,
                    $lineSnapshots,
                    $commonFields,
                    $actor
                );

                $locked->update([
                    ...$commonFields,
                    'current_revision_id' => $revision->id,
                    'revision_number' => $nextRevNo,
                    'approval_status' => 'not_submitted',
                    'approved_by' => null,
                    'approved_at' => null,
                    'lifecycle_status' => 'draft',
                    'share_token_hash' => null,
                    'share_expires_at' => null,
                    'search_text_ascii' => AppFormatter::toAsciiSearchText($locked->code.' '.$header['title'].' '.$customer->name),
                    'version' => $locked->version + 1,
                ]);

                $this->auditLogger->log(
                    action: 'quotation.revised',
                    entity: $locked,
                    oldValues: ['revision' => $nextRevNo - 1, 'grand_total' => $oldGrandTotal],
                    newValues: ['revision' => $nextRevNo, 'grand_total' => $locked->grand_total],
                    reason: $revisionReason,
                    correlationId: $correlationId,
                    actor: $actor,
                );
            } else {
                /** @var QuotationRevision $currentRev */
                $currentRev = QuotationRevision::query()->findOrFail($locked->current_revision_id);
                $currentRev->update([
                    'calculation_version' => $calc['calculation_version'],
                    'tax_inclusive' => $calc['tax_inclusive'],
                    'subtotal' => $calc['subtotal'],
                    'discount_total' => $calc['discount_total'],
                    'pre_tax_total' => $calc['pre_tax_total'],
                    'tax_total' => $calc['tax_total'],
                    'shipping_fee' => $calc['shipping_fee'],
                    'grand_total' => $calc['grand_total'],
                    'snapshot_json' => $this->buildHeaderSnapshot($commonFields),
                ]);

                QuotationLine::query()->where('quotation_revision_id', $currentRev->id)->delete();
                $this->insertLines($locked->id, $currentRev->id, $calc['lines'], $lineSnapshots);

                $locked->update([
                    ...$commonFields,
                    'search_text_ascii' => AppFormatter::toAsciiSearchText($locked->code.' '.$header['title'].' '.$customer->name),
                    'version' => $locked->version + 1,
                ]);

                $this->auditLogger->log(
                    action: 'quotation.updated',
                    entity: $locked,
                    oldValues: ['grand_total' => $oldGrandTotal],
                    newValues: ['grand_total' => $locked->grand_total],
                    correlationId: $correlationId,
                    actor: $actor,
                );
            }

            return $locked->fresh(['currentRevision', 'currentLines', 'customer']);
        });
    }

    /**
     * @param  array<string, mixed>  $calc
     * @param  array<int, array<string, mixed>>  $lineSnapshots
     * @param  array<string, mixed>  $commonFields
     */
    private function createRevisionWithLines(
        Quotation $quotation,
        int $revisionNumber,
        string $reason,
        array $calc,
        array $lineSnapshots,
        array $commonFields,
        User $actor,
    ): QuotationRevision {
        $revision = QuotationRevision::query()->create([
            'quotation_id' => $quotation->id,
            'revision_number' => $revisionNumber,
            'reason' => $reason,
            'calculation_version' => $calc['calculation_version'],
            'tax_inclusive' => $calc['tax_inclusive'],
            'subtotal' => $calc['subtotal'],
            'discount_total' => $calc['discount_total'],
            'pre_tax_total' => $calc['pre_tax_total'],
            'tax_total' => $calc['tax_total'],
            'shipping_fee' => $calc['shipping_fee'],
            'grand_total' => $calc['grand_total'],
            'snapshot_json' => $this->buildHeaderSnapshot($commonFields),
            'created_by' => $actor->id,
            'created_at' => now(),
        ]);

        $this->insertLines($quotation->id, $revision->id, $calc['lines'], $lineSnapshots);

        return $revision;
    }

    /**
     * @param  list<array<string, mixed>>  $computedLines
     * @param  array<int, array<string, mixed>>  $lineSnapshots
     */
    private function insertLines(int $quotationId, int $revisionId, array $computedLines, array $lineSnapshots): void
    {
        foreach ($computedLines as $idx => $computed) {
            $snap = $lineSnapshots[$idx];

            QuotationLine::query()->create([
                ...$snap,
                'quotation_id' => $quotationId,
                'quotation_revision_id' => $revisionId,
                'quantity' => $computed['quantity'],
                'unit_price' => $computed['unit_price'],
                'line_gross' => $computed['line_gross'],
                'line_discount' => $computed['line_discount'],
                'allocated_order_discount' => $computed['allocated_order_discount'],
                'line_pre_tax' => $computed['line_pre_tax'],
                'tax_type' => $computed['tax_type'],
                'tax_rate' => $computed['tax_rate'],
                'line_tax' => $computed['line_tax'],
                'line_total' => $computed['line_total'],
                'is_gift' => $computed['is_gift'],
                'below_floor_price' => $computed['below_floor_price'],
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $commonFields
     * @return array<string, mixed>
     */
    private function buildHeaderSnapshot(array $commonFields): array
    {
        return [
            'title' => $commonFields['title'],
            'customer_name_snapshot' => $commonFields['customer_name_snapshot'],
            'customer_tax_code_snapshot' => $commonFields['customer_tax_code_snapshot'],
            'billing_address_snapshot' => $commonFields['billing_address_snapshot'],
            'shipping_address_snapshot' => $commonFields['shipping_address_snapshot'],
            'payment_terms' => $commonFields['payment_terms'],
            'delivery_terms' => $commonFields['delivery_terms'],
            'warranty_terms' => $commonFields['warranty_terms'],
        ];
    }
}
