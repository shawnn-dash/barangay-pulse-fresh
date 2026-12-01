<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\BarangayAnalytics;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Barangay Admin dashboard with real, live figures.
 * The barangay always comes from the signed-in admin, never from the request,
 * so one barangay can never see another one's numbers.
 */
class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $barangayId = (int) $request->user()->barangay_id;

        return view('admin.dashboard', [
            'counts' => BarangayAnalytics::counts($barangayId),
            'queue' => BarangayAnalytics::queue($barangayId, 8),
            'attention' => BarangayAnalytics::queue($barangayId, 3, oldestFirst: true, overdueOnly: true),
            'trend' => BarangayAnalytics::monthlyTrend($barangayId),
            'byType' => BarangayAnalytics::byType($barangayId),
            'breakdown' => BarangayAnalytics::statusBreakdown($barangayId),
            'avgResponseHours' => BarangayAnalytics::averageResponseHours($barangayId),
            'activity' => BarangayAnalytics::recentActivity($barangayId, 5),
            'attentionDays' => BarangayAnalytics::ATTENTION_DAYS,
        ]);
    }
}
