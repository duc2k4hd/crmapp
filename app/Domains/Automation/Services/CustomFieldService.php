<?php

namespace App\Domains\Automation\Services;

use App\Models\CustomField;
use App\Models\CustomFieldValue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class CustomFieldService
{
    /** @var list<string> */
    private const RESERVED_FINANCIAL_KEYS = [
        'grand_total', 'subtotal', 'tax_total', 'discount_total', 'paid_amount', 'remaining_amount', 'unit_price',
    ];

    /**
     * @param  array<string, mixed>  $data
     */
    public function defineField(array $data): CustomField
    {
        $key = strtolower(preg_replace('/[^a-zA-Z0-9_]+/', '_', trim((string) $data['field_key'])) ?: '');
        if ($key === '' || in_array($key, self::RESERVED_FINANCIAL_KEYS, true)) {
            throw ValidationException::withMessages([
                'field_key' => 'Mã trường tùy chỉnh không hợp lệ hoặc trùng với trường tài chính lõi được bảo vệ.',
            ]);
        }

        return CustomField::query()->create([
            'module' => (string) $data['module'],
            'field_key' => $key,
            'label' => trim((string) $data['label']),
            'field_type' => (string) ($data['field_type'] ?? 'text'),
            'options_json' => $data['options_json'] ?? null,
            'is_required' => ! empty($data['is_required']),
            'is_active' => true,
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
    }

    /**
     * @param  array<string, mixed>  $valuesByFieldKey
     */
    public function saveValues(string $module, Model $entity, array $valuesByFieldKey): void
    {
        $fields = CustomField::query()->where('module', $module)->where('is_active', true)->get()->keyBy('field_key');

        foreach ($fields as $key => $field) {
            $raw = $valuesByFieldKey[$key] ?? null;

            if ($field->is_required && ($raw === null || trim((string) $raw) === '')) {
                throw ValidationException::withMessages([
                    "custom_fields.{$key}" => "Trường tùy chỉnh '{$field->label}' là bắt buộc.",
                ]);
            }

            if ($raw !== null && trim((string) $raw) !== '' && $field->field_type === 'number' && ! is_numeric($raw)) {
                throw ValidationException::withMessages([
                    "custom_fields.{$key}" => "Trường '{$field->label}' phải là giá trị số hợp lệ.",
                ]);
            }

            CustomFieldValue::query()->updateOrCreate(
                [
                    'custom_field_id' => $field->id,
                    'entity_type' => $entity::class,
                    'entity_id' => $entity->getKey(),
                ],
                [
                    'value_text' => $raw !== null ? (string) $raw : null,
                ]
            );
        }
    }

    /**
     * @return array<string, string|null>
     */
    public function getValues(Model $entity): array
    {
        return CustomFieldValue::query()
            ->with('field')
            ->where('entity_type', $entity::class)
            ->where('entity_id', $entity->getKey())
            ->get()
            ->mapWithKeys(fn (CustomFieldValue $v): array => [$v->field->field_key => $v->value_text])
            ->all();
    }
}
