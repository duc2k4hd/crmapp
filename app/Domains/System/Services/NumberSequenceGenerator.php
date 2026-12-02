<?php

namespace App\Domains\System\Services;

use App\Models\NumberSequence;
use Illuminate\Support\Facades\DB;

class NumberSequenceGenerator
{
    /**
     * Generate next unique business code safely inside a row-locked transaction.
     */
    public function next(string $scopeKey): string
    {
        $rule = config("crm.sequences.{$scopeKey}", [
            'prefix' => strtoupper(substr($scopeKey, 0, 3)),
            'include_year' => true,
            'padding' => 6,
        ]);

        $year = now((string) config('crm.business_timezone', 'Asia/Ho_Chi_Minh'))->format('Y');
        $periodKey = ! empty($rule['include_year']) ? $year : '';

        return DB::transaction(function () use ($scopeKey, $periodKey, $rule): string {
            $sequence = NumberSequence::query()
                ->where('scope_key', $scopeKey)
                ->where('period_key', $periodKey)
                ->lockForUpdate()
                ->first();

            if ($sequence === null) {
                $template = NumberSequence::query()
                    ->where('scope_key', $scopeKey)
                    ->orderByDesc('id')
                    ->first();

                $sequence = NumberSequence::query()->create([
                    'scope_key' => $scopeKey,
                    'prefix' => $template?->prefix ?? (string) $rule['prefix'],
                    'include_year' => $template?->include_year ?? (bool) $rule['include_year'],
                    'period_key' => $periodKey,
                    'padding' => $template?->padding ?? (int) $rule['padding'],
                    'current_number' => 0,
                ]);

                $sequence = NumberSequence::query()
                    ->whereKey($sequence->id)
                    ->lockForUpdate()
                    ->firstOrFail();
            }

            $nextNumber = $sequence->current_number + 1;
            $sequence->update(['current_number' => $nextNumber]);

            $padded = str_pad((string) $nextNumber, $sequence->padding, '0', STR_PAD_LEFT);

            if ($sequence->include_year && $sequence->period_key !== '') {
                return sprintf('%s-%s-%s', $sequence->prefix, $sequence->period_key, $padded);
            }

            return sprintf('%s-%s', $sequence->prefix, $padded);
        }, 3);
    }

    public function preview(NumberSequence $sequence): string
    {
        $padded = str_pad((string) ($sequence->current_number + 1), $sequence->padding, '0', STR_PAD_LEFT);

        if ($sequence->include_year && $sequence->period_key !== '') {
            return sprintf('%s-%s-%s', $sequence->prefix, $sequence->period_key, $padded);
        }

        return sprintf('%s-%s', $sequence->prefix, $padded);
    }
}
