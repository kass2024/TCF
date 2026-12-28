<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    public const MAX_DURATION_DAYS = 65535;

    protected $fillable = [
        'slug', 'name', 'group_key', 'price_cents', 'currency',
        'duration_days', 'duration_label', 'usage_limit', 'lessons_count',
        'lesson_minutes', 'description', 'features', 'popular', 'active', 'sort',
    ];

    protected function casts(): array
    {
        return [
            'features' => 'array',
            'active' => 'boolean',
            'popular' => 'boolean',
            'price_cents' => 'integer',
            'duration_days' => 'integer',
            'lessons_count' => 'integer',
            'lesson_minutes' => 'integer',
        ];
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function tests(): BelongsToMany
    {
        return $this->belongsToMany(Test::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function canBePurchased(?Enrollment $current = null): bool
    {
        if (! $this->active) {
            return false;
        }

        if ($current === null) {
            return true;
        }

        $currentGroup = $current->plan?->group_key === 'simulateur' ? 'entrainement' : $current->plan?->group_key;
        $thisGroup = $this->group_key === 'simulateur' ? 'entrainement' : $this->group_key;
        if ($currentGroup !== $thisGroup) {
            return true;
        }

        return $this->id !== $current->plan_id
            && strcasecmp($this->currency, $current->plan->currency) === 0
            && $this->price_cents > $current->plan->price_cents;
    }

    public function accessDurationLabel(): string
    {
        return match ($this->duration_days) {
            0 => 'Sans limite de durée',
            1 => '1 jour',
            default => $this->duration_days.' jours',
        };
    }

    public function changeAccessDuration(int $days): void
    {
        if ($this->duration_days === $days) {
            return;
        }

        $previous = $this->duration_label;
        $this->duration_days = $days;
        $this->duration_label = $this->accessDurationLabel();
        $duration = $this->duration_label;

        if ($previous !== null && $this->features !== null && $this->usage_limit === null) {
            $this->features = array_map(fn (string $feature): string => match ($feature) {
                'Durée de la formation : '.$previous.' (extensive), du lundi au samedi.' =>
                    'Durée de la formation : '.$duration.' (extensive), du lundi au samedi.',
                'Accès : '.$previous.'.' => 'Accès : '.$duration.'.',
                default => $feature,
            }, $this->features);
        }
    }

    public static function formatPrice(int $cents): string
    {
        return number_format(round($cents / 100, 1), 1, ',', ' ');
    }

    public function getFormattedPriceAttribute(): string
    {
        return self::formatPrice((int) $this->price_cents);
    }

    public function isFormation(): bool
    {
        return $this->group_key === 'formations';
    }
}
