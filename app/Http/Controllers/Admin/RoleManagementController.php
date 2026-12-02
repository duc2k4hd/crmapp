<?php

namespace App\Http\Controllers\Admin;

use App\Domains\System\Services\AuditLoggerService;
use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoleManagementController extends Controller
{
    public function __construct(private readonly AuditLoggerService $auditLogger) {}

    public function index(): View
    {
        $roles = Role::query()
            ->with(['permissions:id,code'])
            ->withCount('users')
            ->orderByDesc('is_super_admin')
            ->orderBy('id')
            ->get();

        $permissionGroups = Permission::query()
            ->orderBy('id')
            ->get()
            ->groupBy('module');

        return view('admin.roles.index', [
            'pageTitle' => 'Vai Trò & Phân Quyền Chi Tiết | CRM App',
            'roles' => $roles,
            'permissionGroups' => $permissionGroups,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:60', 'alpha_dash', 'unique:roles,code'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'data_scope' => ['required', Rule::in([Role::SCOPE_ALL, Role::SCOPE_DEPARTMENT, Role::SCOPE_OWN])],
            'can_export_data' => ['nullable', 'boolean'],
            'mask_contact_info' => ['nullable', 'boolean'],
            'permission_ids' => ['nullable', 'array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ]);

        $role = Role::query()->create([
            'code' => strtolower(trim($validated['code'])),
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'data_scope' => $validated['data_scope'],
            'is_super_admin' => false,
            'is_system' => false,
            'can_export_data' => (bool) ($validated['can_export_data'] ?? false),
            'mask_contact_info' => (bool) ($validated['mask_contact_info'] ?? false),
        ]);

        $role->permissions()->sync($validated['permission_ids'] ?? []);
        Role::flushPermissionCache($role->id);

        $this->auditLogger->log(
            action: 'admin.role.created',
            entity: $role,
            oldValues: null,
            newValues: [
                'code' => $role->code,
                'data_scope' => $role->data_scope,
                'can_export_data' => $role->can_export_data,
                'mask_contact_info' => $role->mask_contact_info,
                'permissions_count' => count($validated['permission_ids'] ?? []),
            ],
            actor: $request->user(),
            request: $request,
        );

        return back()->with('status', "Đã tạo vai trò mới: {$role->name}.");
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        if ($role->is_super_admin) {
            return back()->withErrors(['role' => 'Vai trò Toàn Quyền (Super Admin) mặc định sở hữu toàn bộ quyền hạn và không thể giới hạn.']);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'data_scope' => ['required', Rule::in([Role::SCOPE_ALL, Role::SCOPE_DEPARTMENT, Role::SCOPE_OWN])],
            'can_export_data' => ['nullable', 'boolean'],
            'mask_contact_info' => ['nullable', 'boolean'],
            'permission_ids' => ['nullable', 'array'],
            'permission_ids.*' => ['integer', 'exists:permissions,id'],
        ]);

        $old = [
            'data_scope' => $role->data_scope,
            'can_export_data' => $role->can_export_data,
            'mask_contact_info' => $role->mask_contact_info,
        ];

        $role->update([
            'name' => trim($validated['name']),
            'description' => $validated['description'] ?? null,
            'data_scope' => $validated['data_scope'],
            'can_export_data' => (bool) ($validated['can_export_data'] ?? false),
            'mask_contact_info' => (bool) ($validated['mask_contact_info'] ?? false),
        ]);

        $role->permissions()->sync($validated['permission_ids'] ?? []);
        Role::flushPermissionCache($role->id);

        $this->auditLogger->log(
            action: 'admin.role.updated',
            entity: $role,
            oldValues: $old,
            newValues: [
                'data_scope' => $role->data_scope,
                'can_export_data' => $role->can_export_data,
                'mask_contact_info' => $role->mask_contact_info,
                'permissions_count' => count($validated['permission_ids'] ?? []),
            ],
            actor: $request->user(),
            request: $request,
        );

        return back()->with('status', "Đã cập nhật ma trận phân quyền cho vai trò {$role->name} (có hiệu lực ngay lập tức).");
    }
}
