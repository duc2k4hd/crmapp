<?php

namespace App\Http\Controllers\Admin;

use App\Domains\System\Services\AuditLoggerService;
use App\Http\Controllers\Controller;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use App\Models\UserSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function __construct(private readonly AuditLoggerService $auditLogger) {}

    public function index(): View
    {
        $users = User::query()
            ->with(['department:id,code,name', 'roleModel:id,code,name,data_scope,is_super_admin,can_export_data,mask_contact_info'])
            ->orderByDesc('is_active')
            ->orderBy('id')
            ->get();

        $departments = Department::query()->orderBy('name')->get();
        $roles = Role::query()->orderByDesc('is_super_admin')->orderBy('id')->get();

        return view('admin.users.index', [
            'pageTitle' => 'Quản Lý Nhân Sự & Phòng Ban | CRM App',
            'users' => $users,
            'departments' => $departments,
            'roles' => $roles,
        ]);
    }

    public function storeDepartment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:departments,code'],
            'name' => ['required', 'string', 'max:150'],
            'parent_id' => ['nullable', 'exists:departments,id'],
        ]);

        $dept = Department::query()->create([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'parent_id' => $validated['parent_id'] ?? null,
            'is_active' => true,
        ]);

        $this->auditLogger->log(
            action: 'admin.department.created',
            entity: $dept,
            oldValues: null,
            newValues: $dept->toArray(),
            actor: $request->user(),
            request: $request,
        );

        return back()->with('status', 'Đã tạo phòng ban mới: '.$dept->name);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'department_id' => ['nullable', 'exists:departments,id'],
            'role_id' => ['required', 'exists:roles,id'],
            'password' => ['required', Password::min(8)->letters()->numbers()],
            'must_change_password' => ['nullable', 'boolean'],
        ]);

        $role = Role::query()->findOrFail($validated['role_id']);

        if ($role->is_super_admin && ! $request->user()->isSuperAdmin()) {
            abort(403, 'Chỉ tài khoản Toàn Quyền mới được cấp vai trò Toàn Quyền.');
        }

        $nextNumber = ((int) User::query()->max('id')) + 1;
        $code = 'NV-'.str_pad((string) $nextNumber, 6, '0', STR_PAD_LEFT);

        $newUser = User::query()->create([
            'code' => $code,
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'phone' => $validated['phone'] ?? null,
            'department_id' => $validated['department_id'] ?? null,
            'role_id' => $role->id,
            'role' => $role->is_super_admin ? 'Admin' : $role->name,
            'is_active' => true,
            'must_change_password' => (bool) ($validated['must_change_password'] ?? true),
            'email_verified_at' => now(),
            'password' => Hash::make($validated['password']),
        ]);

        UserSetting::query()->firstOrCreate(
            ['user_id' => $newUser->id],
            [
                'compact_mode' => false,
                'sidebar_collapsed' => false,
                'theme' => 'light',
                'default_page' => 'dashboard',
            ]
        );

        $this->auditLogger->log(
            action: 'admin.user.created',
            entity: $newUser,
            oldValues: null,
            newValues: ['code' => $newUser->code, 'email' => $newUser->email, 'role_code' => $role->code, 'department_id' => $newUser->department_id],
            actor: $request->user(),
            request: $request,
        );

        return back()->with('status', "Đã tạo tài khoản nhân sự {$newUser->name} ({$newUser->code}) với vai trò {$role->name}.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'department_id' => ['nullable', 'exists:departments,id'],
            'role_id' => ['required', 'exists:roles,id'],
        ]);

        $newRole = Role::query()->findOrFail($validated['role_id']);

        if ($user->isSuperAdmin() && ! $newRole->is_super_admin) {
            $activeSuperAdmins = User::query()
                ->where('is_active', true)
                ->whereHas('roleModel', fn ($q) => $q->where('is_super_admin', true))
                ->count();

            if ($activeSuperAdmins <= 1) {
                return back()->withErrors(['role_id' => 'Không thể hạ quyền tài khoản Toàn Quyền duy nhất còn hoạt động của hệ thống.']);
            }
        }

        $old = ['role_id' => $user->role_id, 'department_id' => $user->department_id];

        $user->forceFill([
            'department_id' => $validated['department_id'] ?? null,
            'role_id' => $newRole->id,
            'role' => $newRole->is_super_admin ? 'Admin' : $newRole->name,
        ])->save();

        $this->auditLogger->log(
            action: 'admin.user.updated',
            entity: $user,
            oldValues: $old,
            newValues: ['role_id' => $newRole->id, 'role_code' => $newRole->code, 'department_id' => $user->department_id],
            actor: $request->user(),
            request: $request,
        );

        return back()->with('status', "Đã cập nhật phòng ban & vai trò cho {$user->name}.");
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        if ($user->id === $actor->id) {
            return back()->withErrors(['user' => 'Không thể tự khóa tài khoản đang đăng nhập.']);
        }

        if ($user->isSuperAdmin() && $user->is_active) {
            return back()->withErrors(['user' => 'Không thể khóa tài khoản Toàn Quyền gốc của hệ thống.']);
        }

        $nextState = ! $user->is_active;
        $reason = trim((string) $request->input('locked_reason', ''));

        $user->forceFill([
            'is_active' => $nextState,
            'locked_at' => $nextState ? null : now(),
            'locked_reason' => $nextState ? null : ($reason !== '' ? $reason : 'Bị khóa bởi Quản trị viên'),
        ])->save();

        if (! $nextState) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        }

        $this->auditLogger->log(
            action: $nextState ? 'admin.user.unlocked' : 'admin.user.locked',
            entity: $user,
            oldValues: ['is_active' => ! $nextState],
            newValues: ['is_active' => $nextState, 'locked_reason' => $user->locked_reason],
            actor: $actor,
            request: $request,
        );

        return back()->with('status', $nextState
            ? "Đã mở khóa tài khoản {$user->name}."
            : "Đã khóa tài khoản {$user->name} và thu hồi toàn bộ phiên đăng nhập đang hoạt động.");
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'new_password' => ['required', Password::min(8)->letters()->numbers()],
        ]);

        $user->forceFill([
            'password' => Hash::make($validated['new_password']),
            'must_change_password' => true,
        ])->save();

        DB::table('sessions')->where('user_id', $user->id)->delete();

        $this->auditLogger->log(
            action: 'admin.user.password_reset',
            entity: $user,
            oldValues: null,
            newValues: ['must_change_password' => true, 'sessions_revoked' => true],
            actor: $request->user(),
            request: $request,
        );

        return back()->with('status', "Đã đặt lại mật khẩu cho {$user->name}, thu hồi phiên cũ và yêu cầu đổi mật khẩu khi đăng nhập lại.");
    }
}
