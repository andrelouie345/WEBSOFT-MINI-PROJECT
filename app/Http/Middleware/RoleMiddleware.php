<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (!$request->user()) {
            return redirect()->route('login');
        }

        if (!in_array($request->user()->role, $roles)) {
            abort(403, 'You do not have the required permissions to access this page.');
        }

        if ($request->user()->status !== 'active') {
            return redirect()->route('login')->withErrors(['status' => 'Your account is currently ' . $request->user()->status . '.']);
        }

        return $next($request);
    }
}
