<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class IsAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
{
    if (! $request->user()) {
        return redirect()->route('login');
    }

    if (! $request->user()->is_active) {
        auth()->logout();
        return redirect()->route('login')->withErrors([
            'email' => 'Tài khoản của bạn đã bị khóa.',
        ]);
    }

    if ($request->user()->role !== 'admin') {
        abort(403, 'Bạn không có quyền truy cập trang quản trị.');
    }

    return $next($request);
}
}
