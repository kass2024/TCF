<?php

namespace App\Services;

use App\Models\Attempt;
use App\Services\Grading\ExpressionGrader;
use App\Support\TcfScoring;

class TcfResultService
{
    public function __construct(private readonly ExpressionGrader $grader)
    {
    }

    public function submit(
        Attempt $attempt,
        ?array $taskGrades = null,
        ?int $finalGrade = null,
        ?string $source = null,
    ): Attempt {
        $attempt->loadMissing(['test.questions.options', 'answers']);

        if ($attempt->isSubmitted()) {
            return $attempt;
        }

        if ($attempt->test->isExpression()) {
            $attempt->forceFill([
                'section' => $attempt->test->section(),
                'status' => Attempt::STATUS_SUBMITTED,
                'submitted_at' => now(),
                'completed_at' => now(),
                'score' => null,
                'total' => (int) config('tcf_results.expression.max', 20),
                'correct_count' => null,
                'cefr' => null,
                'nclc' => null,
                'grade_status' => Attempt::GRADE_PENDING,
                'grading_source' => null,
                'duration_seconds' => $this->usedSeconds($attempt),
            ])->save();

            if ($taskGrades !== null) {
                return $this->grader->grade($attempt, $taskGrades, $finalGrade, $source);
            }

            return $attempt->refresh();
        }

        $questions = $attempt->test->questions->values();
        $answers = $attempt->answers->keyBy('question_id');
        $weights = $attempt->test->scoringBands();
        $key = [];
        $selected = [];
        $correctPositions = [];
        $correctCount = 0;

        foreach ($questions as $question) {
            $correct = $question->options->firstWhere('is_correct', true);
            $answer = $answers->get($question->id);
            $isCorrect = $answer !== null && $correct !== null && (int) $answer->option_id === (int) $correct->id;

            if ($answer !== null) {
                $answer->forceFill(['is_correct' => $isCorrect])->save();
            }

            $key[$question->id] = $correct?->id;
            $selected[$question->id] = $answer?->option_id;

            if ($isCorrect) {
                $correctCount++;
                $correctPositions[] = $question->position;
            }
        }

        $score = TcfScoring::scoreQcm($selected, $key, $weights);
        $total = TcfScoring::maxScoreForCount($questions->count(), $weights);
        $section = $attempt->test->section();
        $skill = $attempt->test->skill;

        $attempt->forceFill([
            'section' => $section,
            'status' => Attempt::STATUS_SUBMITTED,
            'submitted_at' => now(),
            'completed_at' => now(),
            'score' => $score,
            'total' => $total,
            'correct_count' => $correctCount,
            'cefr' => TcfScoring::cefrQcm($score),
            'nclc' => (string) TcfScoring::nclc($skill, $score),
            'grade_status' => Attempt::GRADE_GRADED,
            'grading_source' => 'auto',
            'duration_seconds' => $this->usedSeconds($attempt),
        ])->save();

        return $attempt->refresh();
    }

    public function autoSubmitIfExpired(Attempt $attempt): Attempt
    {
        if (! $attempt->isSubmitted() && $this->isExpired($attempt)) {
            return $this->submit($attempt);
        }

        return $attempt;
    }

    public function isExpired(Attempt $attempt): bool
    {
        $attempt->loadMissing('test');

        if ($attempt->test === null) {
            return false;
        }

        $deadline = $attempt->started_at->copy()->addMinutes((int) $attempt->test->duration_minutes);

        return now()->greaterThanOrEqualTo($deadline);
    }

    private function usedSeconds(Attempt $attempt): int
    {
        $elapsed = (int) max(0, $attempt->started_at->diffInSeconds(now()));
        $allowed = (int) $attempt->test->duration_minutes * 60;

        return $allowed > 0 ? min($elapsed, $allowed) : $elapsed;
    }
}
