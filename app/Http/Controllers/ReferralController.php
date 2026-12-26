<?php

namespace App\Http\Controllers;

use App\Models\Enrollment;
use App\Models\ReferralClick;
use App\Services\Referrals\ReferralService;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ReferralController
{
    public function index(Request $request, ReferralService $referrals): View
    {
        $user = $request->user();
        $settings = $referrals->settings();
        $code = $referrals->codeFor($user);
        $link = $referrals->linkFor($user);
        $commissions = $user->referralCommissions()->get();

        return view('member.referrals', [
            'title' => 'Parrainage',
            'enrollment' => $user->activeEnrollment()?->load('plan'),
            'settings' => $settings,
            'referralCode' => $code,
            'referralLink' => $link,
            'stats' => [
                'clicks' => ReferralClick::where('referrer_id', $user->id)->count(),
                'signups' => $user->referralsMade()->count(),
                'qualified' => $user->referralsMade()->whereNotNull('qualified_at')->count(),
                'pending' => $this->money($commissions->where('status', 'pending')),
                'available' => $this->money($commissions->where('status', 'approved')),
                'paid' => $this->money($commissions->where('status', 'paid')),
                'earned' => $this->money($commissions->whereIn('status', ['approved', 'paid'])),
            ],
            'referrals' => $user->referralsMade()->with('referredUser')->latest('id')->limit(20)->get(),
            'commissions' => $user->referralCommissions()
                ->with(['referredUser', 'enrollment.plan'])
                ->latest('id')->limit(25)->get(),
        ]);
    }

    private function money(Collection $commissions): string
    {
        if ($commissions->isEmpty()) {
            return Enrollment::formatMoney(0, 'cad');
        }

        return $commissions->groupBy('currency')
            ->map(fn (Collection $group, string $currency) => Enrollment::formatMoney((int) $group->sum('amount_minor'), $currency))
            ->implode(' + ');
    }
}
