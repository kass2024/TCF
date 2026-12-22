<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Carbon;

final class FreeTrial
{
    public const HOURS = 72;

    public const QUESTION_LIMIT = 5;

    public const EXPIRED_MESSAGE = 'Votre essai gratuit de 72 heures est terminé. Choisissez et payez un forfait pour continuer à utiliser votre compte.';

    public static function endsAt(User $user): ?Carbon
    {
        return $user->created_at?->copy()->addHours(self::HOURS);
    }

    public static function appliesTo(User $user): bool
    {
        return ! $user->isStaff() && $user->activeEnrollment() === null;
    }

    public static function hasExpired(User $user): bool
    {
        if (! self::appliesTo($user)) {
            return false;
        }

        $endsAt = self::endsAt($user);

        return $endsAt !== null && $endsAt->lessThanOrEqualTo(now());
    }

    public static function remainingLabel(User $user): string
    {
        $endsAt = self::endsAt($user);
        if ($endsAt === null || $endsAt->lessThanOrEqualTo(now())) {
            return 'Essai terminé';
        }

        $seconds = (int) now()->diffInSeconds($endsAt);
        $hours = intdiv($seconds, 3600);
        $minutes = intdiv($seconds % 3600, 60);
        $secs = $seconds % 60;

        return sprintf('%02d h %02d min %02d s', $hours, $minutes, $secs);
    }
}
