<?php

namespace App\Domains\SalesRecognition\Services;

use Illuminate\Validation\ValidationException;

class SalesAllocationSplitter
{
    /**
     * Split a recognized sales amount across assignees by share_percent using Largest Remainder Method.
     * Guarantees exact SUM(allocated_amount) === recognized_amount without floating-point drift.
     *
     * @param  list<array{user_id: int, department_id?: int|null, role_in_deal?: string, share_percent: string|int|float}>  $allocations
     * @return list<array{user_id: int, department_id: int|null, role_in_deal: string, share_percent: string, allocated_amount: string}>
     */
    public function split(string $recognizedAmount, array $allocations, int $decimalPlaces = 0): array
    {
        if ($allocations === []) {
            throw ValidationException::withMessages([
                'allocations' => 'Cần ít nhất 1 nhân sự nhận phân bổ doanh số.',
            ]);
        }

        $totalPercent = '0.0000';
        $normalized = [];

        foreach ($allocations as $item) {
            $percent = number_format((float) $item['share_percent'], 4, '.', '');
            if (bccomp($percent, '0', 4) <= 0) {
                throw ValidationException::withMessages([
                    'allocations' => 'Tỷ lệ chia doanh số của mỗi nhân sự phải lớn hơn 0%.',
                ]);
            }
            $totalPercent = bcadd($totalPercent, $percent, 4);
            $normalized[] = [
                'user_id' => (int) $item['user_id'],
                'department_id' => isset($item['department_id']) ? (int) $item['department_id'] : null,
                'role_in_deal' => trim((string) ($item['role_in_deal'] ?? 'owner')) ?: 'owner',
                'share_percent' => $percent,
            ];
        }

        if (bccomp($totalPercent, '100.0000', 4) !== 0) {
            throw ValidationException::withMessages([
                'allocations' => "Tổng tỷ lệ chia doanh số phải bằng chính xác 100% (hiện tại: {$totalPercent}%).",
            ]);
        }

        $unitScale = bcpow('10', (string) $decimalPlaces, 0);
        $totalUnits = (int) bcdiv(bcmul($recognizedAmount, $unitScale, 4), '1', 0);

        $rows = [];
        $allocatedUnitsSum = 0;

        foreach ($normalized as $idx => $item) {
            // exactUnits = recognizedAmount * share_percent / 100 * unitScale
            $exactUnits = bcdiv(
                bcmul(bcmul($recognizedAmount, $item['share_percent'], 8), $unitScale, 8),
                '100',
                8
            );
            $floorUnits = (int) bcdiv($exactUnits, '1', 0);
            $remainder = bcsub($exactUnits, (string) $floorUnits, 8);

            $allocatedUnitsSum += $floorUnits;
            $rows[$idx] = [
                'index' => $idx,
                'floor_units' => $floorUnits,
                'remainder' => $remainder,
            ];
        }

        $leftoverUnits = $totalUnits - $allocatedUnitsSum;

        // Sắp xếp giảm dần theo phần dư lớn nhất (Largest Remainder)
        usort($rows, function (array $a, array $b): int {
            $cmp = bccomp($b['remainder'], $a['remainder'], 8);

            return $cmp !== 0 ? $cmp : ($a['index'] <=> $b['index']);
        });

        for ($i = 0; $i < $leftoverUnits; $i++) {
            $rows[$i]['floor_units'] += 1;
        }

        // Khôi phục thứ tự gốc
        usort($rows, fn (array $a, array $b): int => $a['index'] <=> $b['index']);

        $result = [];
        foreach ($normalized as $idx => $item) {
            $amount = bcdiv((string) $rows[$idx]['floor_units'], $unitScale, 2);
            $result[] = [
                'user_id' => $item['user_id'],
                'department_id' => $item['department_id'],
                'role_in_deal' => $item['role_in_deal'],
                'share_percent' => $item['share_percent'],
                'allocated_amount' => $amount,
            ];
        }

        return $result;
    }
}
