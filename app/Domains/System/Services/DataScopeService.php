<?php

namespace App\Domains\System\Services;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Request;

class DataScopeService
{
    /**
     * Lọc truy vấn Eloquent theo phạm vi dữ liệu (all / department / own) của nhân sự.
     */
    public function applyScope(
        Builder $query,
        User $user,
        string $ownerColumn = 'owner_id',
        ?string $departmentColumn = 'department_id',
        ?string $assignedColumn = null,
    ): Builder {
        $scope = $user->dataScope();

        if ($scope === Role::SCOPE_ALL) {
            return $query;
        }

        if ($scope === Role::SCOPE_DEPARTMENT && $user->department_id !== null) {
            $deptUserIds = User::query()
                ->where('department_id', $user->department_id)
                ->pluck('id')
                ->all();

            return $query->where(function (Builder $builder) use ($user, $ownerColumn, $departmentColumn, $assignedColumn, $deptUserIds): void {
                if ($departmentColumn !== null) {
                    $builder->where($departmentColumn, $user->department_id);
                }

                $builder->orWhereIn($ownerColumn, $deptUserIds);

                if ($assignedColumn !== null) {
                    $builder->orWhereIn($assignedColumn, $deptUserIds);
                }
            });
        }

        return $query->where(function (Builder $builder) use ($user, $ownerColumn, $assignedColumn): void {
            $builder->where($ownerColumn, $user->id);

            if ($assignedColumn !== null) {
                $builder->orWhere($assignedColumn, $user->id);
            }
        });
    }

    /**
     * Kiểm tra quyền truy cập trực tiếp 1 bản ghi (chống IDOR).
     * Nếu vi phạm, ghi nhận AuditLog cảnh báo bảo mật và chặn 403 Forbidden.
     */
    public function authorizeRecord(
        User $user,
        Model $record,
        string $ownerColumn = 'owner_id',
        ?string $departmentColumn = 'department_id',
        ?string $assignedColumn = null,
    ): void {
        if ($this->canAccessRecord($user, $record, $ownerColumn, $departmentColumn, $assignedColumn)) {
            return;
        }

        AuditLog::query()->create([
            'actor_type' => User::class,
            'actor_id' => $user->id,
            'action' => 'security.idor_blocked',
            'entity_type' => $record::class,
            'entity_id' => $record->getKey(),
            'new_values' => [
                'url' => Request::fullUrl(),
                'method' => Request::method(),
                'data_scope' => $user->dataScope(),
                'role' => $user->roleModel?->code ?? $user->role,
            ],
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'source' => 'security_guard',
            'created_at' => now(),
        ]);

        abort(403, 'Bạn không có quyền truy cập dữ liệu thuộc phạm vi quản lý của nhân sự khác.');
    }

    public function canAccessRecord(
        User $user,
        Model $record,
        string $ownerColumn = 'owner_id',
        ?string $departmentColumn = 'department_id',
        ?string $assignedColumn = null,
    ): bool {
        $scope = $user->dataScope();

        if ($scope === Role::SCOPE_ALL) {
            return true;
        }

        $ownerId = $record->getAttribute($ownerColumn);
        $assignedId = $assignedColumn !== null ? $record->getAttribute($assignedColumn) : null;

        if ((int) $ownerId === (int) $user->id || ($assignedId !== null && (int) $assignedId === (int) $user->id)) {
            return true;
        }

        if ($scope === Role::SCOPE_DEPARTMENT && $user->department_id !== null) {
            if ($departmentColumn !== null && (int) $record->getAttribute($departmentColumn) === (int) $user->department_id) {
                return true;
            }

            if ($ownerId !== null) {
                $ownerDeptId = User::query()->whereKey($ownerId)->value('department_id');
                if ($ownerDeptId !== null && (int) $ownerDeptId === (int) $user->department_id) {
                    return true;
                }
            }
        }

        return false;
    }

    public static function maskPhone(?string $phone, User $user): string
    {
        if ($phone === null || $phone === '') {
            return '—';
        }

        if (! $user->shouldMaskContactInfo()) {
            return $phone;
        }

        $len = mb_strlen($phone);
        if ($len <= 6) {
            return str_repeat('*', $len);
        }

        return mb_substr($phone, 0, 3).'***'.mb_substr($phone, -3);
    }

    public static function maskEmail(?string $email, User $user): string
    {
        if ($email === null || $email === '') {
            return '—';
        }

        if (! $user->shouldMaskContactInfo()) {
            return $email;
        }

        $parts = explode('@', $email, 2);
        if (count($parts) !== 2) {
            return '***';
        }

        $local = $parts[0];
        $prefix = mb_substr($local, 0, min(2, mb_strlen($local)));

        return $prefix.'***@'.$parts[1];
    }
}
