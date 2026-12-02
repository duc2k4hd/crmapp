<?php

namespace App\Domains\CrmCore\Services;

use App\Models\Lead;

class LeadScoringService
{
    /**
     * Calculate an explainable score (0-100) for a Lead.
     *
     * @return array{score: int, rating: string, breakdown: list<array{criterion: string, points: int, matched: bool}>}
     */
    public function evaluate(Lead $lead): array
    {
        $lead->loadMissing('source');
        $highQualitySources = ['REFERRAL', 'HOTLINE', 'WEBFORM', 'WEB'];

        $rules = [
            [
                'criterion' => 'Có số điện thoại liên hệ',
                'points' => 15,
                'matched' => ! empty($lead->normalized_phone),
            ],
            [
                'criterion' => 'Có địa chỉ email hợp lệ',
                'points' => 15,
                'matched' => ! empty($lead->normalized_email),
            ],
            [
                'criterion' => 'Có thông tin công ty / tổ chức',
                'points' => 10,
                'matched' => trim((string) $lead->company_name) !== '',
            ],
            [
                'criterion' => 'Xác định rõ nhu cầu mua hàng',
                'points' => 15,
                'matched' => mb_strlen(trim((string) $lead->need)) >= 10,
            ],
            [
                'criterion' => 'Có ngân sách dự kiến',
                'points' => 20,
                'matched' => $lead->expected_budget !== null && bccomp((string) $lead->expected_budget, '0', 2) > 0,
            ],
            [
                'criterion' => 'Nguồn tiếp nhận chất lượng cao',
                'points' => 15,
                'matched' => $lead->source !== null && in_array($lead->source->code, $highQualitySources, true),
            ],
            [
                'criterion' => 'Trạng thái tương tác tích cực',
                'points' => 10,
                'matched' => in_array($lead->status, ['contacted', 'qualified_need', 'consulting', 'qualified', 'converted'], true),
            ],
        ];

        $score = 0;
        foreach ($rules as $rule) {
            if ($rule['matched']) {
                $score += $rule['points'];
            }
        }

        $score = min(100, $score);

        $rating = match (true) {
            $score >= 70 => 'hot',
            $score >= 40 => 'warm',
            default => 'cold',
        };

        return [
            'score' => $score,
            'rating' => $rating,
            'breakdown' => $rules,
        ];
    }
}
