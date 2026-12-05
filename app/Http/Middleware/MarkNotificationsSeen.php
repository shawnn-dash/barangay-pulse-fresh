<?php

namespace App\Http\Middleware;

use App\Support\Notifier;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Opening a section (or the exact record a notification points to) clears its red number. */
class MarkNotificationsSeen
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $request->isMethod('GET') && ! $request->routeIs('notifications.summary') && ! $request->expectsJson()) {
            Notifier::markSeen($user, $request->path());
        }

        return $next($request);
    }
}
