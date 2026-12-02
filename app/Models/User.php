<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'code',
    'name',
    'email',
    'role',
    'role_id',
    'department_id',
    'phone',
    'avatar_path',
    'is_active',
    'must_change_password',
    'locked_reason',
    'locked_at',
    'password',
    'two_factor_secret',
    'two_factor_recovery_codes',
    'two_factor_confirmed_at',
    'last_login_at',
    'last_login_ip',
])]
#[Hidden([
    'password',
    'remember_token',
    'two_factor_secret',
    'two_factor_recovery_codes',
])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'locked_at' => 'datetime',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
            'last_login_at' => 'datetime',
        ];
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function roleModel(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function setting(): HasOne
    {
        return $this->hasOne(UserSetting::class);
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->two_factor_secret !== null && $this->two_factor_confirmed_at !== null;
    }

    public function isSuperAdmin(): bool
    {
        if ($this->role_id !== null) {
            return (bool) ($this->roleModel?->is_super_admin ?? false);
        }

        return $this->role === 'Admin';
    }

    public function isAdmin(): bool
    {
        return $this->isSuperAdmin();
    }

    public function hasPermission(string $permissionCode): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if ($this->role_id === null || $this->roleModel === null) {
            return false;
        }

        return in_array($permissionCode, $this->roleModel->cachedPermissionCodes(), true);
    }

    /**
     * @param  list<string>  $permissionCodes
     */
    public function hasAnyPermission(array $permissionCodes): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        foreach ($permissionCodes as $code) {
            if ($this->hasPermission($code)) {
                return true;
            }
        }

        return false;
    }

    public function dataScope(): string
    {
        if ($this->isSuperAdmin()) {
            return Role::SCOPE_ALL;
        }

        return $this->roleModel?->data_scope ?? Role::SCOPE_OWN;
    }

    public function canExportData(): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return (bool) ($this->roleModel?->can_export_data ?? false)
            && $this->hasPermission('data.export');
    }

    public function shouldMaskContactInfo(): bool
    {
        if ($this->isSuperAdmin()) {
            return false;
        }

        return (bool) ($this->roleModel?->mask_contact_info ?? false);
    }
}
