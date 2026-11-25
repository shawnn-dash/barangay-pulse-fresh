<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Server-side role gate. Usage: ->middleware(['auth', 'role:admin']) or 'role:resident,youth'.
 * Must run after the `auth` middleware.
 *
 * Access requires ALL of: an approved, active account holding one of the listed roles,
 * and (for everyone except the Super Admin) an assignment to an active barangay.
 * Anything else receives HTTP 403, even if the user still has a live session.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        abort_unless(
            $user && $user->is_approved && $user->is_active && in_array($user->role, $roles, true),
            403
        );

        abort_unless($user->hasActiveBarangay(), 403, 'Your account is not linked to an active barangay.');

        return $next($request);
    }
}
