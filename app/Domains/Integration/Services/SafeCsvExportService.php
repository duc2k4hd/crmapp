<?php

namespace App\Domains\Integration\Services;

class SafeCsvExportService
{
    /**
     * Neutralize spreadsheet formula injection (=, +, -, @, tab, CR) before writing to CSV.
     */
    public function sanitizeCell(mixed $value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$str;
        }

        return $str;
    }

    /**
     * Build UTF-8 BOM CSV string ready for Vietnamese Excel without formula injection vulnerabilities.
     *
     * @param  list<string>  $headers
     * @param  iterable<int, list<mixed>>  $rows
     */
    public function buildCsv(array $headers, iterable $rows): string
    {
        $handle = fopen('php://temp', 'r+');
        // UTF-8 BOM cho Excel mở đúng tiếng Việt
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, array_map($this->sanitizeCell(...), $headers));

        foreach ($rows as $row) {
            fputcsv($handle, array_map($this->sanitizeCell(...), $row));
        }

        rewind($handle);
        $content = stream_get_contents($handle) ?: '';
        fclose($handle);

        return $content;
    }
}
