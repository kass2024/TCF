<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    protected $fillable = [
        'slug', 'name', 'group_key', 'price_cents', 'currency',
        'duration_days', 'duration_label', 'usage_limit', 'features', 'active', 'sort',
    ];

    protected function casts(): array
    {
        return [
            'features' => 'array',
            'active' => 'boolean',
            'price_cents' => 'integer',
            'duration_days' => 'integer',
        ];
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('active', true);
    }

    public function scopeWithPracticeTests(Builder $query): Builder
    {
        $includedPlans = collect(config('tcf.groups.formations.plans', []))
            ->filter(fn (array $plan) => $plan['practice'] ?? false)->pluck('slug');

        return $query->where(fn (Builder $plan) => $plan->where('group_key', 'entrainement')->orWhereIn('slug', $includedPlans));
    }

    public function getFormattedPriceAttribute(): string
    {
        return number_format($this->price_cents / 100, 2, ',', ' ').' $';
    }
}
