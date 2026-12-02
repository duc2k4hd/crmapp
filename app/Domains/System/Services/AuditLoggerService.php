<?php

namespace App\Domains\System\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class AuditLoggerService
{
    /**
     * @var list<string>
     */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'secret',
        'token',
        'api_key',
        'api_secret',
        'smtp_password',
        'credentials',
        'otp',
    ];

    /**
     * @param  array<string, mixed>|null  $oldValues
     * @param  array<string, mixed>|null  $newValues
     */
    public function log(
        string $action,
        ?Model $entity = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $reason = null,
        ?string $correlationId = null,
        string $source = 'web',
        ?User $actor = null,
        ?Request $request = null,
    ): AuditLog {
        $resolvedActor = $actor ?? Auth::user();
        $resolvedRequest = $request ?? (app()->bound('request') ? request() : null);

        return AuditLog::query()->create([
            'actor_type' => $resolvedActor ? $resolvedActor::class : null,
            'actor_id' => $resolvedActor?->getKey(),
            'action' => $action,
            'entity_type' => $entity ? $entity::class : null,
            'entity_id' => $entity?->getKey(),
            'old_values' => $oldValues !== null ? $this->redact($oldValues) : null,
            'new_values' => $newValues !== null ? $this->redact($newValues) : null,
            'reason' => $reason,
            'correlation_id' => $correlationId ?? (string) Str::uuid(),
            'source' => $source,
            'ip_address' => $resolvedRequest?->ip(),
            'user_agent' => $resolvedRequest?->userAgent() ? Str::limit((string) $resolvedRequest->userAgent(), 500) : null,
            'created_at' => now(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    public function redact(array $values): array
    {
        $sanitized = [];

        foreach ($values as $key => $value) {
            $normalizedKey = mb_strtolower((string) $key);

            if ($this->isSensitiveKey($normalizedKey)) {
                $sanitized[$key] = '[REDACTED]';

                continue;
            }

            if (is_array($value)) {
                $sanitized[$key] = $this->redact($value);

                continue;
            }

            $sanitized[$key] = $value;
        }

        return $sanitized;
    }

    private function isSensitiveKey(string $key): bool
    {
        foreach (self::SENSITIVE_KEYS as $sensitive) {
            if ($key === $sensitive || str_contains($key, $sensitive)) {
                return true;
            }
        }

        return false;
    }
}
