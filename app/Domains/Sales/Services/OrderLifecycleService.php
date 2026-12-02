<?php

namespace App\Domains\Sales\Services;

use App\Domains\Finance\Services\ReceivableService;
use App\Domains\System\Services\AuditLoggerService;
use App\Models\Order;
use App\Models\QuotationOrderAllocation;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderLifecycleService
{
    public function __construct(
        private readonly AuditLoggerService $auditLogger,
        private readonly ReceivableService $receivableService,
    ) {}

    public function confirm(Order $order, User $actor): Order
    {
        if ($order->order_status !== 'draft') {
            throw ValidationException::withMessages([
                'order_status' => 'Chỉ có thể xác nhận đơn hàng đang ở trạng thái Nháp.',
            ]);
        }

        if ($order->lines()->count() === 0) {
            throw ValidationException::withMessages([
                'lines' => 'Đơn hàng phải có ít nhất 1 dòng hàng hóa trước khi xác nhận.',
            ]);
        }

        $order->update([
            'order_status' => 'confirmed',
            'confirmed_at' => now(),
            'updated_by' => $actor->id,
            'version' => $order->version + 1,
        ]);

        $this->auditLogger->log('order.confirmed', $order, ['order_status' => 'draft'], ['order_status' => 'confirmed'], null, null, 'web', $actor);

        // Tự động sinh khoản phải thu nếu chính sách hệ thống là on_confirmed_order (mặc định)
        $this->receivableService->ensureForOrder($order->fresh(['customer']), $actor);

        return $order;
    }

    public function startProcessing(Order $order, User $actor): Order
    {
        if ($order->order_status !== 'confirmed') {
            throw ValidationException::withMessages([
                'order_status' => 'Chỉ có thể chuyển sang Đang thực hiện từ trạng thái Đã xác nhận.',
            ]);
        }

        $order->update([
            'order_status' => 'processing',
            'updated_by' => $actor->id,
            'version' => $order->version + 1,
        ]);

        $this->auditLogger->log('order.processing', $order, ['order_status' => 'confirmed'], ['order_status' => 'processing'], null, null, 'web', $actor);

        return $order;
    }

    public function complete(Order $order, User $actor): Order
    {
        if (! in_array($order->order_status, ['confirmed', 'processing'], true)) {
            throw ValidationException::withMessages([
                'order_status' => 'Chỉ có thể hoàn tất đơn hàng đang ở trạng thái Đã xác nhận hoặc Đang thực hiện.',
            ]);
        }

        $order->update([
            'order_status' => 'completed',
            'updated_by' => $actor->id,
            'version' => $order->version + 1,
        ]);

        $this->auditLogger->log('order.completed', $order, null, ['order_status' => 'completed'], null, null, 'web', $actor);

        return $order;
    }

    public function cancel(Order $order, string $reason, User $actor): Order
    {
        if (trim($reason) === '') {
            throw ValidationException::withMessages([
                'reason' => 'Bắt buộc nhập lý do hủy đơn hàng.',
            ]);
        }

        if ($order->order_status === 'cancelled') {
            throw ValidationException::withMessages([
                'order_status' => 'Đơn hàng đã ở trạng thái hủy.',
            ]);
        }

        // Ràng buộc chéo theo STATE_MACHINES.md
        if ($order->delivery_status !== 'not_delivered') {
            throw ValidationException::withMessages([
                'order_status' => 'Không thể hủy đơn hàng đã phát sinh giao hàng.',
            ]);
        }

        if (in_array($order->invoice_status, ['partially_invoiced', 'invoiced'], true)) {
            throw ValidationException::withMessages([
                'order_status' => 'Không thể hủy đơn hàng đã xuất hóa đơn.',
            ]);
        }

        if ($order->payment_status !== 'unpaid' || bccomp((string) $order->paid_amount, '0', 2) > 0) {
            throw ValidationException::withMessages([
                'order_status' => 'Không thể hủy đơn hàng đã phát sinh thực thu chưa hoàn trả.',
            ]);
        }

        if ($order->sales_status === 'recorded') {
            throw ValidationException::withMessages([
                'order_status' => 'Cần hủy ghi nhận doanh số trước khi hủy đơn hàng.',
            ]);
        }

        return DB::transaction(function () use ($order, $reason, $actor): Order {
            $oldStatus = $order->order_status;

            $order->update([
                'order_status' => 'cancelled',
                'cancel_reason' => trim($reason),
                'cancelled_at' => now(),
                'updated_by' => $actor->id,
                'version' => $order->version + 1,
            ]);

            $order->lines()->update(['fulfillment_status' => 'cancelled']);

            // Giải phóng phân bổ từ Báo giá để báo giá có thể chuyển đổi lại phần số lượng này
            $released = QuotationOrderAllocation::query()
                ->where('order_id', $order->id)
                ->where('status', 'active')
                ->update(['status' => 'cancelled']);

            if ($released > 0 && $order->quotation !== null && $order->quotation->lifecycle_status === 'converted') {
                $order->quotation->update([
                    'lifecycle_status' => 'accepted',
                    'updated_by' => $actor->id,
                ]);
            }

            $this->auditLogger->log(
                'order.cancelled',
                $order,
                ['order_status' => $oldStatus],
                ['order_status' => 'cancelled', 'released_allocations' => $released],
                trim($reason),
                null,
                'web',
                $actor,
            );

            return $order;
        });
    }
}
