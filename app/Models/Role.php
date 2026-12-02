<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Cache;

#[Fillable([
    'code',
    'name',
    'description',
    'data_scope',
    'is_super_admin',
    'is_system',
    'can_export_data',
    'mask_contact_info',
])]
class Role extends Model
{
    public const SCOPE_ALL = 'all';

    public const SCOPE_DEPARTMENT = 'department';

    public const SCOPE_OWN = 'own';

    protected function casts(): array
    {
        return [
            'is_super_admin' => 'boolean',
            'is_system' => 'boolean',
            'can_export_data' => 'boolean',
            'mask_contact_info' => 'boolean',
        ];
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permissions');
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role_id');
    }

    public static function cacheKey(int $roleId): string
    {
        return 'crm.rbac.role_permissions.'.$roleId;
    }

    public static function flushPermissionCache(int $roleId): void
    {
        Cache::forget(self::cacheKey($roleId));
    }

    /**
     * @return list<string>
     */
    public function cachedPermissionCodes(): array
    {
        if ($this->is_super_admin) {
            return ['*'];
        }

        return Cache::remember(
            self::cacheKey($this->id),
            300,
            fn (): array => $this->permissions()->pluck('code')->all()
        );
    }
}
