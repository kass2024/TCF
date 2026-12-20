<?php

namespace App\Services\Analytics;

use App\Models\Visitor;
use App\Models\VisitorPageview;
use Illuminate\Support\Collection;

class VisitorAnalyticsService
{
    public function overview(int $days = 7): array
    {
        $days = in_array($days, [7, 30, 90], true) ? $days : 7;
        $start = now()->subDays($days - 1)->startOfDay();
        $liveThreshold = now()->subMinutes(5);

        $pageviewsQuery = fn () => VisitorPageview::where('visited_at', '>=', $start);
        $visitorsQuery = fn () => Visitor::where('last_seen_at', '>=', $start);

        $totalPageviews = $pageviewsQuery()->count();
        $uniqueVisitors = (int) $pageviewsQuery()->distinct()->count('visitor_id');
        $perVisitor = $pageviewsQuery()
            ->select('visitor_id')->selectRaw('COUNT(*) as pageview_count')
            ->groupBy('visitor_id')->pluck('pageview_count', 'visitor_id');
        $singlePageVisitors = $perVisitor->filter(fn ($count) => (int) $count === 1)->count();
        $bounceRate = $uniqueVisitors > 0 ? (int) round($singlePageVisitors * 100 / $uniqueVisitors) : 0;
        $avgPages = $uniqueVisitors > 0 ? round($totalPageviews / $uniqueVisitors, 1) : 0;
        $avgDuration = (int) round((float) $pageviewsQuery()->whereNotNull('duration_seconds')->avg('duration_seconds'));

        $periodVisitors = $visitorsQuery()->get([
            'id', 'user_id', 'first_seen_at', 'last_seen_at', 'country_code', 'country', 'region', 'city',
            'device', 'browser', 'os', 'utm_source', 'referrer_host', 'utm_campaign', 'referrer_keyword', 'isp',
        ]);

        $newVisitors = $periodVisitors->filter(fn (Visitor $visitor) => $visitor->first_seen_at !== null && $visitor->first_seen_at->gte($start))->count();
        $returningVisitors = $periodVisitors->filter(fn (Visitor $visitor) => $visitor->first_seen_at !== null && $visitor->first_seen_at->lt($start))->count();
        $identifiedVisitors = $periodVisitors->whereNotNull('user_id')->count();
        $userIds = $periodVisitors->pluck('user_id')->filter()->unique()->values();
        $convertedVisitors = $userIds->isEmpty() ? 0 : \App\Models\User::whereIn('id', $userIds)
            ->whereHas('enrollments', fn ($query) => $query->whereNotNull('payment_provider')->whereIn('payment_status', ['paid', 'partially_refunded']))
            ->count();

        $liveVisitors = Visitor::with('user')->where('last_seen_at', '>=', $liveThreshold)->orderByDesc('last_seen_at')->limit(20)->get();
        $recentVisitors = Visitor::with('user')->where('last_seen_at', '>=', $start)->orderByDesc('last_seen_at')->limit(30)->get();
        $topPages = $pageviewsQuery()
            ->select('path')
            ->selectRaw('COUNT(*) as views, COUNT(DISTINCT visitor_id) as visitors, AVG(duration_seconds) as avg_duration, AVG(scroll_depth) as avg_scroll')
            ->groupBy('path')->orderByDesc('views')->limit(12)->get();

        $dailyRaw = $pageviewsQuery()
            ->selectRaw('DATE(visited_at) as day, COUNT(*) as pageviews, COUNT(DISTINCT visitor_id) as visitors')
            ->groupByRaw('DATE(visited_at)')->get()->keyBy(fn ($row) => substr((string) $row->day, 0, 10));
        $daily = collect(range(0, $days - 1))->map(function (int $offset) use ($start, $dailyRaw): array {
            $date = $start->copy()->addDays($offset);
            $row = $dailyRaw->get($date->toDateString());

            return [
                'label' => $date->format('d/m'),
                'date' => $date->toDateString(),
                'pageviews' => (int) ($row->pageviews ?? 0),
                'visitors' => (int) ($row->visitors ?? 0),
            ];
        });

        return [
            'days' => $days,
            'start' => $start,
            'metrics' => [
                'visitors' => $periodVisitors->count(),
                'pageviews' => $totalPageviews,
                'new_visitors' => $newVisitors,
                'returning_visitors' => $returningVisitors,
                'visits' => (int) $periodVisitors->sum('visits_count'),
                'bounce_rate' => $bounceRate,
                'avg_pages' => $avgPages,
                'avg_duration' => $avgDuration,
                'identified' => $identifiedVisitors,
                'converted' => $convertedVisitors,
                'live' => $liveVisitors->count(),
            ],
            'funnel' => [
                'visitors' => $periodVisitors->count(),
                'identified' => $identifiedVisitors,
                'converted' => $convertedVisitors,
            ],
            'daily' => $daily,
            'chartMax' => max(1, (int) $daily->max('pageviews')),
            'topPages' => $topPages,
            'sources' => $this->aggregate($periodVisitors, fn (Visitor $v) => self::sourceLabel($v->utm_source, $v->referrer_host)),
            'countries' => $this->aggregate($periodVisitors, fn (Visitor $v) => $v->country ?: 'Inconnu'),
            'cities' => $this->aggregate($periodVisitors, fn (Visitor $v) => $v->city ? $v->city.', '.$v->country : 'Inconnu'),
            'devices' => $this->aggregate($periodVisitors, fn (Visitor $v) => ucfirst($v->device ?: 'Autre')),
            'browsers' => $this->aggregate($periodVisitors, fn (Visitor $v) => $v->browser ?: 'Autre'),
            'campaigns' => $this->aggregate($periodVisitors->filter(fn (Visitor $v) => filled($v->utm_campaign)), fn (Visitor $v) => (string) $v->utm_campaign),
            'keywords' => $this->aggregate($periodVisitors->filter(fn (Visitor $v) => filled($v->referrer_keyword)), fn (Visitor $v) => (string) $v->referrer_keyword),
            'liveVisitors' => $liveVisitors,
            'recentVisitors' => $recentVisitors,
        ];
    }

    public function quickSummary(): array
    {
        $today = now()->startOfDay();
        $todayVisitors = Visitor::where('last_seen_at', '>=', $today)->count();
        $weekVisitors = Visitor::where('last_seen_at', '>=', now()->subDays(6)->startOfDay())->count();
        $todayPageviews = VisitorPageview::where('visited_at', '>=', $today)->count();
        $live = Visitor::where('last_seen_at', '>=', now()->subMinutes(5))->count();
        $recent = Visitor::where('last_seen_at', '>=', now()->subDays(6)->startOfDay())->get(['country', 'utm_source', 'referrer_host']);

        return [
            'today' => $todayVisitors,
            'week' => $weekVisitors,
            'pageviews_today' => $todayPageviews,
            'live' => $live,
            'top_country' => $this->aggregate($recent, fn (Visitor $v) => $v->country ?: 'Inconnu')->first()['label'] ?? '—',
            'top_source' => $this->aggregate($recent, fn (Visitor $v) => self::sourceLabel($v->utm_source, $v->referrer_host))->first()['label'] ?? '—',
        ];
    }

    public static function sourceLabel(?string $utmSource, ?string $referrerHost): string
    {
        $utmSource = trim((string) $utmSource);
        if ($utmSource !== '') {
            return ucfirst($utmSource);
        }

        $host = strtolower(trim((string) $referrerHost));
        if ($host === '') {
            return 'Direct';
        }

        return match (true) {
            str_contains($host, 'google.') => 'Google',
            str_contains($host, 'bing.') => 'Bing',
            str_contains($host, 'facebook.') || str_contains($host, 'fb.') => 'Facebook',
            str_contains($host, 'instagram.') => 'Instagram',
            str_contains($host, 'tiktok.') => 'TikTok',
            str_contains($host, 'youtube.') => 'YouTube',
            str_contains($host, 'linkedin.') => 'LinkedIn',
            str_contains($host, 'whatsapp.') || str_contains($host, 'wa.me') => 'WhatsApp',
            str_contains($host, 'telegram.') => 'Telegram',
            default => $host,
        };
    }

    private function aggregate(Collection $visitors, callable $label): Collection
    {
        $total = max(1, $visitors->count());

        return $visitors
            ->groupBy(fn (Visitor $visitor) => $label($visitor))
            ->map(fn (Collection $group, string $key) => [
                'label' => $key !== '' ? $key : 'Inconnu',
                'count' => $group->count(),
                'percent' => (int) round($group->count() * 100 / $total),
            ])
            ->sortByDesc('count')->values();
    }
}
