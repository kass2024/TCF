<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PaymentLink extends Model
{
    protected $fillable = ['user_id', 'plan_id', 'token', 'expires_at'];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
        ];
    }

    public static function issue(User $user, Plan $plan): self
    {
        $existing = static::query()
            ->where('user_id', $user->id)
            ->where('plan_id', $plan->id)
            ->where(fn (Builder $query) => $query->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->latest('id')
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        return static::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'token' => Str::random(48),
            'expires_at' => now()->addDays(30),
        ]);
    }

    public function isValid(): bool
    {
        return $this->expires_at === null || $this->expires_at->isFuture();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }
}
