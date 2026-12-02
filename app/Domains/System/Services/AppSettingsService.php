<?php

namespace App\Domains\System\Services;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AppSettingsService
{
    public function __construct(private readonly AuditLoggerService $auditLogger) {}

    /**
     * @return array<string, mixed>
     */
    public function getGroup(string $group, bool $maskEncrypted = true): array
    {
        $items = Setting::query()
            ->where('group', $group)
            ->get();

        $result = [];

        foreach ($items as $item) {
            if ($item->is_encrypted) {
                $result[$item->key] = $maskEncrypted
                    ? ($item->value !== null && $item->value !== '' ? '********' : '')
                    : ($item->value ? Crypt::decryptString($item->value) : '');

                continue;
            }

            $result[$item->key] = $this->castValue($item->value, $item->value_type);
        }

        return $result;
    }

    public function get(string $group, string $key, mixed $default = null): mixed
    {
        $item = Setting::query()
            ->where('group', $group)
            ->where('key', $key)
            ->first();

        if ($item === null) {
            return $default;
        }

        if ($item->is_encrypted) {
            return $item->value ? Crypt::decryptString($item->value) : $default;
        }

        return $this->castValue($item->value, $item->value_type);
    }

    /**
     * @param  array<string, mixed>  $values
     * @param  list<string>  $encryptedKeys
     */
    public function updateGroup(
        string $group,
        array $values,
        ?User $actor = null,
        array $encryptedKeys = [],
    ): void {
        $correlationId = (string) Str::uuid();

        DB::transaction(function () use ($group, $values, $actor, $encryptedKeys, $correlationId): void {
            foreach ($values as $key => $rawValue) {
                $isEncrypted = in_array($key, $encryptedKeys, true);

                if ($isEncrypted && ($rawValue === '********' || $rawValue === null || $rawValue === '')) {
                    continue;
                }

                $existing = Setting::query()
                    ->where('group', $group)
                    ->where('key', $key)
                    ->lockForUpdate()
                    ->first();

                $valueType = $existing?->value_type ?? $this->detectType($rawValue);
                $storedValue = $isEncrypted
                    ? Crypt::encryptString((string) $rawValue)
                    : $this->serializeValue($rawValue, $valueType);

                $oldValues = $existing ? [
                    'group' => $group,
                    'key' => $key,
                    'value' => $isEncrypted ? '[REDACTED]' : $existing->value,
                    'version' => $existing->version,
                ] : null;

                if ($existing !== null) {
                    if ($existing->value === $storedValue) {
                        continue;
                    }

                    $existing->update([
                        'value' => $storedValue,
                        'is_encrypted' => $isEncrypted,
                        'version' => $existing->version + 1,
                        'updated_by' => $actor?->id,
                    ]);

                    $setting = $existing;
                } else {
                    $setting = Setting::query()->create([
                        'group' => $group,
                        'key' => $key,
                        'value' => $storedValue,
                        'value_type' => $valueType,
                        'is_encrypted' => $isEncrypted,
                        'version' => 1,
                        'updated_by' => $actor?->id,
                    ]);
                }

                $this->auditLogger->log(
                    action: 'settings.updated',
                    entity: $setting,
                    oldValues: $oldValues,
                    newValues: [
                        'group' => $group,
                        'key' => $key,
                        'value' => $isEncrypted ? '[REDACTED]' : $storedValue,
                        'version' => $setting->version,
                    ],
                    correlationId: $correlationId,
                    actor: $actor,
                );
            }
        });
    }

    private function castValue(?string $value, string $type): mixed
    {
        if ($value === null) {
            return null;
        }

        return match ($type) {
            'boolean' => $value === '1' || strtolower($value) === 'true',
            'integer' => (int) $value,
            'json' => json_decode($value, true),
            default => $value,
        };
    }

    private function serializeValue(mixed $value, string $type): ?string
    {
        if ($value === null) {
            return null;
        }

        return match ($type) {
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN) ? '1' : '0',
            'json' => json_encode($value, JSON_UNESCAPED_UNICODE),
            default => (string) $value,
        };
    }

    private function detectType(mixed $value): string
    {
        if (is_bool($value)) {
            return 'boolean';
        }

        if (is_int($value)) {
            return 'integer';
        }

        if (is_array($value)) {
            return 'json';
        }

        return 'string';
    }
}
