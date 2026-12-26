<?php

namespace App\Http\Middleware;

use App\Services\Referrals\ReferralService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CaptureReferral
{
    public function __construct(private readonly ReferralService $referrals) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') || $request->routeIs('admin.*', 'api.*', 'stripe.webhook', 'dodo.webhook')) {
            return $next($request);
        }

        $ref = $request->query('ref');
        if (! is_string($ref) || trim($ref) === '' || ! $this->referrals->isEnabled()) {
            return $next($request);
        }

        $referrer = $this->referrals->findReferrer($ref);
        if ($referrer === null) {
            return $next($request);
        }

        $visitorUuid = $request->attributes->get('visitor_uuid');
        $visitorUuid = is_string($visitorUuid) && $visitorUuid !== '' ? $visitorUuid : null;

        $user = $request->user();
        if ($user !== null) {
            if ($user->id !== $referrer->id) {
                $this->referrals->recordClick($request, $referrer, $user, $visitorUuid);
            }

            return $next($request);
        }

        $this->referrals->recordClick($request, $referrer, null, $visitorUuid);

        $request->session()->put('referral_code', $referrer->referral_code);

        $response = $next($request);
        $days = max(1, (int) $this->referrals->settings()->cookie_days);
        $response->headers->setCookie(cookie(
            'referral_code',
            $referrer->referral_code,
            $days * 24 * 60,
            '/',
            null,
            $request->isSecure(),
            true,
            false,
            'lax',
        ));

        return $response;
    }
}
