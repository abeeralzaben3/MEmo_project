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

        if (!$user && $request->routeIs('specialist.dashboard')) {
            return redirect()->route('landing');
        }

        abort_unless(
            $user?->role === 'specialist' && $user->status === 'active',
            403
        );

        abort_unless(
            $user->specialistProfile?->verification_status === 'approved',
            403
        );
        return $next($request);
    }
}
