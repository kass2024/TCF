<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Enrollment extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_CANCELLED = 'cancelled';
    public const STATUS_REFUNDED = 'refunded';

    public const PAYMENT_STATUSES = [
        'pending' => 'En attente', 'paid' => 'Payé', 'failed' => 'Échoué',
        'cancelled' => 'Annulé', 'refunded' => 'Remboursé', 'partially_refunded' => 'Remboursé en partie',
    ];

    protected $fillable = [
        'user_id', 'plan_id', 'upgrade_from_id', 'status', 'amount_cents', 'currency',
        'starts_at', 'expires_at', 'stripe_checkout_session_id', 'dodo_checkout_session_id',
        'stripe_payment_intent_id', 'stripe_customer_id', 'metadata',
        'payment_provider', 'payment_status', 'payment_mode', 'payment_currency',
        'payment_amount_minor', 'refunded_amount_minor', 'provider_reference', 'paid_at',
        'lessons_total', 'lessons_remaining', 'lesson_minutes',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'metadata' => 'array',
            'amount_cents' => 'integer',
            'payment_amount_minor' => 'integer',
            'refunded_amount_minor' => 'integer',
            'paid_at' => 'datetime',
            'invoice_emailed_at' => 'datetime',
            'lessons_total' => 'integer',
            'lessons_remaining' => 'integer',
            'lesson_minutes' => 'integer',
        ];
    }

    public static function formatMoney(int $amount, string $currency): string
    {
        $currency = strtoupper($currency);
        $zeroDecimal = ['BIF', 'CLP', 'DJF', 'GNF', 'JPY', 'KMF', 'KRW', 'MGA', 'PYG', 'RWF', 'UGX', 'VND', 'VUV', 'XAF', 'XOF', 'XPF'];
        $threeDecimal = ['BHD', 'IQD', 'JOD', 'KWD', 'LYD', 'OMR', 'TND'];

        if (in_array($currency, $zeroDecimal, true)) {
            return number_format($amount, 0, ',', ' ').' '.$currency;
        }

        if (in_array($currency, $threeDecimal, true)) {
            return number_format(round($amount / 1000, 1), 1, ',', ' ').' '.$currency;
        }

        return number_format(round($amount / 100, 1), 1, ',', ' ').' '.$currency;
    }

    public function paymentReference(): ?string
    {
        return $this->provider_reference ?? $this->stripe_payment_intent_id ?? $this->dodo_checkout_session_id ?? $this->stripe_checkout_session_id;
    }

    public function isInvoiceEligible(): bool
    {
        return in_array($this->payment_status, ['paid', 'partially_refunded', 'refunded'], true);
    }

    public function invoiceNumber(): string
    {
        $date = $this->paid_at ?? $this->starts_at ?? $this->created_at ?? now();

        return sprintf('FAC-%s-%06d', $date->format('Y'), $this->id);
    }

    public function paymentProviderLabel(): string
    {
        return match ($this->payment_provider) {
            'dodo' => 'Dodo Payments',
            'mopay' => 'MoPay',
            'stripe' => 'Carte bancaire',
            'promo' => 'Code promo',
            default => 'Paiement',
        };
    }

    public function attempts(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Attempt::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function previousEnrollment(): BelongsTo
    {
        return $this->belongsTo(self::class, 'upgrade_from_id');
    }

    public function lessonSessions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(\App\Models\LessonSession::class)->orderByDesc('scheduled_at')->orderByDesc('id');
    }

    public function isFormation(): bool
    {
        return $this->plan?->isFormation() ?? false;
    }

    public function isExpiredPackage(): bool
    {
        return $this->status === self::STATUS_EXPIRED
            || ($this->expires_at !== null && $this->expires_at->isPast());
    }

    public function scopeOpenPayment(Builder $query): Builder
    {
        return $query->where('payment_status', 'pending')->where(fn (Builder $open) => $open
            ->whereNotNull('stripe_checkout_session_id')
            ->orWhereNotNull('dodo_checkout_session_id')
            ->orWhereNotNull('provider_reference')
            ->orWhere('created_at', '>=', now()->subMinutes(2)));
    }

    public function scopeConfirmedPayment(Builder $query): Builder
    {
        return $query->whereIn('payment_status', ['paid', 'partially_refunded']);
    }

    public function scopeAwaitingPayment(Builder $query): Builder
    {
        return $query->where('payment_status', 'pending')->where(function (Builder $query): void {
            $query->where(function (Builder $identified): void {
                $identified->where(fn (Builder $reference) => $reference->whereNotNull('stripe_checkout_session_id')->orWhereNotNull('dodo_checkout_session_id')->orWhereNotNull('provider_reference'))
                    ->where('created_at', '>=', now()->subDay());
            })->orWhere('created_at', '>=', now()->subMinutes(2));
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE)
            ->where(function (Builder $query) {
                $query->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });
    }

    public function isCurrentlyActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE
            && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    public function effectiveStatus(): string
    {
        if ($this->status === self::STATUS_ACTIVE && $this->expires_at !== null && $this->expires_at->isPast()) {
            return self::STATUS_EXPIRED;
        }

        return $this->status;
    }
}
