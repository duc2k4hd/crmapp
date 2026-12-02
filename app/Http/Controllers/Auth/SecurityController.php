<?php

namespace App\Http\Controllers\Auth;

use App\Domains\Auth\Services\TotpService;
use App\Domains\System\Services\AuditLoggerService;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AppFormatter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class SecurityController extends Controller
{
    public function __construct(
        private readonly TotpService $totp,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $currentSessionId = $request->session()->getId();

        $sessions = DB::table('sessions')
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->get()
            ->map(function (object $session) use ($currentSessionId): array {
                return [
                    'id' => $session->id,
                    'ip_address' => $session->ip_address ?? '—',
                    'user_agent' => (string) ($session->user_agent ?? ''),
                    'is_current' => $session->id === $currentSessionId,
                    'last_active' => AppFormatter::datetime(date('Y-m-d H:i:s', (int) $session->last_activity)),
                ];
            });

        $pendingSecret = $request->session()->get('two_factor_pending_secret');
        $provisioningUri = is_string($pendingSecret)
            ? $this->totp->getProvisioningUri($user->email, $pendingSecret)
            : null;

        return view('security.index', [
            'pageTitle' => config('crm.titles.security'),
            'user' => $user,
            'sessions' => $sessions,
            'pendingSecret' => $pendingSecret,
            'provisioningUri' => $provisioningUri,
            'recoveryCodes' => $user->hasTwoFactorEnabled() ? ($user->two_factor_recovery_codes ?? []) : [],
        ]);
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);

        $user->forceFill([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
        ])->save();

        $this->auditLogger->log(
            action: 'auth.password_changed',
            entity: $user,
            actor: $user,
            request: $request,
        );

        return back()->with('status', 'Đã cập nhật mật khẩu thành công.');
    }

    public function prepareTwoFactor(Request $request): RedirectResponse
    {
        $secret = $this->totp->generateSecret();
        $request->session()->put('two_factor_pending_secret', $secret);

        return back()->with('status', 'Đã tạo khóa bí mật 2FA mới. Vui lòng nhập mã 6 chữ số từ ứng dụng Authenticator để kích hoạt.');
    }

    public function enableTwoFactor(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:10'],
        ]);

        $secret = $request->session()->get('two_factor_pending_secret');
        if (! is_string($secret) || $secret === '') {
            return back()->withErrors(['code' => 'Chưa khởi tạo khóa 2FA. Vui lòng nhấn Bắt đầu thiết lập lại.']);
        }

        if (! $this->totp->verifyCode($secret, $validated['code'])) {
            return back()->withErrors(['code' => 'Mã xác thực 6 chữ số chưa đúng. Vui lòng kiểm tra đồng hồ thiết bị và thử lại.']);
        }

        $recoveryCodes = $this->totp->generateRecoveryCodes();

        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => $recoveryCodes,
            'two_factor_confirmed_at' => now(),
        ])->save();

        $request->session()->forget('two_factor_pending_secret');
        $request->session()->put('two_factor_passed', true);

        $this->auditLogger->log(
            action: 'auth.two_factor_enabled',
            entity: $user,
            actor: $user,
            request: $request,
        );

        return back()->with('status', 'Đã bật xác thực hai lớp (2FA). Hãy lưu giữ bộ mã khôi phục ở nơi an toàn.');
    }

    public function disableTwoFactor(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $request->validate([
            'current_password' => ['required', 'current_password'],
        ]);

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        $this->auditLogger->log(
            action: 'auth.two_factor_disabled',
            entity: $user,
            actor: $user,
            request: $request,
        );

        return back()->with('status', 'Đã tắt xác thực hai lớp.');
    }

    public function regenerateRecoveryCodes(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->hasTwoFactorEnabled()) {
            return back()->withErrors(['code' => 'Cần bật 2FA trước khi tạo lại mã khôi phục.']);
        }

        $codes = $this->totp->generateRecoveryCodes();
        $user->forceFill([
            'two_factor_recovery_codes' => $codes,
        ])->save();

        $this->auditLogger->log(
            action: 'auth.two_factor_recovery_regenerated',
            entity: $user,
            actor: $user,
            request: $request,
        );

        return back()->with('status', 'Đã tạo mới bộ mã khôi phục 2FA.');
    }

    public function revokeOtherSessions(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
        ]);

        Auth::logoutOtherDevices($validated['current_password']);

        DB::table('sessions')
            ->where('user_id', $user->id)
            ->where('id', '!=', $request->session()->getId())
            ->delete();

        $this->auditLogger->log(
            action: 'auth.other_sessions_revoked',
            entity: $user,
            actor: $user,
            request: $request,
        );

        return back()->with('status', 'Đã đăng xuất toàn bộ các thiết bị khác.');
    }
}
