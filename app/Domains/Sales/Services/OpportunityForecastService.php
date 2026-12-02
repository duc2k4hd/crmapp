<?php

namespace App\Domains\Sales\Services;

class OpportunityForecastService
{
    /**
     * Calculate weighted forecast = official_value * win_probability / 100 using bcmath.
     */
    public function calculateWeightedValue(int|string $officialValue, int|string $winProbability): string
    {
        $value = number_format((float) 0, 2, '.', '');
        $cleanValue = $this->normalizeDecimal((string) $officialValue, 2);
        $cleanProb = $this->normalizeDecimal((string) $winProbability, 4);

        if (bccomp($cleanValue, '0.00', 2) <= 0 || bccomp($cleanProb, '0.0000', 4) <= 0) {
            return $value;
        }

        $product = bcmul($cleanValue, $cleanProb, 6);
        $raw = bcdiv($product, '100', 6);

        return $this->roundHalfUp($raw, 2);
    }

    private function normalizeDecimal(string $input, int $scale): string
    {
        $cleaned = preg_replace('/[^0-9.\-]/', '', trim($input)) ?: '0';

        return bcadd($cleaned, '0', $scale);
    }

    private function roundHalfUp(string $value, int $precision): string
    {
        $isNegative = str_starts_with($value, '-');
        $abs = $isNegative ? substr($value, 1) : $value;
        $factor = '0.'.str_repeat('0', $precision).'5';
        $adjusted = bcadd($abs, $factor, $precision + 2);
        $truncated = bcadd($adjusted, '0', $precision);

        return $isNegative && bccomp($truncated, '0', $precision) !== 0
            ? '-'.$truncated
            : $truncated;
    }
}
