<?php

namespace App\Domains\CrmCore\Services;

use App\Models\Contact;
use App\Models\Customer;
use App\Models\Lead;
use App\Support\AppFormatter;

class DuplicateDetectionService
{
    /**
     * @return array{definite: list<array<string, mixed>>, suspected: list<array<string, mixed>>}
     */
    public function checkCustomer(
        ?string $name,
        ?string $taxCode,
        ?string $phone,
        ?string $email,
        ?int $excludeId = null,
    ): array {
        $normalizedPhone = AppFormatter::normalizePhone($phone);
        $normalizedEmail = AppFormatter::normalizeEmail($email);
        $cleanTax = $taxCode ? trim($taxCode) : null;
        $asciiName = AppFormatter::toAsciiSearchText($name);

        $definite = [];
        $definiteIds = [];

        if ($cleanTax || $normalizedPhone || $normalizedEmail) {
            $matches = Customer::query()
                ->whereNull('merged_into_id')
                ->when($excludeId !== null, fn ($q) => $q->where('id', '!=', $excludeId))
                ->where(function ($q) use ($cleanTax, $normalizedPhone, $normalizedEmail): void {
                    if ($cleanTax) {
                        $q->orWhere('tax_code', $cleanTax);
                    }
                    if ($normalizedPhone) {
                        $q->orWhere('normalized_phone', $normalizedPhone);
                    }
                    if ($normalizedEmail) {
                        $q->orWhere('normalized_email', $normalizedEmail);
                    }
                })
                ->limit(10)
                ->get();

            foreach ($matches as $customer) {
                $reasons = [];
                if ($cleanTax && $customer->tax_code === $cleanTax) {
                    $reasons[] = 'Mã số thuế';
                }
                if ($normalizedPhone && $customer->normalized_phone === $normalizedPhone) {
                    $reasons[] = 'Số điện thoại';
                }
                if ($normalizedEmail && $customer->normalized_email === $normalizedEmail) {
                    $reasons[] = 'Email';
                }

                $definite[] = [
                    'id' => $customer->id,
                    'code' => $customer->code,
                    'name' => $customer->name,
                    'phone' => $customer->phone,
                    'email' => $customer->email,
                    'tax_code' => $customer->tax_code,
                    'reasons' => $reasons,
                    'url' => route('customers.show', $customer),
                ];
                $definiteIds[] = $customer->id;
            }
        }

        $suspected = [];
        if (mb_strlen($asciiName) >= 4) {
            $nameMatches = Customer::query()
                ->whereNull('merged_into_id')
                ->when($excludeId !== null, fn ($q) => $q->where('id', '!=', $excludeId))
                ->when($definiteIds !== [], fn ($q) => $q->whereNotIn('id', $definiteIds))
                ->where('search_text_ascii', 'like', '%'.addcslashes($asciiName, '%_\\').'%')
                ->limit(5)
                ->get();

            foreach ($nameMatches as $customer) {
                $suspected[] = [
                    'id' => $customer->id,
                    'code' => $customer->code,
                    'name' => $customer->name,
                    'phone' => $customer->phone,
                    'email' => $customer->email,
                    'tax_code' => $customer->tax_code,
                    'reasons' => ['Tên tương đồng'],
                    'url' => route('customers.show', $customer),
                ];
            }
        }

        return [
            'definite' => $definite,
            'suspected' => $suspected,
        ];
    }

    /**
     * @return array{definite: list<array<string, mixed>>, suspected: list<array<string, mixed>>}
     */
    public function checkLead(
        ?string $fullName,
        ?string $phone,
        ?string $email,
        ?int $excludeId = null,
    ): array {
        $normalizedPhone = AppFormatter::normalizePhone($phone);
        $normalizedEmail = AppFormatter::normalizeEmail($email);
        $asciiName = AppFormatter::toAsciiSearchText($fullName);

        $definite = [];
        $definiteIds = [];

        if ($normalizedPhone || $normalizedEmail) {
            $matches = Lead::query()
                ->when($excludeId !== null, fn ($q) => $q->where('id', '!=', $excludeId))
                ->where(function ($q) use ($normalizedPhone, $normalizedEmail): void {
                    if ($normalizedPhone) {
                        $q->orWhere('normalized_phone', $normalizedPhone);
                    }
                    if ($normalizedEmail) {
                        $q->orWhere('normalized_email', $normalizedEmail);
                    }
                })
                ->limit(10)
                ->get();

            foreach ($matches as $lead) {
                $reasons = [];
                if ($normalizedPhone && $lead->normalized_phone === $normalizedPhone) {
                    $reasons[] = 'Số điện thoại';
                }
                if ($normalizedEmail && $lead->normalized_email === $normalizedEmail) {
                    $reasons[] = 'Email';
                }

                $definite[] = [
                    'id' => $lead->id,
                    'code' => $lead->code,
                    'name' => $lead->full_name,
                    'phone' => $lead->phone,
                    'email' => $lead->email,
                    'status' => $lead->status,
                    'reasons' => $reasons,
                    'url' => route('leads.show', $lead),
                ];
                $definiteIds[] = $lead->id;
            }
        }

        $suspected = [];
        if (mb_strlen($asciiName) >= 4) {
            $nameMatches = Lead::query()
                ->when($excludeId !== null, fn ($q) => $q->where('id', '!=', $excludeId))
                ->when($definiteIds !== [], fn ($q) => $q->whereNotIn('id', $definiteIds))
                ->where('search_text_ascii', 'like', '%'.addcslashes($asciiName, '%_\\').'%')
                ->limit(5)
                ->get();

            foreach ($nameMatches as $lead) {
                $suspected[] = [
                    'id' => $lead->id,
                    'code' => $lead->code,
                    'name' => $lead->full_name,
                    'phone' => $lead->phone,
                    'email' => $lead->email,
                    'status' => $lead->status,
                    'reasons' => ['Họ tên tương đồng'],
                    'url' => route('leads.show', $lead),
                ];
            }
        }

        return [
            'definite' => $definite,
            'suspected' => $suspected,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function findMatchingContacts(?string $phone, ?string $email): array
    {
        $normalizedPhone = AppFormatter::normalizePhone($phone);
        $normalizedEmail = AppFormatter::normalizeEmail($email);

        if (! $normalizedPhone && ! $normalizedEmail) {
            return [];
        }

        return Contact::query()
            ->where(function ($q) use ($normalizedPhone, $normalizedEmail): void {
                if ($normalizedPhone) {
                    $q->orWhere('normalized_phone', $normalizedPhone);
                }
                if ($normalizedEmail) {
                    $q->orWhere('normalized_work_email', $normalizedEmail)
                        ->orWhere('normalized_personal_email', $normalizedEmail);
                }
            })
            ->limit(10)
            ->get()
            ->map(fn (Contact $c): array => [
                'id' => $c->id,
                'code' => $c->code,
                'name' => $c->full_name,
                'phone' => $c->phone,
                'email' => $c->work_email ?? $c->personal_email,
            ])
            ->all();
    }
}
