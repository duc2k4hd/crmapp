<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors([
                'email' => 'Tài khoản của bạn đã bị khóa bởi Quản trị viên.',
            ]);
        }

        if (
            $user !== null
            && $user->must_change_password
            && ! $request->routeIs('security.*', 'logout', 'two-factor.*')
        ) {
            return redirect()->route('security.index')->withErrors([
                'password' => 'Quản trị viên yêu cầu bạn đổi mật khẩu mới trước khi tiếp tục sử dụng hệ thống.',
            ]);
        }

        return $next($request);
    }
}
