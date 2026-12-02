<?php

namespace App\Domains\Sales\Services;

use App\Models\QuotationRevision;

class QuotationRevisionDiffService
{
    /**
     * Compare two revisions of a quotation and return exact numeric deltas.
     *
     * @return array{
     *     from_revision: int,
     *     to_revision: int,
     *     grand_total_delta: string,
     *     added_lines: list<array<string, mixed>>,
     *     removed_lines: list<array<string, mixed>>,
     *     changed_lines: list<array<string, mixed>>
     * }
     */
    public function compare(QuotationRevision $from, QuotationRevision $to): array
    {
        $from->loadMissing('lines');
        $to->loadMissing('lines');

        $fromMap = [];
        foreach ($from->lines as $line) {
            $key = ($line->product_sku_snapshot ?? 'line').'#'.$line->sort_order;
            $fromMap[$key] = $line;
        }

        $toMap = [];
        foreach ($to->lines as $line) {
            $key = ($line->product_sku_snapshot ?? 'line').'#'.$line->sort_order;
            $toMap[$key] = $line;
        }

        $added = [];
        $removed = [];
        $changed = [];

        foreach ($toMap as $key => $toLine) {
            if (! array_key_exists($key, $fromMap)) {
                $added[] = [
                    'name' => $toLine->product_name_snapshot,
                    'quantity' => (string) $toLine->quantity,
                    'unit_price' => (string) $toLine->unit_price,
                    'line_total' => (string) $toLine->line_total,
                ];

                continue;
            }

            $fromLine = $fromMap[$key];
            if (
                bccomp((string) $fromLine->quantity, (string) $toLine->quantity, 4) !== 0
                || bccomp((string) $fromLine->unit_price, (string) $toLine->unit_price, 2) !== 0
                || bccomp((string) $fromLine->line_total, (string) $toLine->line_total, 2) !== 0
            ) {
                $changed[] = [
                    'name' => $toLine->product_name_snapshot,
                    'from_quantity' => (string) $fromLine->quantity,
                    'to_quantity' => (string) $toLine->quantity,
                    'from_unit_price' => (string) $fromLine->unit_price,
                    'to_unit_price' => (string) $toLine->unit_price,
                    'from_total' => (string) $fromLine->line_total,
                    'to_total' => (string) $toLine->line_total,
                ];
            }
        }

        foreach ($fromMap as $key => $fromLine) {
            if (! array_key_exists($key, $toMap)) {
                $removed[] = [
                    'name' => $fromLine->product_name_snapshot,
                    'quantity' => (string) $fromLine->quantity,
                    'unit_price' => (string) $fromLine->unit_price,
                    'line_total' => (string) $fromLine->line_total,
                ];
            }
        }

        return [
            'from_revision' => $from->revision_number,
            'to_revision' => $to->revision_number,
            'grand_total_delta' => bcsub((string) $to->grand_total, (string) $from->grand_total, 2),
            'added_lines' => $added,
            'removed_lines' => $removed,
            'changed_lines' => $changed,
        ];
    }
}
