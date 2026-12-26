<?php

namespace App\Http\Controllers\Admin;

use App\Models\Enrollment;
use App\Models\Referral;
use App\Models\ReferralClick;
use App\Models\ReferralCommission;
use App\Models\ReferralSetting;
use App\Services\Referrals\ReferralService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class ReferralController
{
    public function index(Request $request, ReferralService $referrals): View
    {
        $status = $request->string('statut')->toString();
        $commissions = ReferralCommission::query();
        $allCommissions = (clone $commissions)->get();

        return view('admin.referrals', [
            'title' => 'Parrainage',
            'settings' => $referrals->settings(),
            'stats' => [
                'clicks' => ReferralClick::count(),
                'referrals' => Referral::count(),
                'qualified' => Referral::whereNotNull('qualified_at')->count(),
                'pending_count' => $allCommissions->where('status', ReferralCommission::STATUS_PENDING)->count(),
                'pending' => $this->money($allCommissions->where('status', ReferralCommission::STATUS_PENDING)),
                'approved' => $this->money($allCommissions->where('status', ReferralCommission::STATUS_APPROVED)),
                'paid' => $this->money($allCommissions->where('status', ReferralCommission::STATUS_PAID)),
            ],
            'commissions' => (clone $commissions)
                ->with(['referrer', 'referredUser', 'enrollment.plan'])
                ->when(
                    array_key_exists($status, ReferralCommission::STATUSES),
                    fn ($query) => $query->where('status', $status),
                )
                ->latest('id')
                ->paginate(20, ['*'], 'commissions_page')
                ->withQueryString(),
            'referrals' => Referral::with(['referrer', 'referredUser'])
                ->withCount('commissions')
                ->latest('id')
                ->paginate(15, ['*'], 'referrals_page'),
            'status' => $status,
            'statuses' => ReferralCommission::STATUSES,
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enabled' => ['nullable', 'boolean'],
            'first_purchase_only' => ['nullable', 'boolean'],
            'tree_enabled' => ['nullable', 'boolean'],
            'tree_depth' => ['required', 'integer', 'min:0', 'max:100'],
            'tree_percent' => ['required', 'numeric', 'min:0', 'max:50'],
            'commission_percent' => ['required', 'numeric', 'min:0', 'max:50'],
            'hold_days' => ['required', 'integer', 'min:0', 'max:120'],
            'cookie_days' => ['required', 'integer', 'min:1', 'max:365'],
        ]);

        ReferralSetting::updateOrCreate(
            ['id' => ReferralSetting::CURRENT],
            [
                'enabled' => $request->boolean('enabled'),
                'first_purchase_only' => $request->boolean('first_purchase_only'),
                'tree_enabled' => $request->boolean('tree_enabled'),
                'tree_depth' => $data['tree_depth'],
                'tree_percent' => $data['tree_percent'],
                'commission_percent' => $data['commission_percent'],
                'hold_days' => $data['hold_days'],
                'cookie_days' => $data['cookie_days'],
                'updated_by' => $request->user()->id,
            ],
        );

        return redirect()->route('admin.referrals')->with('status', 'Réglages du parrainage enregistrés.');
    }

    public function updateCommission(Request $request, ReferralCommission $commission): RedirectResponse
    {
        $action = $request->validate([
            'action' => ['required', 'in:approve,pay,cancel'],
        ])['action'];

        if ($action === 'approve' && $commission->status === ReferralCommission::STATUS_PENDING) {
            $commission->forceFill([
                'status' => ReferralCommission::STATUS_APPROVED,
                'approved_at' => now(),
            ])->save();
        }

        if ($action === 'pay' && in_array($commission->status, [ReferralCommission::STATUS_PENDING, ReferralCommission::STATUS_APPROVED], true)) {
            $commission->forceFill([
                'status' => ReferralCommission::STATUS_PAID,
                'approved_at' => $commission->approved_at ?? now(),
                'paid_at' => now(),
            ])->save();
        }

        if ($action === 'cancel' && $commission->status !== ReferralCommission::STATUS_CANCELLED) {
            $commission->forceFill([
                'status' => ReferralCommission::STATUS_CANCELLED,
                'note' => 'Annulée par l’administration.',
            ])->save();
        }

        return back()->with('status', 'Commission mise à jour.');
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
