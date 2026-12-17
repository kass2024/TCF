<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Test extends Model
{
    protected $fillable = [
        'slug', 'title', 'skill', 'description', 'duration_minutes',
        'level', 'pass_score', 'published', 'sort', 'restricted_to_plans',
    ];

    protected function casts(): array
    {
        return [
            'published' => 'boolean',
            'restricted_to_plans' => 'boolean',
            'duration_minutes' => 'integer',
            'pass_score' => 'integer',
        ];
    }

    public function plans(): BelongsToMany
    {
        return $this->belongsToMany(Plan::class);
    }

    public function scopeAvailableTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }

        $eligiblePlans = $user->enrollments()->active()->select('plan_id');

        return $query->where(fn (Builder $tests) => $tests
            ->where('restricted_to_plans', false)
            ->orWhereHas('plans', fn (Builder $plans) => $plans->whereIn('plans.id', $eligiblePlans)));
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('position');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(Attempt::class);
    }

    public function scopePublished($query)
    {
        return $query->where('published', true);
    }

    public function skillLabel(): string
    {
        return match ($this->skill) {
            'listening' => 'Compréhension orale',
            'reading' => 'Compréhension écrite',
            'grammar' => 'Structures de la langue',
            default => ucfirst($this->skill),
        };
    }
}
