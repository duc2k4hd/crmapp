<?php

namespace App\Http\Controllers\Auth;

use App\Domains\System\Services\AuditLoggerService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function __construct(private readonly AuditLoggerService $auditLogger) {}

    public function create(): View
    {
        return view('auth.login', [
            'pageTitle' => config('crm.titles.login'),
        ]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $user = $request->authenticate();

        $request->session()->regenerate();
        $request->session()->put('two_factor_passed', ! $user->hasTwoFactorEnabled());

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        $this->auditLogger->log(
            action: 'auth.login',
            entity: $user,
            newValues: ['email' => $user->email, 'two_factor_required' => $user->hasTwoFactorEnabled()],
            actor: $user,
            request: $request,
        );

        if ($user->hasTwoFactorEnabled()) {
            return redirect()->route('two-factor.challenge');
        }

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user !== null) {
            $this->auditLogger->log(
                action: 'auth.logout',
                entity: $user,
                actor: $user,
                request: $request,
            );
        }

        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
