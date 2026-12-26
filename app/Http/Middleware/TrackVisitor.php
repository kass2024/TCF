<?php

namespace App\Http\Middleware;

use App\Models\Visitor;
use App\Models\VisitorPageview;
use App\Services\Analytics\VisitorAgent;
use App\Services\Analytics\VisitorGeoService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class TrackVisitor
{
    public function __construct(private readonly VisitorGeoService $geo)
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->shouldTrack($request)) {
            return $next($request);
        }

        $user = $request->user();
        if ($user?->isAdmin()) {
            return $next($request);
        }

        $uuid = (string) $request->cookie('visitor_uid', '');
        $visitor = $uuid !== '' ? Visitor::where('uuid', $uuid)->first() : null;
        $now = now();

        if ($visitor === null) {
            $uuid = (string) Str::uuid();
            $visitor = new Visitor([
                'uuid' => $uuid,
                'first_seen_at' => $now,
                'visits_count' => 1,
            ]);
        } elseif ($visitor->last_seen_at === null || $visitor->last_seen_at->lt($now->copy()->subMinutes(30))) {
            $visitor->visits_count = (int) $visitor->visits_count + 1;
        }

        $ua = (string) $request->userAgent();
        $agent = VisitorAgent::parse($ua);
        $referrer = (string) $request->headers->get('referer', '');
        $referrerData = VisitorAgent::referrerData($referrer, $request->getHost());
        $ip = $request->ip();
        $isNew = ! $visitor->exists;

        if ($isNew || ($ip !== null && $ip !== $visitor->ip)) {
            $geo = $this->geo->locate($ip);
            if ($isNew || $visitor->country === null) {
                $visitor->fill($geo);
            }
        }

        $path = '/'.ltrim($request->path(), '/');
        $visitor->fill([
            'user_id' => $user?->id ?? $visitor->user_id,
            'ip' => $ip,
            'user_agent' => Str::limit($ua, 2000, ''),
            'device' => $agent['device'],
            'browser' => $agent['browser'],
            'os' => $agent['os'],
            'current_page' => $path,
            'last_seen_at' => $now,
        ]);

        if ($isNew) {
            $visitor->fill([
                'referrer' => $referrer !== '' ? Str::limit($referrer, 2000, '') : null,
                'referrer_host' => $referrerData['host'],
                'referrer_keyword' => $referrerData['keyword'],
                'landing_page' => $path,
                'utm_source' => $this->clean($request->query('utm_source')),
                'utm_medium' => $this->clean($request->query('utm_medium')),
                'utm_campaign' => $this->clean($request->query('utm_campaign')),
                'utm_term' => $this->clean($request->query('utm_term')),
                'utm_content' => $this->clean($request->query('utm_content')),
            ]);
        }

        $visitor->pageviews_count = (int) $visitor->pageviews_count + 1;
        $visitor->save();

        if ($user !== null && $visitor->wasRecentlyCreated) {
            Visitor::where('uuid', $uuid)->whereNull('user_id')->update(['user_id' => $user->id]);
        } elseif ($user !== null) {
            Visitor::where('uuid', $uuid)->whereNull('user_id')->update(['user_id' => $user->id]);
        }

        $request->attributes->set('visitor_uuid', $uuid);

        $pageview = VisitorPageview::create([
            'visitor_id' => $visitor->id,
            'user_id' => $user?->id,
            'url' => Str::limit($request->fullUrl(), 2000, ''),
            'path' => Str::limit($path, 490, ''),
            'route_name' => $request->route()?->getName(),
            'referrer' => $referrer !== '' ? Str::limit($referrer, 2000, '') : null,
            'referrer_host' => $referrerData['host'],
            'visited_at' => $now,
        ]);

        View::share('visitorPageviewId', $pageview->id);
        $response = $next($request);
        $response->headers->setCookie(cookie(
            'visitor_uid',
            $uuid,
            525600,
            '/',
            null,
            $request->isSecure(),
            true,
            false,
            'lax',
        ));

        return $response;
    }

    private function shouldTrack(Request $request): bool
    {
        if (! $request->isMethod('GET') || $request->ajax() || $request->expectsJson()) {
            return false;
        }

        if ($request->route() === null || $request->routeIs('admin.*', 'stripe.webhook', 'analytics.duration', 'api.*')) {
            return false;
        }

        $path = ltrim($request->path(), '/');
        if ($path === 'up' || str_starts_with($path, 'build/') || str_starts_with($path, 'media/') || str_starts_with($path, 'storage/') || str_starts_with($path, 'avatars/')) {
            return false;
        }

        return ! VisitorAgent::isBot($request->userAgent());
    }

    private function clean($value): ?string
    {
        if (! is_string($value)) {
            return null;
        }
        $value = trim($value);
        return $value === '' ? null : Str::limit($value, 150, '');
    }
}
