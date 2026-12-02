<?php

namespace App\Http\Controllers\Auth;

use App\Domains\Auth\Services\TotpService;
use App\Domains\System\Services\AuditLoggerService;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TwoFactorChallengeController extends Controller
{
    public function __construct(
        private readonly TotpService $totp,
        private readonly AuditLoggerService $auditLogger,
    ) {}

    public function create(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user === null || ! $user->hasTwoFactorEnabled()) {
            return redirect()->route('dashboard');
        }

        if ($request->session()->get('two_factor_passed', false)) {
            return redirect()->intended(route('dashboard'));
        }

        return view('auth.two-factor-challenge', [
            'pageTitle' => config('crm.titles.two_factor'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'code' => ['nullable', 'string', 'max:20'],
            'recovery_code' => ['nullable', 'string', 'max:32'],
        ]);

        $code = trim((string) ($validated['code'] ?? ''));
        $recoveryCode = strtoupper(trim((string) ($validated['recovery_code'] ?? '')));

        if ($code !== '') {
            if ($this->totp->verifyCode((string) $user->two_factor_secret, $code)) {
                $request->session()->put('two_factor_passed', true);

                $this->auditLogger->log(
                    action: 'auth.two_factor_verified',
                    entity: $user,
                    newValues: ['method' => 'totp'],
                    actor: $user,
                    request: $request,
                );

                return redirect()->intended(route('dashboard'));
            }

            return back()->withErrors(['code' => 'Mã xác thực 6 chữ số không chính xác.']);
        }

        if ($recoveryCode !== '') {
            $codes = is_array($user->two_factor_recovery_codes) ? $user->two_factor_recovery_codes : [];
            $matchedIndex = array_search($recoveryCode, $codes, true);

            if ($matchedIndex !== false) {
                unset($codes[$matchedIndex]);
                $user->forceFill([
                    'two_factor_recovery_codes' => array_values($codes),
                ])->save();

                $request->session()->put('two_factor_passed', true);

                $this->auditLogger->log(
                    action: 'auth.two_factor_verified',
                    entity: $user,
                    newValues: ['method' => 'recovery_code', 'remaining_recovery_codes' => count($codes)],
                    actor: $user,
                    request: $request,
                );

                return redirect()->intended(route('dashboard'));
            }

            return back()->withErrors(['recovery_code' => 'Mã khôi phục không hợp lệ hoặc đã được sử dụng.']);
        }

        return back()->withErrors(['code' => 'Vui lòng nhập mã xác thực 6 chữ số hoặc mã khôi phục.']);
    }
}
