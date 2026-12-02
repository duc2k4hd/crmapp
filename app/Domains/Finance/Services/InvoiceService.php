<?php

namespace App\Domains\Finance\Services;

use App\Domains\System\Services\AuditLoggerService;
use App\Domains\System\Services\NumberSequenceGenerator;
use App\Models\Invoice;
use App\Models\InvoiceOrderAllocation;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InvoiceService
{
    public function __construct(
        private readonly NumberSequenceGenerator $sequenceGenerator,
        private readonly ReceivableService $receivableService,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    /**
     * Request an invoice from one or multiple orders of the same customer.
     * Blocks draft/cancelled orders and orders with sales_status = 'draft' (MISA parity rule).
     *
     * @param  list<int>  $orderIds
     * @param  array<string, mixed>  $meta
     */
    public function requestForOrders(array $orderIds, array $meta, User $actor): Invoice
    {
        $orders = Order::query()->with('customer')->whereIn('id', $orderIds)->get();

        if ($orders->isEmpty()) {
            throw ValidationException::withMessages(['order_ids' => 'Vui lòng chọn ít nhất 1 đơn hàng để đề nghị xuất hóa đơn.']);
        }

        $firstCustomerId = $orders->first()->customer_id;
        $firstCurrency = $orders->first()->currency_code;

        foreach ($orders as $order) {
            if ($order->customer_id !== $firstCustomerId) {
                throw ValidationException::withMessages(['order_ids' => 'Chỉ được gộp hóa đơn cho các đơn hàng thuộc cùng một khách hàng.']);
            }
            if ($order->currency_code !== $firstCurrency) {
                throw ValidationException::withMessages(['order_ids' => 'Các đơn hàng gộp hóa đơn phải cùng loại tiền tệ.']);
            }
            if (in_array($order->order_status, ['draft', 'cancelled'], true)) {
                throw ValidationException::withMessages(['order_ids' => "Đơn hàng {$order->code} đang ở trạng thái Nháp hoặc Đã hủy nên không thể đề nghị xuất hóa đơn."]);
            }
            if ($order->sales_status === 'draft') {
                throw ValidationException::withMessages(['order_ids' => "Đơn hàng {$order->code} chưa đề nghị/ghi nhận doanh số (sales_status = draft) nên bị chặn đề nghị xuất hóa đơn."]);
            }
            if (in_array($order->invoice_status, ['requested', 'invoiced'], true)) {
                throw ValidationException::withMessages(['order_ids' => "Đơn hàng {$order->code} đã có đề nghị hoặc đã xuất đủ hóa đơn."]);
            }
        }

        return DB::transaction(function () use ($orders, $meta, $actor): Invoice {
            $firstOrder = $orders->first();
            $customer = $firstOrder->customer;

            $subtotal = '0.00';
            $taxTotal = '0.00';
            $grandTotal = '0.00';

            foreach ($orders as $order) {
                $subtotal = bcadd($subtotal, (string) $order->pre_tax_total, 2);
                $taxTotal = bcadd($taxTotal, (string) $order->tax_total, 2);
                $grandTotal = bcadd($grandTotal, (string) $order->grand_total, 2);
            }

            $invoice = Invoice::query()->create([
                'code' => $this->sequenceGenerator->next('invoice'),
                'invoice_date' => $meta['invoice_date'] ?? now(config('crm.business_timezone'))->toDateString(),
                'customer_id' => $customer->id,
                'tax_code_snapshot' => $customer->tax_code,
                'legal_name_snapshot' => $customer->name,
                'billing_address_snapshot' => $firstOrder->billing_address_snapshot,
                'recipient_email' => $meta['recipient_email'] ?? $customer->email,
                'invoice_kind' => (string) ($meta['invoice_kind'] ?? 'internal'),
                'issuing_source' => 'crm_internal',
                'currency_code' => $firstOrder->currency_code,
                'subtotal' => $subtotal,
                'tax_total' => $taxTotal,
                'grand_total' => $grandTotal,
                'status' => 'requested',
                'requested_by' => $actor->id,
                'notes' => $meta['notes'] ?? null,
                'version' => 1,
            ]);

            foreach ($orders as $order) {
                InvoiceOrderAllocation::query()->create([
                    'invoice_id' => $invoice->id,
                    'order_id' => $order->id,
                    'invoiced_qty' => (string) $order->total_quantity,
                    'invoiced_amount' => (string) $order->grand_total,
                    'status' => 'active',
                ]);

                $order->update([
                    'invoice_status' => 'requested',
                    'updated_by' => $actor->id,
                ]);
            }

            $this->auditLogger->log('invoice.requested', $invoice, null, [
                'code' => $invoice->code,
                'order_ids' => $orders->pluck('id')->all(),
                'grand_total' => $grandTotal,
            ], null, null, 'web', $actor);

            return $invoice->load('orderAllocations');
        });
    }

    /**
     * Issue an invoice and sync linked orders' invoice_status.
     *
     * @param  array<string, mixed>  $data
     */
    public function issue(Invoice $invoice, array $data, User $actor): Invoice
    {
        if (! in_array($invoice->status, ['draft', 'requested'], true)) {
            throw ValidationException::withMessages(['status' => 'Hóa đơn không ở trạng thái chờ phát hành.']);
        }

        return DB::transaction(function () use ($invoice, $data, $actor): Invoice {
            $invoice->update([
                'invoice_number' => trim((string) $data['invoice_number']),
                'invoice_series' => $data['invoice_series'] ?? null,
                'invoice_date' => $data['invoice_date'] ?? now(config('crm.business_timezone'))->toDateString(),
                'lookup_code' => $data['lookup_code'] ?? null,
                'status' => 'issued',
                'issued_by' => $actor->id,
                'issued_at' => now(),
                'version' => $invoice->version + 1,
            ]);

            foreach ($invoice->orderAllocations()->where('status', 'active')->get() as $alloc) {
                Order::query()->whereKey($alloc->order_id)->update([
                    'invoice_status' => 'invoiced',
                    'updated_by' => $actor->id,
                ]);
            }

            $this->receivableService->ensureForInvoice($invoice->fresh(['customer']), $actor);

            $this->auditLogger->log('invoice.issued', $invoice, null, [
                'invoice_number' => $invoice->invoice_number,
                'status' => 'issued',
            ], null, null, 'web', $actor);

            return $invoice->fresh();
        });
    }
}
