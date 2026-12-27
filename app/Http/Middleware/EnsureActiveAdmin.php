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

        abort_unless($user?->role === 'admin' && $user->status === 'active', 403);

        $response = $next($request);
        if ($request->routeIs('admin.*')) {
            $response->headers->set('Cache-Control', 'private, no-store');
        }

        return $response;
    }
}
