<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Attempt extends Model
{
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_SUBMITTED = 'submitted';

    public const GRADE_PENDING = 'pending';
    public const GRADE_GRADED = 'graded';

    protected $fillable = [
        'user_id', 'test_id', 'enrollment_id', 'section', 'status', 'started_at', 'submitted_at',
        'completed_at', 'score', 'total', 'correct_count', 'cefr', 'nclc', 'task_grades',
        'grade_status', 'grading_source', 'duration_seconds',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'submitted_at' => 'datetime',
            'completed_at' => 'datetime',
            'score' => 'integer',
            'total' => 'integer',
            'correct_count' => 'integer',
            'task_grades' => 'array',
        ];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function test(): BelongsTo
    {
        return $this->belongsTo(Test::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(Answer::class);
    }

    public function isSubmitted(): bool
    {
        return $this->status === self::STATUS_SUBMITTED;
    }

    public function scorePercent(): ?int
    {
        if ($this->total === null || $this->total === 0 || $this->score === null) {
            return null;
        }

        return (int) round($this->score / $this->total * 100);
    }

    public function isPendingGrading(): bool
    {
        return $this->isSubmitted()
            && ($this->grade_status === self::GRADE_PENDING || $this->score === null);
    }

    public function isExpression(): bool
    {
        return in_array($this->section, ['EE', 'EO'], true)
            || ($this->section === null && $this->test !== null && $this->test->isExpression());
    }

    public function completedAt()
    {
        return $this->completed_at ?? $this->submitted_at;
    }
}
