<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\VisitorLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class VisitorAnalyticsController extends Controller
{
    /**
     * GET /admin/visitor-analytics
     */
    public function index(Request $request)
    {
        $period = $request->get('period', 'today');
        $from   = $request->get('from');
        $to     = $request->get('to');

        [$dateFrom, $dateTo, $periodLabel] = $this->resolvePeriod($period, $from, $to);

        $base = VisitorLog::whereBetween('created_at', [
            $dateFrom . ' 00:00:00',
            $dateTo   . ' 23:59:59',
        ]);

        // ── Summary cards ──────────────────────────────────────────────────
        $totalVisits    = (clone $base)->count();
        $uniqueIps      = (clone $base)->distinct('ip_address')->count('ip_address');
        $loggedInVisits = (clone $base)->whereNotNull('user_id')->count();
        $guestVisits    = (clone $base)->whereNull('user_id')->count();

        // ── Browser breakdown ──────────────────────────────────────────────
        $browsers = (clone $base)
            ->select('browser', DB::raw('COUNT(*) as total'))
            ->groupBy('browser')
            ->orderByDesc('total')
            ->get();

        // ── Device breakdown ───────────────────────────────────────────────
        $devices = (clone $base)
            ->select('device', DB::raw('COUNT(*) as total'))
            ->groupBy('device')
            ->orderByDesc('total')
            ->get();

        // ── Platform breakdown ─────────────────────────────────────────────
        $platforms = (clone $base)
            ->select('platform', DB::raw('COUNT(*) as total'))
            ->groupBy('platform')
            ->orderByDesc('total')
            ->get();

        // ── Country breakdown ──────────────────────────────────────────────
        $countries = (clone $base)
            ->select('country', DB::raw('COUNT(*) as total'))
            ->whereNotNull('country')
            ->groupBy('country')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        // ── Top pages ──────────────────────────────────────────────────────
        $topPages = (clone $base)
            ->select('url', DB::raw('COUNT(*) as total'))
            ->groupBy('url')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        // ── Daily visits chart data ────────────────────────────────────────
        $dailyVisits = (clone $base)
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('COUNT(*) as total'))
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy('date')
            ->get()
            ->pluck('total', 'date');

        // ── All history (paginated) ────────────────────────────────────────
        $page     = max(1, (int) $request->get('page', 1));
        $pageSize = 20;

        $historyQuery = VisitorLog::with('user')
            ->whereBetween('created_at', [
                $dateFrom . ' 00:00:00',
                $dateTo   . ' 23:59:59',
            ])
            ->orderByDesc('created_at');

        // Optional search filter
        if ($request->filled('search')) {
            $s = $request->get('search');
            $historyQuery->where(function ($q) use ($s) {
                $q->where('ip_address', 'like', "%$s%")
                  ->orWhere('url', 'like', "%$s%")
                  ->orWhere('browser', 'like', "%$s%")
                  ->orWhere('city', 'like', "%$s%")
                  ->orWhere('country', 'like', "%$s%");
            });
        }

        $totalHistory = $historyQuery->count();
        $history      = $historyQuery->skip(($page - 1) * $pageSize)->take($pageSize)->get();

        // ── Logged-in user visits list ─────────────────────────────────────
        $userVisits = DB::table('visitor_logs')
            ->join('users', 'visitor_logs.user_id', '=', 'users.id')
            ->whereBetween('visitor_logs.created_at', [
                $dateFrom . ' 00:00:00',
                $dateTo   . ' 23:59:59',
            ])
            ->select(
                'users.id as user_id',
                DB::raw('MAX(users.name) as user_name'),
                DB::raw('MAX(users.email) as user_email'),
                DB::raw('COUNT(visitor_logs.id) as visit_count'),
                DB::raw('MAX(visitor_logs.created_at) as last_visit'),
                DB::raw('MAX(visitor_logs.ip_address) as last_ip'),
                DB::raw('MAX(visitor_logs.city) as last_city'),
                DB::raw('MAX(visitor_logs.country) as last_country')
            )
            ->groupBy('users.id')
            ->orderByDesc('visit_count')
            ->limit(50)
            ->get();

        $title = 'Visitor Analytics';

        return view('admin.visitor-analytics.index', compact(
            'period', 'periodLabel', 'dateFrom', 'dateTo',
            'totalVisits', 'uniqueIps', 'loggedInVisits', 'guestVisits',
            'browsers', 'devices', 'platforms', 'countries', 'topPages',
            'dailyVisits', 'history', 'totalHistory', 'page', 'pageSize',
            'userVisits', 'title'
        ));
    }

    // ── Private helpers ───────────────────────────────────────────────────────

    private function resolvePeriod(string $period, ?string $from, ?string $to): array
    {
        $today = now()->toDateString();

        return match ($period) {
            'today'    => [$today,                              $today,                              'Today'],
            'week'     => [now()->startOfWeek()->toDateString(),now()->endOfWeek()->toDateString(),  'This Week'],
            'month'    => [now()->startOfMonth()->toDateString(),now()->endOfMonth()->toDateString(), 'This Month'],
            '2months'  => [now()->subMonths(2)->startOfMonth()->toDateString(), $today,              'Last 2 Months'],
            '3months'  => [now()->subMonths(3)->startOfMonth()->toDateString(), $today,              'Last 3 Months'],
            '1year'    => [now()->subYear()->toDateString(),    $today,                              'Last 1 Year'],
            'custom'   => [$from ?? $today, $to ?? $today,                                          'Custom Range'],
            default    => [$today, $today, 'Today'],
        };
    }
}
