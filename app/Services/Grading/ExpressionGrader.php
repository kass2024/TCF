<?php

namespace App\Services\Grading;

use App\Models\Attempt;
use InvalidArgumentException;

class ExpressionGrader
{
    public function grade(
        Attempt $attempt,
        array $taskGrades,
        ?int $finalGrade = null,
        ?string $source = null,
    ): Attempt {
        $source ??= (string) config('tcf_results.expression.default_source', 'human');
        $allowed = config('tcf_results.expression.sources', ['human', 'ai_rubric']);

        if (! in_array($source, $allowed, true)) {
            throw new InvalidArgumentException('Source de correction inconnue : '.$source);
        }

        if (count($taskGrades) !== (int) config('tcf_results.expression.tasks', 3)) {
            throw new InvalidArgumentException('Les trois notes de tâche sont requises.');
        }

        $tasks = array_values(array_map(
            fn ($grade) => max(0, min((int) config('tcf_results.expression.max', 20), (int) $grade)),
            $taskGrades,
        ));

        $max = (int) config('tcf_results.expression.max', 20);
        $final = $finalGrade ?? (int) round(array_sum($tasks) / count($tasks));
        $final = max(0, min($max, $final));

        $attempt->loadMissing('test');
        $section = $attempt->section ?: $attempt->test?->section() ?: 'EE';
        $cefr = \App\Support\TcfScoring::cefrExpression($final);
        $nclc = \App\Support\TcfScoring::nclc($section, $final);
        $submitted = $attempt->submitted_at ?? now();

        $attempt->forceFill([
            'section' => $section,
            'status' => Attempt::STATUS_SUBMITTED,
            'submitted_at' => $attempt->submitted_at ?? $submitted,
            'completed_at' => $attempt->completed_at ?? $submitted,
            'score' => $final,
            'total' => $max,
            'correct_count' => null,
            'cefr' => $cefr,
            'nclc' => (string) $nclc,
            'task_grades' => $tasks,
            'grade_status' => Attempt::GRADE_GRADED,
            'grading_source' => $source,
        ])->save();

        return $attempt->refresh();
    }
}
