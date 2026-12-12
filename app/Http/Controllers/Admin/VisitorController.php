<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteVisit;
use App\Services\CurrentTenant;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VisitorController extends Controller
{
    /**
     * Display storefront visitor analytics for the active tenant.
     */
    public function index(Request $request): View
    {
        $tenantId = app(CurrentTenant::class)->id();
        $period = (string) $request->input('period', 'all');
        $search = trim((string) $request->input('search', ''));
        $periodStart = $this->resolvePeriodStart($period);

        $scopedQuery = SiteVisit::query()->where('tenant_id', $tenantId);
        if ($periodStart !== null) {
            $scopedQuery->where('created_at', '>=', $periodStart);
        }

        $visitsToday = SiteVisit::query()
            ->where('tenant_id', $tenantId)
            ->whereDate('visited_on', now()->toDateString())
            ->count();

        $visitsLast7Days = SiteVisit::query()
            ->where('tenant_id', $tenantId)
            ->where('created_at', '>=', now()->subDays(6)->startOfDay())
            ->count();

        $uniqueVisitors = (clone $scopedQuery)
            ->whereNotNull('session_id')
            ->distinct('session_id')
            ->count('session_id');

        $totalVisits = (clone $scopedQuery)->count();

        // 7-day daily visits trend
        $dailyRaw = SiteVisit::query()
            ->where('tenant_id', $tenantId)
            ->where('visited_on', '>=', now()->subDays(6)->toDateString())
            ->select('visited_on', DB::raw('COUNT(*) as views'))
            ->groupBy('visited_on')
            ->pluck('views', 'visited_on')
            ->all();

        $dailyTrend = [];
        for ($i = 6; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $key = $day->toDateString();
            $dailyTrend[] = [
                'label' => $day->format('D'),
                'date' => $day->format('M j'),
                'views' => (int) ($dailyRaw[$key] ?? 0),
            ];
        }
        $maxDailyViews = max(1, ...array_column($dailyTrend, 'views'));

        // Top visited pages
        $topPages = (clone $scopedQuery)
            ->select('path', DB::raw('COUNT(*) as views'))
            ->groupBy('path')
            ->orderByDesc('views')
            ->limit(6)
            ->get();

        // Top traffic sources
        $sourceCounts = [];
        foreach ((clone $scopedQuery)->latest()->limit(500)->get(['referer']) as $row) {
            $label = $row->sourceLabel();
            $sourceCounts[$label] = ($sourceCounts[$label] ?? 0) + 1;
        }
        arsort($sourceCounts);
        $topSources = array_slice($sourceCounts, 0, 6, true);

        // Detailed log
        $logQuery = clone $scopedQuery;
        if ($search !== '') {
            $logQuery->where(function (Builder $q) use ($search) {
                $q->where('path', 'like', "%{$search}%")
                    ->orWhere('ip_address', 'like', "%{$search}%")
                    ->orWhere('referer', 'like', "%{$search}%")
                    ->orWhere('user_agent', 'like', "%{$search}%");
            });
        }

        $visits = $logQuery->latest()->paginate(25)->withQueryString();

        return view('admin.visitors.index', compact(
            'visits',
            'period',
            'search',
            'visitsToday',
            'visitsLast7Days',
            'uniqueVisitors',
            'totalVisits',
            'dailyTrend',
            'maxDailyViews',
            'topPages',
            'topSources'
        ));
    }

    private function resolvePeriodStart(string $period): ?Carbon
    {
        return match ($period) {
            'today' => now()->startOfDay(),
            '7_days' => now()->subDays(6)->startOfDay(),
            '30_days' => now()->subDays(29)->startOfDay(),
            'this_month' => now()->startOfMonth(),
            default => null,
        };
    }
}
