<?php

namespace App\Http\Middleware;

use App\Models\AuditLog;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureHasPermission
{
    public function handle(Request $request, Closure $next, string $permissions): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user === null) {
            abort(401);
        }

        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        $required = array_values(array_filter(array_map('trim', explode('|', $permissions))));

        $allowed = false;
        foreach ($required as $code) {
            if ($code === 'super_admin') {
                continue;
            }

            if ($code === 'data.export') {
                if ($user->canExportData()) {
                    $allowed = true;
                    break;
                }

                continue;
            }

            if ($user->hasPermission($code)) {
                $allowed = true;
                break;
            }
        }

        if (! $allowed) {
            AuditLog::query()->create([
                'actor_type' => User::class,
                'actor_id' => $user->id,
                'action' => 'security.access_denied',
                'entity_type' => User::class,
                'entity_id' => $user->id,
                'new_values' => [
                    'required_permissions' => $required,
                    'url' => $request->fullUrl(),
                    'method' => $request->method(),
                    'role' => $user->roleModel?->code ?? $user->role,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'source' => 'security_guard',
                'created_at' => now(),
            ]);

            abort(403, 'Tài khoản của bạn không được cấp quyền thực hiện chức năng này.');
        }

        return $next($request);
    }
}
