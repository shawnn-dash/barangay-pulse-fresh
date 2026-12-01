<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Submitting a request, report or appointment needs a verified resident. Pending and
 * needs-correction residents can still browse, but are sent back with an explanation.
 */
class EnsureResidentVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->isResidentArea() && ! $user->isVerified()) {
            return redirect('/resident/dashboard')->with(
                'warning',
                'Your account must be verified by your barangay before you can submit requests, reports or appointments.'
            );
        }

        return $next($request);
    }
}
