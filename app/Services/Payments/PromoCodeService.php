<?php

namespace App\Services\Payments;

use App\Models\Enrollment;
use App\Models\Plan;
use App\Models\PromoCode;
use App\Models\User;
use App\Services\EnrollmentService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PromoCodeService
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(private readonly EnrollmentService $enrollments) {}

    public function generate(Plan $plan, ?string $assignedEmail = null, ?string $note = null, ?int $createdBy = null): PromoCode
    {
        do {
            $suffix = '';
            for ($i = 0; $i < 8; $i++) {
                $suffix .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
            $code = 'PROMO-'.$suffix;
        } while (PromoCode::where('code', $code)->exists());

        $email = is_string($assignedEmail) ? Str::lower(trim($assignedEmail)) : null;

        return PromoCode::create([
            'code' => $code,
            'plan_id' => $plan->id,
            'assigned_email' => $email !== '' ? $email : null,
            'note' => is_string($note) && trim($note) !== '' ? Str::limit(trim($note), 255, '') : null,
            'created_by' => $createdBy,
        ]);
    }

    public function normalize(string $code): string
    {
        return Str::upper(preg_replace('/[^A-Za-z0-9-]/', '', trim($code)) ?? '');
    }

    public function redeem(User $user, Plan $plan, string $code): Enrollment
    {
        if ($user->isStaff()) {
            throw ValidationException::withMessages([
                'promo_code' => 'Les comptes administrateurs ne peuvent pas utiliser de code promo.',
            ]);
        }

        if (! $plan->active || ! $plan->canBePurchased($user->activeEnrollment())) {
            throw ValidationException::withMessages([
                'promo_code' => 'Ce forfait ne peut pas être activé avec un code promo pour ce compte.',
            ]);
        }

        $normalized = $this->normalize($code);
        if ($normalized === '') {
            throw ValidationException::withMessages(['promo_code' => 'Saisissez un code promo.']);
        }

        return DB::transaction(function () use ($user, $plan, $normalized): Enrollment {
            $user = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            $promo = PromoCode::where('code', $normalized)->lockForUpdate()->first();

            if ($promo === null) {
                throw ValidationException::withMessages(['promo_code' => 'Ce code promo est invalide.']);
            }

            if ($promo->used_at !== null) {
                throw ValidationException::withMessages(['promo_code' => 'Ce code promo a déjà été utilisé.']);
            }

            if ((int) $promo->plan_id !== (int) $plan->id) {
                throw ValidationException::withMessages(['promo_code' => 'Ce code promo ne correspond pas à ce forfait.']);
            }

            if ($promo->assigned_email !== null && strcasecmp($promo->assigned_email, (string) $user->email) !== 0) {
                throw ValidationException::withMessages(['promo_code' => 'Ce code promo est réservé à un autre client.']);
            }

            $current = $user->activeEnrollment();
            if (! $plan->canBePurchased($current)) {
                throw ValidationException::withMessages(['promo_code' => 'Ce forfait ne peut pas être activé pour ce compte.']);
            }

            $enrollment = $user->enrollments()->create([
                'plan_id' => $plan->id,
                'upgrade_from_id' => $current?->id,
                'status' => Enrollment::STATUS_PENDING,
                'amount_cents' => $plan->price_cents,
                'currency' => $plan->currency,
                'payment_provider' => 'promo',
                'payment_status' => 'paid',
                'payment_mode' => 'promo',
                'payment_currency' => $plan->currency,
                'payment_amount_minor' => 0,
                'refunded_amount_minor' => 0,
                'provider_reference' => $promo->code,
                'paid_at' => now(),
                'metadata' => [
                    'group' => $plan->group_key,
                    'duration_days' => $plan->duration_days,
                    'promo_code' => $promo->code,
                ],
            ]);

            $enrollment = $this->enrollments->activate($enrollment);

            $promo->forceFill([
                'used_at' => now(),
                'used_by_user_id' => $user->id,
                'enrollment_id' => $enrollment->id,
            ])->save();

            return $enrollment;
        }, 3);
    }
}
