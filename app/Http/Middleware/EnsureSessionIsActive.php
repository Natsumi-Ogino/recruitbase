<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSessionIsActive
{
    private const IDLE_TIMEOUT_SECONDS = 15 * 60;

    private const ABSOLUTE_TIMEOUT_SECONDS = 8 * 60 * 60;

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() === null) {
            return $next($request);
        }

        $loginAt = $request->session()->get('auth.login_at');
        $lastActivityAt = $request->session()->get('auth.last_activity_at');

        if (! is_int($loginAt) || ! is_int($lastActivityAt)) {
            return $this->logoutWithoutReason($request);
        }

        $now = now()->timestamp;

        if ($now - $lastActivityAt >= self::IDLE_TIMEOUT_SECONDS) {
            return $this->logoutWithMessage(
                $request,
                '安全のため、一定時間操作がなかったのでログアウトしました',
            );
        }

        if ($now - $loginAt >= self::ABSOLUTE_TIMEOUT_SECONDS) {
            return $this->logoutWithMessage(
                $request,
                '安全のため、ログインの有効時間が終了しました。もう一度ログインしてください。',
            );
        }

        $request->session()->put('auth.last_activity_at', $now);

        return $next($request);
    }

    private function logoutWithoutReason(Request $request): RedirectResponse
    {
        $this->invalidateAuthentication($request);

        return redirect()->route('login');
    }

    private function logoutWithMessage(Request $request, string $message): RedirectResponse
    {
        $this->invalidateAuthentication($request);
        $request->session()->flash('session_expired_message', $message);

        return redirect()->route('login');
    }

    private function invalidateAuthentication(Request $request): void
    {
        auth()->guard()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
