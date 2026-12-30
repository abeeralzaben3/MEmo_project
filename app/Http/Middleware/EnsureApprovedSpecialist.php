<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApprovedSpecialist
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (!$user && !$request->expectsJson()) {
            return redirect()->route('landing');
        }

        if ($user?->role !== 'specialist' || $user->status !== 'active') {
            if ($request->expectsJson()) {
                abort(403);
            }

            return match ($user?->role) {
                'admin' => redirect()->route('admin.dashboard'),
                'parent' => redirect()->route('family.space'),
                'child' => redirect()->route('child.home'),
                default => redirect()->route('landing'),
            };
        }

        abort_unless(
            $user->specialistProfile?->verification_status === 'approved',
            403
        );
        return $next($request);
    }
}
