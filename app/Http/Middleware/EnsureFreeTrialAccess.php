<?php

namespace App\Http\Middleware;

use App\Support\FreeTrial;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureFreeTrialAccess
{
    /**
     * Pages that stay available after the free trial so the client can pay.
     */
    private const PAYMENT_ROUTES = [
        'member.plans',
        'member.billing',
        'member.account',
        'member.account.*',
        'member.payments.*',
        'member.invoices.*',
        'avatars.show',
        'forfait',
        'checkout',
        'mopay.*',
        'payment.success',
        'payment.cancel',
        'logout',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! FreeTrial::hasExpired($user) || $request->routeIs(...self::PAYMENT_ROUTES)) {
            return $next($request);
        }

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => FreeTrial::EXPIRED_MESSAGE,
                'code' => 'trial_expired',
            ], 403);
        }

        return redirect()->route('member.plans')->withErrors([
            'trial' => FreeTrial::EXPIRED_MESSAGE,
        ]);
    }
}
