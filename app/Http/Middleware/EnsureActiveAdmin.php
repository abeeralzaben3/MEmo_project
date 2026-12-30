<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAdmin
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user && $request->routeIs('admin.*')) {
            return redirect()->route('admin.login');
        }

        if ($user?->role !== 'admin' || $user->status !== 'active') {
            if ($request->expectsJson()) {
                abort(403);
            }

            return match ($user?->role) {
                'parent' => redirect()->route('family.space'),
                'child' => redirect()->route('child.home'),
                'specialist' => redirect()->route('specialist.dashboard'),
                default => redirect()->route('landing'),
            };
        }

        $response = $next($request);
        if ($request->routeIs('admin.*')) {
            $response->headers->set('Cache-Control', 'private, no-store');
        }

        return $response;
    }
}
