<?php

namespace App\Http\Controllers;

use App\Support\Notifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The page asks this every ~20 seconds to redraw the sidebar numbers and show new items. Own data only. */
class NotificationController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        $user = $request->user();
        $hasBaseline = $request->query->has('after');
        $after = max(0, (int) $request->query('after', 0));

        return response()->json([
            'badges' => (object) Notifier::badges($user),
            'last_id' => Notifier::lastId($user),
            // The first call (no `after`) only establishes a baseline, so old items do not pop up on page load.
            'latest' => $hasBaseline ? Notifier::latestAfter($user, $after) : [],
        ])->header('Cache-Control', 'no-store');
    }
}
