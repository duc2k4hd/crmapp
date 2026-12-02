<?php

namespace App\Domains\Marketing\Services;

use App\Domains\System\Services\AuditLoggerService;
use App\Models\Campaign;
use App\Models\CampaignAttribution;
use App\Models\CampaignMember;
use App\Models\Customer;
use App\Models\Lead;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CampaignService
{
    public function __construct(
        private readonly AuditLoggerService $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, User $actor): Campaign
    {
        $campaign = Campaign::query()->create([
            'code' => 'CD-'.now(config('crm.business_timezone'))->format('Y').'-'.strtoupper(Str::random(5)),
            'name' => trim((string) $data['name']),
            'campaign_type' => (string) ($data['campaign_type'] ?? 'ads'),
            'objective' => $data['objective'] ?? null,
            'start_date' => $data['start_date'],
            'end_date' => $data['end_date'],
            'budget_amount' => number_format((float) ($data['budget_amount'] ?? 0), 2, '.', ''),
            'actual_cost' => number_format((float) ($data['actual_cost'] ?? 0), 2, '.', ''),
            'attribution_model' => (string) ($data['attribution_model'] ?? 'last_touch'),
            'owner_id' => $actor->id,
            'created_by' => $actor->id,
            'status' => (string) ($data['status'] ?? 'active'),
            'version' => 1,
        ]);

        $this->auditLogger->log('campaign.created', $campaign, null, ['code' => $campaign->code], null, null, 'web', $actor);

        return $campaign;
    }

    public function addMember(Campaign $campaign, string $memberType, int $memberId): CampaignMember
    {
        if ($memberType === 'customer') {
            $entity = Customer::query()->findOrFail($memberId);
            $name = $entity->name;
            $email = $entity->email;
        } else {
            $entity = Lead::query()->findOrFail($memberId);
            $name = $entity->full_name;
            $email = $entity->email;
        }

        return CampaignMember::query()->firstOrCreate(
            [
                'campaign_id' => $campaign->id,
                'member_type' => $memberType,
                'member_id' => $memberId,
            ],
            [
                'member_name_snapshot' => $name,
                'member_email_snapshot' => $email,
                'member_status' => 'invited',
                'consent_status' => 'opted_in',
            ]
        );
    }

    public function unsubscribe(CampaignMember $member): CampaignMember
    {
        $member->update([
            'consent_status' => 'unsubscribed',
            'unsubscribed_at' => now(),
        ]);

        return $member;
    }

    /**
     * Attribute an Order's sales to a Campaign while strictly preventing total attribution_weight > 100%
     * across campaigns (zero double-counting of ROI).
     */
    public function attributeOrder(Campaign $campaign, Order $order, string $weightPercent, User $actor): CampaignAttribution
    {
        $weight = number_format((float) $weightPercent, 4, '.', '');
        if (bccomp($weight, '0', 4) <= 0 || bccomp($weight, '100', 4) > 0) {
            throw ValidationException::withMessages(['attribution_weight' => 'Tỷ trọng phân bổ phải nằm trong khoảng (0, 100].']);
        }

        return DB::transaction(function () use ($campaign, $order, $weight, $actor): CampaignAttribution {
            $otherWeightSum = '0.0000';
            foreach (CampaignAttribution::query()->where('order_id', $order->id)->where('campaign_id', '!=', $campaign->id)->lockForUpdate()->pluck('attribution_weight') as $w) {
                $otherWeightSum = bcadd($otherWeightSum, (string) $w, 4);
            }

            if (bccomp(bcadd($otherWeightSum, $weight, 4), '100.0000', 4) > 0) {
                $maxAllowed = bcsub('100.0000', $otherWeightSum, 4);
                throw ValidationException::withMessages([
                    'attribution_weight' => "Tổng tỷ trọng phân bổ của đơn hàng {$order->code} cho các chiến dịch không được vượt quá 100% (còn lại tối đa: {$maxAllowed}%).",
                ]);
            }

            $attributedAmount = bcdiv(bcmul((string) $order->pre_tax_total, $weight, 6), '100', 2);

            $attr = CampaignAttribution::query()->updateOrCreate(
                ['campaign_id' => $campaign->id, 'order_id' => $order->id],
                [
                    'attribution_weight' => $weight,
                    'attributed_sales_amount' => $attributedAmount,
                    'created_by' => $actor->id,
                ]
            );

            $this->auditLogger->log('campaign.order_attributed', $campaign, null, [
                'order_id' => $order->id,
                'weight' => $weight,
                'attributed_sales_amount' => $attributedAmount,
            ], null, null, 'web', $actor);

            return $attr;
        });
    }

    /**
     * Calculate CPL, CPA, and ROI using bcmath per REPORT_FORMULAS.md.
     *
     * @return array{
     *     members_count: int,
     *     consented_count: int,
     *     unsubscribed_count: int,
     *     orders_count: int,
     *     attributed_sales: string,
     *     cpl: string,
     *     cpa: string,
     *     roi_percent: string
     * }
     */
    public function calculateMetrics(Campaign $campaign): array
    {
        $membersCount = $campaign->members()->count();
        $unsubscribedCount = $campaign->members()->where('consent_status', 'unsubscribed')->count();
        $consentedCount = $membersCount - $unsubscribedCount;

        $attributions = $campaign->attributions()->get(['attributed_sales_amount']);
        $ordersCount = $attributions->count();

        $attributedSales = '0.00';
        foreach ($attributions as $a) {
            $attributedSales = bcadd($attributedSales, (string) $a->attributed_sales_amount, 2);
        }

        $actualCost = (string) $campaign->actual_cost;
        $cpl = $membersCount > 0 ? bcdiv($actualCost, (string) $membersCount, 2) : '0.00';
        $cpa = $ordersCount > 0 ? bcdiv($actualCost, (string) $ordersCount, 2) : '0.00';

        $roiPercent = '0.00';
        if (bccomp($actualCost, '0', 2) > 0) {
            $profit = bcsub($attributedSales, $actualCost, 2);
            $roiPercent = bcdiv(bcmul($profit, '100', 4), $actualCost, 2);
        }

        return [
            'members_count' => $membersCount,
            'consented_count' => $consentedCount,
            'unsubscribed_count' => $unsubscribedCount,
            'orders_count' => $ordersCount,
            'attributed_sales' => $attributedSales,
            'cpl' => $cpl,
            'cpa' => $cpa,
            'roi_percent' => $roiPercent,
        ];
    }
}
