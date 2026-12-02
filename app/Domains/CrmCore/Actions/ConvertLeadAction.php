<?php

namespace App\Domains\CrmCore\Actions;

use App\Domains\System\Services\AuditLoggerService;
use App\Domains\System\Services\NumberSequenceGenerator;
use App\Models\Contact;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\Lead;
use App\Models\LeadConversion;
use App\Models\Note;
use App\Models\User;
use App\Support\AppFormatter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ConvertLeadAction
{
    public function __construct(
        private readonly NumberSequenceGenerator $sequenceGenerator,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    /**
     * @param  array{
     *     conversion_mode: string,
     *     existing_customer_id?: int|null,
     *     customer_name?: string|null,
     *     entity_kind?: string|null,
     *     tax_code?: string|null,
     *     create_contact?: bool,
     *     existing_contact_id?: int|null,
     *     contact_full_name?: string|null,
     *     owner_id?: int|null
     * }  $payload
     */
    public function execute(Lead $lead, array $payload, User $actor): LeadConversion
    {
        $correlationId = (string) Str::uuid();

        return DB::transaction(function () use ($lead, $payload, $actor, $correlationId): LeadConversion {
            /** @var Lead $lockedLead */
            $lockedLead = Lead::query()
                ->whereKey($lead->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedLead->status === 'converted' || LeadConversion::query()->where('lead_id', $lockedLead->id)->exists()) {
                throw ValidationException::withMessages([
                    'lead' => 'Tiềm năng này đã được chuyển đổi trước đó, không thể chuyển đổi trùng.',
                ]);
            }

            $ownerId = $payload['owner_id'] ?? $lockedLead->owner_id ?? $actor->id;
            $mode = $payload['conversion_mode'];

            if ($mode === 'existing_customer') {
                $customerId = (int) ($payload['existing_customer_id'] ?? 0);
                /** @var Customer|null $customer */
                $customer = Customer::query()->whereNull('merged_into_id')->find($customerId);
                if ($customer === null) {
                    throw ValidationException::withMessages([
                        'existing_customer_id' => 'Khách hàng đích được chọn không tồn tại.',
                    ]);
                }
            } else {
                $entityKind = $payload['entity_kind'] ?? $lockedLead->entity_type ?? 'individual';
                $customerName = trim((string) ($payload['customer_name'] ?? ''));
                if ($customerName === '') {
                    $customerName = $entityKind === 'organization' && $lockedLead->company_name
                        ? $lockedLead->company_name
                        : $lockedLead->full_name;
                }

                $customer = Customer::query()->create([
                    'code' => $this->sequenceGenerator->next('customer'),
                    'name' => $customerName,
                    'entity_kind' => $entityKind,
                    'tax_code' => $payload['tax_code'] ?? null,
                    'representative_name' => $entityKind === 'organization' ? $lockedLead->full_name : null,
                    'phone' => $lockedLead->phone,
                    'normalized_phone' => AppFormatter::normalizePhone($lockedLead->phone),
                    'email' => $lockedLead->email,
                    'normalized_email' => AppFormatter::normalizeEmail($lockedLead->email),
                    'website' => $lockedLead->website,
                    'industry' => $lockedLead->industry,
                    'company_size' => $lockedLead->company_size,
                    'source_id' => $lockedLead->source_id,
                    'source_lead_id' => $lockedLead->id,
                    'owner_id' => $ownerId,
                    'assigned_to' => $ownerId,
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                    'department_id' => $actor->department_id,
                    'became_customer_at' => now(config('crm.business_timezone'))->toDateString(),
                    'status' => 'new',
                    'notes' => $lockedLead->notes,
                    'search_text_ascii' => AppFormatter::toAsciiSearchText(
                        implode(' ', array_filter([$customerName, $payload['tax_code'] ?? null, $lockedLead->phone, $lockedLead->email]))
                    ),
                ]);

                if ($lockedLead->address) {
                    CustomerAddress::query()->create([
                        'customer_id' => $customer->id,
                        'address_type' => 'headquarters',
                        'label' => 'Địa chỉ chính',
                        'address_line' => $lockedLead->address,
                        'is_default' => true,
                    ]);
                }
            }

            $contact = null;
            $shouldCreateContact = (bool) ($payload['create_contact'] ?? ($customer->entity_kind === 'organization'));

            if (! empty($payload['existing_contact_id'])) {
                $contact = Contact::query()->find((int) $payload['existing_contact_id']);
                if ($contact !== null) {
                    $customer->contacts()->syncWithoutDetaching([
                        $contact->id => [
                            'is_primary' => $customer->contacts()->count() === 0,
                            'employment_status' => 'active',
                        ],
                    ]);
                }
            } elseif ($shouldCreateContact) {
                $contactName = trim((string) ($payload['contact_full_name'] ?? $lockedLead->full_name));
                $contact = Contact::query()->create([
                    'code' => $this->sequenceGenerator->next('contact'),
                    'salutation' => $lockedLead->salutation,
                    'full_name' => $contactName,
                    'job_title' => $lockedLead->job_title,
                    'phone' => $lockedLead->phone,
                    'normalized_phone' => AppFormatter::normalizePhone($lockedLead->phone),
                    'work_email' => $lockedLead->email,
                    'normalized_work_email' => AppFormatter::normalizeEmail($lockedLead->email),
                    'address' => $lockedLead->address,
                    'owner_id' => $ownerId,
                    'assigned_to' => $ownerId,
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                    'department_id' => $actor->department_id,
                    'status' => 'active',
                    'search_text_ascii' => AppFormatter::toAsciiSearchText(
                        implode(' ', array_filter([$contactName, $lockedLead->phone, $lockedLead->email]))
                    ),
                ]);

                $customer->contacts()->attach($contact->id, [
                    'is_primary' => $customer->contacts()->count() === 0,
                    'is_representative' => true,
                    'employment_status' => 'active',
                ]);
            }

            // Gắn liên kết ghi chú và tags từ Lead sang Customer
            foreach ($lockedLead->noteEntries as $note) {
                Note::query()->create([
                    'notable_type' => Customer::class,
                    'notable_id' => $customer->id,
                    'content' => '[Từ Tiềm năng '.$lockedLead->code.'] '.$note->content,
                    'created_by' => $note->created_by ?? $actor->id,
                ]);
            }

            if ($lockedLead->tags()->exists()) {
                $customer->tags()->syncWithoutDetaching($lockedLead->tags->pluck('id')->all());
            }

            $conversion = LeadConversion::query()->create([
                'lead_id' => $lockedLead->id,
                'target_customer_id' => $customer->id,
                'target_contact_id' => $contact?->id,
                'conversion_mode' => $mode,
                'field_mapping_json' => [
                    'source_lead_code' => $lockedLead->code,
                    'source_id' => $lockedLead->source_id,
                    'customer_code' => $customer->code,
                    'contact_code' => $contact?->code,
                ],
                'converted_by' => $actor->id,
                'converted_at' => now(),
            ]);

            $oldStatus = $lockedLead->status;
            $lockedLead->update([
                'status' => 'converted',
                'converted_at' => now(),
                'updated_by' => $actor->id,
                'version' => $lockedLead->version + 1,
            ]);

            $this->auditLogger->log(
                action: 'lead.converted',
                entity: $lockedLead,
                oldValues: ['status' => $oldStatus],
                newValues: [
                    'status' => 'converted',
                    'customer_id' => $customer->id,
                    'contact_id' => $contact?->id,
                ],
                correlationId: $correlationId,
                actor: $actor,
            );

            return $conversion;
        });
    }
}
