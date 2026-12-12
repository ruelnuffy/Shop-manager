<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\SiteVisit;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VisitorController extends Controller
{
    /**
     * Display platform and per-store storefront visitor analytics & logs.
     */
    public function index(Request $request): View
    {
        $scope = (string) $request->input('scope', 'all');
        $period = (string) $request->input('period', 'all');
        $search = trim((string) $request->input('search', ''));

        $periodStart = $this->resolvePeriodStart($period);

        $scopedQuery = SiteVisit::query()->with('tenant');
        $this->applyScope($scopedQuery, $scope);
        if ($periodStart !== null) {
            $scopedQuery->where('created_at', '>=', $periodStart);
        }

        $totalVisits = (clone $scopedQuery)->count();
        $uniqueVisitors = (clone $scopedQuery)->whereNotNull('session_id')->distinct('session_id')->count('session_id');
        $todayVisits = (clone $scopedQuery)->whereDate('visited_on', now()->toDateString())->count();
        $platformVisits = SiteVisit::query()
            ->whereNull('tenant_id')
            ->when($periodStart !== null, fn (Builder $q) => $q->where('created_at', '>=', $periodStart))
            ->count();
        $storeVisitsTotal = SiteVisit::query()
            ->whereNotNull('tenant_id')
            ->when($periodStart !== null, fn (Builder $q) => $q->where('created_at', '>=', $periodStart))
            ->count();

        // Per-store traffic breakdown
        $todayStr = now()->toDateString();
        $sevenDaysAgo = now()->subDays(6)->startOfDay();

        $rawStoreStats = SiteVisit::query()
            ->whereNotNull('tenant_id')
            ->when($periodStart !== null, fn (Builder $q) => $q->where('created_at', '>=', $periodStart))
            ->select(
                'tenant_id',
                DB::raw('COUNT(*) as total_visits'),
                DB::raw('COUNT(DISTINCT session_id) as unique_visitors'),
                DB::raw('MAX(created_at) as last_visited_at')
            )
            ->groupBy('tenant_id')
            ->get()
            ->keyBy('tenant_id');

        $todayByTenant = SiteVisit::query()
            ->whereNotNull('tenant_id')
            ->whereDate('visited_on', $todayStr)
            ->select('tenant_id', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('tenant_id')
            ->pluck('aggregate', 'tenant_id');

        $weekByTenant = SiteVisit::query()
            ->whereNotNull('tenant_id')
            ->where('created_at', '>=', $sevenDaysAgo)
            ->select('tenant_id', DB::raw('COUNT(*) as aggregate'))
            ->groupBy('tenant_id')
            ->pluck('aggregate', 'tenant_id');

        $tenants = Tenant::orderBy('name')->get(['id', 'name', 'slug', 'status']);

        $storeStats = $tenants->map(function (Tenant $tenant) use ($rawStoreStats, $todayByTenant, $weekByTenant): array {
            $stat = $rawStoreStats->get($tenant->id);

            return [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'slug' => $tenant->slug,
                'status' => $tenant->status,
                'today_visits' => (int) ($todayByTenant[$tenant->id] ?? 0),
                'week_visits' => (int) ($weekByTenant[$tenant->id] ?? 0),
                'unique_visitors' => (int) ($stat->unique_visitors ?? 0),
                'total_visits' => (int) ($stat->total_visits ?? 0),
                'last_visited_at' => $stat && $stat->last_visited_at ? Carbon::parse($stat->last_visited_at) : null,
            ];
        })->sortByDesc('total_visits')->values();

        // Top pages for current filter
        $topPages = (clone $scopedQuery)
            ->select('path', DB::raw('COUNT(*) as views'))
            ->groupBy('path')
            ->orderByDesc('views')
            ->limit(6)
            ->get();

        // Top sources for current filter
        $sourceCounts = [];
        foreach ((clone $scopedQuery)->latest()->limit(500)->get(['referer']) as $row) {
            $label = $row->sourceLabel();
            $sourceCounts[$label] = ($sourceCounts[$label] ?? 0) + 1;
        }
        arsort($sourceCounts);
        $topSources = array_slice($sourceCounts, 0, 6, true);

        // Detailed log query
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
        $selectedTenant = ctype_digit($scope) ? $tenants->firstWhere('id', (int) $scope) : null;

        return view('super-admin.visitors.index', compact(
            'visits',
            'tenants',
            'storeStats',
            'topPages',
            'topSources',
            'scope',
            'period',
            'search',
            'selectedTenant',
            'totalVisits',
            'uniqueVisitors',
            'todayVisits',
            'platformVisits',
            'storeVisitsTotal'
        ));
    }

    /**
     * @param  Builder<SiteVisit>  $query
     */
    private function applyScope(Builder $query, string $scope): void
    {
        if ($scope === 'platform') {
            $query->whereNull('tenant_id');
        } elseif ($scope === 'stores') {
            $query->whereNotNull('tenant_id');
        } elseif ($scope !== 'all' && ctype_digit($scope)) {
            $query->where('tenant_id', (int) $scope);
        }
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
