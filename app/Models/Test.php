<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Test extends Model
{
    public const SKILL_LABELS = [
        'listening' => 'Compréhension orale',
        'reading' => 'Compréhension écrite',
        'grammar' => 'Structures de la langue',
    ];

    protected $fillable = [
        'slug', 'title', 'skill', 'description', 'duration_minutes',
        'level', 'pass_score', 'published', 'sort', 'restricted_to_plans', 'pcloud_quiz_id', 'revision_of_id',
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
        if ($user->isAdmin() || $user->enrollments()->active()->confirmedPayment()->exists()) {
            return $query;
        }

        $eligiblePlans = $user->enrollments()->active()->select('plan_id');

        return $query->where(fn (Builder $tests) => $tests
            ->where('restricted_to_plans', false)
            ->orWhereHas('plans', fn (Builder $plans) => $plans->whereIn('plans.id', $eligiblePlans)));
    }

    public function questions(): HasMany
    {
        return $this->bankQuestions()->where('available', true);
    }

    public function bankQuestions(): HasMany
    {
        return $this->hasMany(Question::class)->chaperone()->orderBy('position');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(Attempt::class);
    }

    public function scopePublished($query)
    {
        return $query->where('published', true);
    }

    public function isTrial(): bool
    {
        return $this->pcloud_quiz_id === null
            && preg_match('~\Acomprehension-(?:orale|ecrite)-[1-3]\z~', (string) $this->slug) === 1;
    }

    public function skillLabel(): string
    {
        return self::SKILL_LABELS[$this->skill] ?? ucfirst($this->skill);
    }
}
