<?php

namespace App\Domains\CrmCore\Actions;

use App\Domains\System\Services\AuditLoggerService;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\CustomerMerge;
use App\Models\LeadConversion;
use App\Models\Note;
use App\Models\User;
use App\Support\AppFormatter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MergeCustomersAction
{
    public function __construct(private readonly AuditLoggerService $auditLogger) {}

    /**
     * @param  list<int>  $secondaryIds
     * @param  array<string, mixed>  $fieldChoices
     */
    public function execute(
        Customer $master,
        array $secondaryIds,
        array $fieldChoices,
        User $actor,
        ?string $notes = null,
    ): CustomerMerge {
        $secondaryIds = array_values(array_unique(array_filter(
            array_map('intval', $secondaryIds),
            fn (int $id): bool => $id > 0 && $id !== $master->id
        )));

        if ($secondaryIds === []) {
            throw ValidationException::withMessages([
                'secondary_ids' => 'Phải chọn ít nhất 1 bản ghi phụ để gộp vào khách hàng chính.',
            ]);
        }

        $correlationId = (string) Str::uuid();

        return DB::transaction(function () use ($master, $secondaryIds, $fieldChoices, $actor, $notes, $correlationId): CustomerMerge {
            /** @var Customer $lockedMaster */
            $lockedMaster = Customer::query()
                ->whereKey($master->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedMaster->merged_into_id !== null) {
                throw ValidationException::withMessages([
                    'master_id' => 'Bản ghi chính đã bị gộp vào một khách hàng khác trước đó.',
                ]);
            }

            $secondaries = Customer::query()
                ->whereIn('id', $secondaryIds)
                ->whereNull('merged_into_id')
                ->lockForUpdate()
                ->get();

            if ($secondaries->count() !== count($secondaryIds)) {
                throw ValidationException::withMessages([
                    'secondary_ids' => 'Một hoặc nhiều bản ghi phụ không tồn tại hoặc đã được gộp trước đó.',
                ]);
            }

            $oldMasterValues = $lockedMaster->only(['name', 'short_name', 'tax_code', 'phone', 'email', 'website', 'industry']);

            $allowedFields = ['name', 'short_name', 'tax_code', 'representative_name', 'phone', 'email', 'website', 'industry', 'company_size', 'payment_terms'];
            $updates = [];
            foreach ($allowedFields as $field) {
                if (array_key_exists($field, $fieldChoices)) {
                    $updates[$field] = $fieldChoices[$field];
                }
            }

            if ($updates !== []) {
                $newName = (string) ($updates['name'] ?? $lockedMaster->name);
                $newTax = $updates['tax_code'] ?? $lockedMaster->tax_code;
                $newPhone = $updates['phone'] ?? $lockedMaster->phone;
                $newEmail = $updates['email'] ?? $lockedMaster->email;

                $updates['normalized_phone'] = AppFormatter::normalizePhone($newPhone);
                $updates['normalized_email'] = AppFormatter::normalizeEmail($newEmail);
                $updates['search_text_ascii'] = AppFormatter::toAsciiSearchText(
                    implode(' ', array_filter([$lockedMaster->code, $newName, $newTax, $newPhone, $newEmail]))
                );
                $updates['updated_by'] = $actor->id;
                $updates['version'] = $lockedMaster->version + 1;

                $lockedMaster->update($updates);
            }

            foreach ($secondaries as $secondary) {
                // Chuyển địa chỉ về khách hàng chính (bỏ default nếu master đã có default)
                $masterHasDefaultAddress = $lockedMaster->addresses()->where('is_default', true)->exists();
                CustomerAddress::query()
                    ->where('customer_id', $secondary->id)
                    ->update([
                        'customer_id' => $lockedMaster->id,
                        'is_default' => $masterHasDefaultAddress ? false : DB::raw('is_default'),
                    ]);

                // Chuyển liên hệ không trùng
                foreach ($secondary->contacts as $contact) {
                    $lockedMaster->contacts()->syncWithoutDetaching([
                        $contact->id => [
                            'is_primary' => false,
                            'is_representative' => (bool) $contact->pivot->is_representative,
                            'is_invoice_recipient' => (bool) $contact->pivot->is_invoice_recipient,
                            'is_delivery_recipient' => (bool) $contact->pivot->is_delivery_recipient,
                            'employment_status' => $contact->pivot->employment_status ?? 'active',
                        ],
                    ]);
                }

                // Chuyển ghi chú & tags & lịch sử chuyển đổi
                Note::query()
                    ->where('notable_type', Customer::class)
                    ->where('notable_id', $secondary->id)
                    ->update(['notable_id' => $lockedMaster->id]);

                if ($secondary->tags()->exists()) {
                    $lockedMaster->tags()->syncWithoutDetaching($secondary->tags->pluck('id')->all());
                }

                LeadConversion::query()
                    ->where('target_customer_id', $secondary->id)
                    ->update(['target_customer_id' => $lockedMaster->id]);

                $secondary->update([
                    'merged_into_id' => $lockedMaster->id,
                    'status' => 'inactive',
                    'updated_by' => $actor->id,
                    'version' => $secondary->version + 1,
                ]);
            }

            $mergeRecord = CustomerMerge::query()->create([
                'entity_type' => 'customer',
                'master_id' => $lockedMaster->id,
                'merged_ids_json' => $secondaryIds,
                'field_choices_json' => $fieldChoices,
                'merged_by' => $actor->id,
                'merged_at' => now(),
                'notes' => $notes,
            ]);

            $this->auditLogger->log(
                action: 'customer.merged',
                entity: $lockedMaster,
                oldValues: $oldMasterValues,
                newValues: [
                    'master_id' => $lockedMaster->id,
                    'merged_ids' => $secondaryIds,
                ],
                reason: $notes,
                correlationId: $correlationId,
                actor: $actor,
            );

            return $mergeRecord;
        });
    }
}
