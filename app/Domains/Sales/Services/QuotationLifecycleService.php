<?php

namespace App\Domains\Sales\Services;

use App\Domains\System\Services\AppSettingsService;
use App\Domains\System\Services\AuditLoggerService;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class QuotationLifecycleService
{
    public function __construct(
        private readonly AppSettingsService $settingsService,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function submitApproval(Quotation $quotation, User $actor): Quotation
    {
        if (! in_array($quotation->approval_status, ['not_submitted', 'rejected', 'withdrawn'], true)) {
            throw ValidationException::withMessages([
                'approval_status' => 'Trạng thái phê duyệt hiện tại không thể gửi duyệt.',
            ]);
        }

        $quotation->update([
            'approval_status' => 'pending',
            'updated_by' => $actor->id,
            'version' => $quotation->version + 1,
        ]);

        $this->auditLogger->log('quotation.approval_submitted', $quotation, null, ['approval_status' => 'pending'], null, null, 'web', $actor);

        return $quotation;
    }

    public function approve(Quotation $quotation, User $actor): Quotation
    {
        if (! in_array($quotation->approval_status, ['pending', 'not_submitted'], true)) {
            throw ValidationException::withMessages([
                'approval_status' => 'Báo giá không ở trạng thái chờ duyệt.',
            ]);
        }

        $quotation->update([
            'approval_status' => 'approved',
            'approved_by' => $actor->id,
            'approved_at' => now(),
            'updated_by' => $actor->id,
            'version' => $quotation->version + 1,
        ]);

        $this->auditLogger->log('quotation.approved', $quotation, null, ['approval_status' => 'approved'], null, null, 'web', $actor);

        return $quotation;
    }

    public function rejectApproval(Quotation $quotation, string $reason, User $actor): Quotation
    {
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Bắt buộc nhập lý do từ chối phê duyệt.']);
        }

        $quotation->update([
            'approval_status' => 'rejected',
            'approved_by' => null,
            'approved_at' => null,
            'updated_by' => $actor->id,
            'version' => $quotation->version + 1,
        ]);

        $this->auditLogger->log('quotation.approval_rejected', $quotation, null, ['approval_status' => 'rejected'], trim($reason), null, 'web', $actor);

        return $quotation;
    }

    public function markSent(Quotation $quotation, User $actor): Quotation
    {
        if (in_array($quotation->lifecycle_status, ['cancelled', 'expired'], true)) {
            throw ValidationException::withMessages(['lifecycle_status' => 'Không thể gửi báo giá đã hủy hoặc hết hiệu lực.']);
        }

        $requireApproved = (bool) $this->settingsService->get('sales', 'require_approved_quotation_for_order', true);
        if (($requireApproved || $quotation->has_below_floor_price) && $quotation->approval_status !== 'approved') {
            throw ValidationException::withMessages([
                'approval_status' => 'Báo giá cần được phê duyệt trước khi gửi khách hàng (hoặc có dòng hàng dưới giá sàn).',
            ]);
        }

        $quotation->update([
            'lifecycle_status' => 'sent',
            'sent_at' => now(),
            'updated_by' => $actor->id,
            'version' => $quotation->version + 1,
        ]);

        $this->auditLogger->log('quotation.sent', $quotation, null, ['lifecycle_status' => 'sent'], null, null, 'web', $actor);

        return $quotation;
    }

    public function markAccepted(Quotation $quotation, User $actor): Quotation
    {
        if (! in_array($quotation->lifecycle_status, ['sent', 'negotiating'], true)) {
            throw ValidationException::withMessages(['lifecycle_status' => 'Chỉ xác nhận khách chấp nhận đối với báo giá đã gửi hoặc đang đàm phán.']);
        }

        $quotation->update([
            'lifecycle_status' => 'accepted',
            'updated_by' => $actor->id,
            'version' => $quotation->version + 1,
        ]);

        $this->auditLogger->log('quotation.accepted', $quotation, null, ['lifecycle_status' => 'accepted'], null, null, 'web', $actor);

        return $quotation;
    }

    public function markCustomerRejected(Quotation $quotation, ?string $reason, User $actor): Quotation
    {
        $quotation->update([
            'lifecycle_status' => 'rejected_by_customer',
            'updated_by' => $actor->id,
            'version' => $quotation->version + 1,
        ]);

        $this->auditLogger->log('quotation.rejected_by_customer', $quotation, null, ['lifecycle_status' => 'rejected_by_customer'], $reason, null, 'web', $actor);

        return $quotation;
    }

    public function generateShareLink(Quotation $quotation, User $actor, int $validDays = 15): string
    {
        $plainToken = Str::random(40);
        $quotation->update([
            'share_token_hash' => hash('sha256', $plainToken),
            'share_expires_at' => now()->addDays(max(1, $validDays)),
            'updated_by' => $actor->id,
        ]);

        $this->auditLogger->log('quotation.share_link_created', $quotation, null, ['expires_at' => $quotation->share_expires_at?->toDateTimeString()], null, null, 'web', $actor);

        return $plainToken;
    }

    public function revokeShareLink(Quotation $quotation, User $actor): void
    {
        $quotation->update([
            'share_token_hash' => null,
            'share_expires_at' => null,
            'updated_by' => $actor->id,
        ]);

        $this->auditLogger->log('quotation.share_link_revoked', $quotation, null, null, null, null, 'web', $actor);
    }
}
