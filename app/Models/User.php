<?php

namespace App\Models;

use App\Notifications\ResetPasswordNotification;
use App\Services\Referrals\ReferralService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'phone', 'password', 'role', 'referral_code'];

    protected $hidden = ['password', 'remember_token', 'active_session_id'];

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            if ($user->referral_code === null || $user->referral_code === '') {
                $user->referral_code = app(ReferralService::class)->generateUniqueCode();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'email_verified_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'disabled_at' => 'datetime',
        ];
    }

    public function isDisabled(): bool
    {
        return $this->disabled_at !== null;
    }

    public function hasActivePaidAccess(): bool
    {
        return $this->activePaidEnrollment() !== null;
    }

    public function isPlatformCustomer(): bool
    {
        return ! $this->referralReceived()->exists();
    }

    public function avatarUrl(): ?string
    {
        if (! is_string($this->avatar_path) || $this->avatar_path === '') {
            return null;
        }

        return route('avatars.show', [
            'user' => $this,
            'v' => substr(md5($this->avatar_path), 0, 10),
        ]);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isTeacher(): bool
    {
        return $this->role === 'teacher';
    }

    public function isStaff(): bool
    {
        return $this->isAdmin() || $this->isTeacher();
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(Attempt::class);
    }

    public function referralsMade(): HasMany
    {
        return $this->hasMany(Referral::class, 'referrer_id');
    }

    public function referralReceived(): HasOne
    {
        return $this->hasOne(Referral::class, 'referred_user_id');
    }

    public function referralCommissions(): HasMany
    {
        return $this->hasMany(ReferralCommission::class, 'referrer_id');
    }

    public function devices(): HasMany
    {
        return $this->hasMany(UserDevice::class);
    }

    public function activeEnrollment(?Test $test = null): ?Enrollment
    {
        $enrollments = $this->enrollments()->active()->latest('starts_at')->latest('id');

        if ($test?->restricted_to_plans) {
            $enrollments->where(fn (Builder $eligible) => $eligible
                ->whereIn('plan_id', $test->plans()->select('plans.id'))
                ->orWhere(fn (Builder $paid) => $paid->confirmedPayment()));
        }

        return $enrollments->first();
    }

    public function activePaidEnrollment(?Test $test = null): ?Enrollment
    {
        $enrollments = $this->enrollments()->active()->confirmedPayment()->latest('starts_at')->latest('id');

        if ($test?->restricted_to_plans) {
            $enrollments->where(fn (Builder $eligible) => $eligible
                ->whereIn('plan_id', $test->plans()->select('plans.id'))
                ->orWhere(fn (Builder $paid) => $paid->confirmedPayment()));
        }

        return $enrollments->first();
    }

    public function hasPlatformAccess(): bool
    {
        return $this->isAdmin() || $this->activePaidEnrollment() !== null;
    }
}
