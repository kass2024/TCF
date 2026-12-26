<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferralCommission extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_PAID = 'paid';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUSES = [
        'pending' => 'En attente',
        'approved' => 'Validée',
        'paid' => 'Payée',
        'cancelled' => 'Annulée',
    ];

    protected $fillable = [
        'referral_id', 'level', 'referrer_id', 'referred_user_id', 'enrollment_id',
        'base_amount_minor', 'amount_minor', 'currency', 'commission_percent',
        'status', 'available_at', 'approved_at', 'paid_at', 'note',
    ];

    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'base_amount_minor' => 'integer',
            'amount_minor' => 'integer',
            'commission_percent' => 'float',
            'available_at' => 'datetime',
            'approved_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function levelLabel(): string
    {
        return $this->level <= 1 ? 'Direct' : 'Niveau '.$this->level;
    }

    public function referral(): BelongsTo
    {
        return $this->belongsTo(Referral::class);
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referrer_id');
    }

    public function referredUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_user_id');
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function formattedAmount(): string
    {
        return Enrollment::formatMoney($this->amount_minor, $this->currency);
    }
}
