<?php

namespace App\Http\Controllers\Auth;

use App\Domains\System\Services\AuditLoggerService;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class PasswordResetController extends Controller
{
    public function __construct(private readonly AuditLoggerService $auditLogger) {}

    public function createForgot(): View
    {
        return view('auth.forgot-password', [
            'pageTitle' => config('crm.titles.forgot_password'),
        ]);
    }

    public function storeForgot(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        Password::sendResetLink(['email' => mb_strtolower(trim($validated['email']))]);

        return back()->with('status', 'Nếu địa chỉ email hợp lệ tồn tại trong hệ thống, liên kết đặt lại mật khẩu đã được gửi.');
    }

    public function createReset(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'pageTitle' => config('crm.titles.reset_password'),
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function storeReset(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->letters()->numbers()],
        ]);

        $status = Password::reset(
            [
                'token' => $validated['token'],
                'email' => mb_strtolower(trim($validated['email'])),
                'password' => $validated['password'],
            ],
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                $this->auditLogger->log(
                    action: 'auth.password_reset',
                    entity: $user,
                    actor: $user,
                );
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.']);
        }

        return redirect()->route('login')->with('status', 'Mật khẩu đã được đặt lại thành công.');
    }
}
