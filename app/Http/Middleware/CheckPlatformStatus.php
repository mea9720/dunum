<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPlatformStatus
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 1. If maintenance is NOT active, continue.
        if (\App\Models\Setting::getValue('maintenance_mode') !== '1') {
            return $next($request);
        }

        // 2. Skip enforcement for authenticated users who can potentially be admin, or admin routes
        // Adjust standard check: if url contains 'admin' or 'login' allow them to disable it.
        if ($request->is('login') || $request->is('admin*') || $request->is('logout')) {
            return $next($request);
        }

        // 3. Block all other requests with standard 503 Service Unavailable
        abort(503, 'النظام قيد الصيانة حالياً، يرجى المحاولة لاحقاً.');
    }
}
