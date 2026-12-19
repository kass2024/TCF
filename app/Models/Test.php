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
        'writing' => 'Expression écrite',
        'speaking' => 'Expression orale',
        'grammar' => 'Structures de la langue',
    ];

    protected $fillable = [
        'slug', 'title', 'skill', 'description', 'duration_minutes',
        'level', 'pass_score', 'scoring_weights', 'published', 'sort',
        'restricted_to_plans', 'pcloud_quiz_id', 'revision_of_id',
    ];

    protected function casts(): array
    {
        return [
            'published' => 'boolean',
            'restricted_to_plans' => 'boolean',
            'duration_minutes' => 'integer',
            'pass_score' => 'integer',
            'scoring_weights' => 'array',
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

    public function section(): string
    {
        return \App\Support\TcfScoring::section($this->skill);
    }

    public function isExpression(): bool
    {
        return \App\Support\TcfScoring::isExpressionSkill($this->skill);
    }

    public function scoringBands(): array
    {
        return \App\Support\TcfScoring::normalizeWeights(
            $this->scoring_weights
                ?? config('tcf_results.test_overrides.'.$this->slug)
                ?? \App\Support\TcfScoring::weights()
        );
    }
}
