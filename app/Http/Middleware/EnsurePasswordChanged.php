<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Accounts whose first password was chosen by someone else (admin-created residents,
 * admins created by the Super Admin) must set their own password before using the system.
 * Only the profile / password pages and logout stay reachable until they do.
 */
class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->must_change_password
            && ! $request->routeIs('*.profile.edit', '*.profile.update', '*.profile.password', 'logout')) {
            return redirect($user->areaPrefix().'/profile/edit#password')
                ->with('warning', 'For your security, please set a new password before continuing.');
        }

        return $next($request);
    }
}
