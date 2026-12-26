<?php

namespace App\Services\Referrals;

use App\Models\Enrollment;
use App\Models\Referral;
use App\Models\ReferralClick;
use App\Models\ReferralCommission;
use App\Models\ReferralSetting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReferralService
{
    private const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function settings(): ReferralSetting
    {
        return ReferralSetting::current();
    }

    public function isEnabled(): bool
    {
        return $this->settings()->enabled;
    }

    public function generateUniqueCode(): string
    {
        do {
            $code = '';
            for ($i = 0; $i < 8; $i++) {
                $code .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
            }
        } while (User::where('referral_code', $code)->exists());

        return $code;
    }

    public function codeFor(User $user): string
    {
        if ($user->referral_code === null || $user->referral_code === '') {
            $user->forceFill(['referral_code' => $this->generateUniqueCode()])->save();
        }

        return $user->referral_code;
    }

    public function linkFor(User $user): string
    {
        return route('registration', ['ref' => $this->codeFor($user)]);
    }

    public function normalize(string $code): string
    {
        return Str::upper(preg_replace('/[^A-Za-z0-9]/', '', $code) ?? '');
    }

    public function findReferrer(string $code): ?User
    {
        $code = $this->normalize($code);
        if ($code === '') {
            return null;
        }

        return User::where('referral_code', $code)
            ->where('role', '!=', 'admin')
            ->whereNull('disabled_at')
            ->first();
    }

    public function recordClick(Request $request, User $referrer, ?User $visitor = null, ?string $visitorUuid = null): ?ReferralClick
    {
        $visitorUuid ??= (string) $request->cookie('visitor_uid', '');
        $visitorUuid = $visitorUuid !== '' ? $visitorUuid : null;
        $ip = $request->ip();

        $recent = ReferralClick::where('referrer_id', $referrer->id)
            ->where('code', $referrer->referral_code)
            ->where('created_at', '>=', now()->subDay())
            ->when(
                $visitorUuid !== null,
                fn ($query) => $query->where('visitor_uuid', $visitorUuid),
                fn ($query) => $query->where('ip', $ip),
            )
            ->exists();

        if ($recent) {
            return null;
        }

        return ReferralClick::create([
            'referrer_id' => $referrer->id,
            'code' => $referrer->referral_code,
            'user_id' => $visitor?->id,
            'visitor_uuid' => $visitorUuid,
            'ip' => $ip,
            'user_agent' => Str::limit((string) $request->userAgent(), 2000, ''),
            'landing_path' => Str::limit('/'.ltrim($request->path(), '/'), 490, ''),
        ]);
    }

    public function claim(User $referred, ?string $code = null, ?string $visitorUuid = null): ?Referral
    {
        if (! $this->isEnabled() || $referred->isStaff()) {
            return null;
        }

        $referrer = $code ? $this->findReferrer($code) : null;
        if ($referrer === null || $referrer->id === $referred->id) {
            return null;
        }

        return DB::transaction(function () use ($referred, $referrer, $visitorUuid): ?Referral {
            if (Referral::where('referred_user_id', $referred->id)->exists()) {
                return null;
            }

            $referral = Referral::create([
                'referrer_id' => $referrer->id,
                'referred_user_id' => $referred->id,
                'code' => $referrer->referral_code,
                'status' => Referral::STATUS_PENDING,
            ]);

            ReferralClick::where('referrer_id', $referrer->id)
                ->whereNull('converted_at')
                ->where(function ($query) use ($referred, $visitorUuid): void {
                    $query->where('user_id', $referred->id);
                    if ($visitorUuid !== null && $visitorUuid !== '') {
                        $query->orWhere('visitor_uuid', $visitorUuid);
                    }
                })
                ->update(['referral_id' => $referral->id, 'converted_at' => now()]);

            return $referral;
        }, 3);
    }

    public function attributeExistingUser(Request $request, User $user, string $code, ?string $visitorUuid = null): ?Referral
    {
        if ($user->isStaff() || $user->referralReceived()->exists()) {
            return null;
        }

        if ($user->enrollments()->confirmedPayment()->exists()) {
            return null;
        }

        return $this->claim($user, $code, $visitorUuid);
    }

    public function rewardForEnrollment(Enrollment $enrollment): ?ReferralCommission
    {
        $settings = $this->settings();
        if (! $settings->enabled) {
            return null;
        }

        if (! in_array($enrollment->payment_status, ['paid', 'partially_refunded'], true) || $enrollment->paid_at === null) {
            return null;
        }

        $referral = Referral::where('referred_user_id', $enrollment->user_id)->first();
        if ($referral === null) {
            return null;
        }

        return DB::transaction(function () use ($referral, $enrollment, $settings): ?ReferralCommission {
            $referral = Referral::whereKey($referral->id)->lockForUpdate()->first();
            if ($referral === null) {
                return null;
            }

            $existing = ReferralCommission::where('enrollment_id', $enrollment->id)->get();
            if ($existing->isNotEmpty()) {
                return $existing->firstWhere('level', 1) ?? $existing->first();
            }

            if ($settings->first_purchase_only
                && ReferralCommission::where('referral_id', $referral->id)
                    ->where('status', '!=', ReferralCommission::STATUS_CANCELLED)
                    ->exists()) {
                return null;
            }

            $total = (int) ($enrollment->payment_amount_minor ?? $enrollment->amount_cents);
            $refunded = (int) ($enrollment->refunded_amount_minor ?? 0);
            $base = max(0, $total - $refunded);
            if ($base <= 0) {
                return null;
            }

            $currency = strtolower((string) ($enrollment->payment_currency ?? $enrollment->currency));
            $availableAt = now()->addDays((int) $settings->hold_days);
            $maxLevel = $settings->tree_enabled ? max(1, (int) $settings->tree_depth) : 1;
            $currentReferrer = $referral->referrer;
            $visited = [$enrollment->user_id => true];
            $created = [];
            $level = 1;

            while ($currentReferrer !== null && $level <= $maxLevel) {
                if (isset($visited[$currentReferrer->id])) {
                    break;
                }
                $visited[$currentReferrer->id] = true;

                if ($currentReferrer->role !== 'admin' && $currentReferrer->disabled_at === null) {
                    $percent = $level === 1 ? (float) $settings->commission_percent : (float) $settings->tree_percent;
                    $amount = (int) round($base * $percent / 100);

                    if ($amount > 0) {
                        $created[] = ReferralCommission::create([
                            'referral_id' => $referral->id,
                            'level' => $level,
                            'referrer_id' => $currentReferrer->id,
                            'referred_user_id' => $enrollment->user_id,
                            'enrollment_id' => $enrollment->id,
                            'base_amount_minor' => $base,
                            'amount_minor' => $amount,
                            'currency' => $currency,
                            'commission_percent' => $percent,
                            'status' => ReferralCommission::STATUS_PENDING,
                            'available_at' => $availableAt,
                        ]);
                    }
                }

                $upstream = Referral::where('referred_user_id', $currentReferrer->id)
                    ->where('status', '!=', Referral::STATUS_CANCELLED)
                    ->first();
                if ($upstream === null) {
                    break;
                }

                $currentReferrer = $upstream->referrer;
                $level++;
            }

            if ($created === []) {
                return null;
            }

            $referral->forceFill([
                'status' => Referral::STATUS_QUALIFIED,
                'qualified_at' => $referral->qualified_at ?? now(),
            ])->save();

            return $created[0];
        }, 3);
    }

    public function reverseForEnrollment(Enrollment $enrollment): void
    {
        DB::transaction(function () use ($enrollment): void {
            $commissions = ReferralCommission::where('enrollment_id', $enrollment->id)->lockForUpdate()->get();
            if ($commissions->isEmpty()) {
                return;
            }

            $total = (int) ($enrollment->payment_amount_minor ?? $enrollment->amount_cents);
            $refunded = (int) ($enrollment->refunded_amount_minor ?? 0);
            $net = max(0, $total - $refunded);
            $full = $net <= 0 || $enrollment->payment_status === 'refunded' || $enrollment->status === Enrollment::STATUS_REFUNDED;

            foreach ($commissions as $commission) {
                if ($commission->status === ReferralCommission::STATUS_CANCELLED) {
                    continue;
                }

                if ($full) {
                    $commission->forceFill([
                        'status' => ReferralCommission::STATUS_CANCELLED,
                        'amount_minor' => 0,
                        'note' => 'Annulée après remboursement.',
                    ])->save();

                    continue;
                }

                $commission->forceFill([
                    'base_amount_minor' => $net,
                    'amount_minor' => (int) round($net * (float) $commission->commission_percent / 100),
                ])->save();
            }
        }, 3);
    }

    public function maturePending(): int
    {
        return ReferralCommission::where('status', ReferralCommission::STATUS_PENDING)
            ->where(fn ($query) => $query->whereNull('available_at')->orWhere('available_at', '<=', now()))
            ->update([
                'status' => ReferralCommission::STATUS_APPROVED,
                'approved_at' => now(),
            ]);
    }
}
