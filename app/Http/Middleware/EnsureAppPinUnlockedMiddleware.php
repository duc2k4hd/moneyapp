<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lớp bảo vệ App PIN bổ sung khi người dùng bật PIN và khóa màn hình ứng dụng.
 */
class EnsureAppPinUnlockedMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $user->hasPinEnabled() && $request->session()->get('app_pin_locked', false) === true) {
            if (! $request->routeIs('app.lock', 'app.unlock', 'logout')) {
                return redirect()->route('app.lock');
            }
        }

        return $next($request);
    }
}
