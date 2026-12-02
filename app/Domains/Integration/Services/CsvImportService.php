<?php

namespace App\Domains\Integration\Services;

use App\Domains\System\Services\NumberSequenceGenerator;
use App\Models\Customer;
use App\Models\ImportBatch;
use App\Models\User;
use App\Support\AppFormatter;
use Illuminate\Support\Str;

class CsvImportService
{
    public function __construct(
        private readonly NumberSequenceGenerator $sequenceGenerator,
    ) {}

    /**
     * Import Customers from CSV text (columns: name, phone, email, tax_code).
     * Skips duplicate normalized phone/email/tax_code cleanly and logs batch statistics.
     */
    public function importCustomersCsv(string $csvContent, string $filename, User $actor): ImportBatch
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($csvContent)) ?: [];
        $total = 0;
        $imported = 0;
        $skipped = 0;
        $errors = [];

        foreach ($lines as $idx => $line) {
            if ($idx === 0 && str_contains(mb_strtolower($line), 'name')) {
                continue; // Bỏ qua dòng tiêu đề
            }

            $cols = str_getcsv($line);
            $name = trim((string) ($cols[0] ?? ''));
            if ($name === '') {
                continue;
            }

            $total++;
            $phone = trim((string) ($cols[1] ?? '')) ?: null;
            $email = trim((string) ($cols[2] ?? '')) ?: null;
            $taxCode = trim((string) ($cols[3] ?? '')) ?: null;

            $normPhone = AppFormatter::normalizePhone($phone);
            $normEmail = AppFormatter::normalizeEmail($email);

            $duplicate = Customer::query()
                ->whereNull('merged_into_id')
                ->where(function ($q) use ($normPhone, $normEmail, $taxCode): void {
                    if ($taxCode) {
                        $q->orWhere('tax_code', $taxCode);
                    }
                    if ($normPhone) {
                        $q->orWhere('normalized_phone', $normPhone);
                    }
                    if ($normEmail) {
                        $q->orWhere('normalized_email', $normEmail);
                    }
                })
                ->exists();

            if ($duplicate) {
                $skipped++;
                $errors[] = 'Dòng '.($idx + 1).": Trùng định danh ({$name}).";

                continue;
            }

            $code = $this->sequenceGenerator->next('customer');
            Customer::query()->create([
                'code' => $code,
                'entity_kind' => $taxCode ? 'organization' : 'individual',
                'name' => $name,
                'phone' => $phone,
                'normalized_phone' => $normPhone,
                'email' => $email,
                'normalized_email' => $normEmail,
                'tax_code' => $taxCode,
                'status' => 'active',
                'owner_id' => $actor->id,
                'created_by' => $actor->id,
                'search_text_ascii' => AppFormatter::toAsciiSearchText("{$code} {$name} {$phone} {$email} {$taxCode}"),
            ]);
            $imported++;
        }

        return ImportBatch::query()->create([
            'code' => 'IMP-'.now(config('crm.business_timezone'))->format('Ymd').'-'.strtoupper(Str::random(5)),
            'module' => 'customer',
            'filename' => $filename,
            'total_rows' => $total,
            'imported_rows' => $imported,
            'skipped_rows' => $skipped,
            'errors_json' => $errors,
            'status' => 'completed',
            'created_by' => $actor->id,
        ]);
    }
}
