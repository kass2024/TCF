<?php

namespace App\Support;

use App\Models\Attempt;
use App\Models\Test;

class TestPresenter
{
    public static function summary(Test $test): array
    {
        return [
            'slug' => $test->slug,
            'title' => $test->title,
            'skill' => $test->skill,
            'section' => TcfScoring::section($test->skill),
            'skill_label' => $test->skillLabel(),
            'description' => $test->description,
            'duration_minutes' => $test->duration_minutes,
            'level' => $test->level,
            'pass_score' => $test->pass_score,
            'question_count' => $test->questions_count ?? $test->questions->count(),
        ];
    }

    public static function withQuestions(Test $test): array
    {
        return [
            ...self::summary($test),
            'questions' => $test->questions->map(fn ($question) => [
                'id' => $question->id,
                'position' => $question->position,
                'prompt' => $question->prompt,
                'document' => $question->document,
                'audio_script' => $question->audio_script,
                'image' => $question->imageSource(),
                'audio' => $question->audioSource(),
                'options' => $question->options->map(fn ($option) => [
                    'id' => $option->id,
                    'label' => $option->label,
                    'text' => $option->text,
                ])->values(),
            ])->values(),
        ];
    }

    public static function attempt(Attempt $attempt): array
    {
        $attempt->loadMissing(['test.questions.options', 'answers']);

        $submitted = $attempt->isSubmitted();
        $answers = $attempt->answers->keyBy('question_id');
        $section = $attempt->section ?? $attempt->test?->section() ?? TcfScoring::section((string) $attempt->test?->skill);
        $isExpression = in_array($section, ['EE', 'EO'], true) || (bool) $attempt->test?->isExpression();
        $pending = $submitted && ($attempt->grade_status === Attempt::GRADE_PENDING
            || ($isExpression && $attempt->score === null));
        $skill = (string) ($attempt->test?->skill ?? 'reading');

        $questions = $attempt->test->questions->map(function ($question) use ($answers, $submitted) {
            $answer = $answers->get($question->id);
            $correct = $question->options->firstWhere('is_correct', true);
            $selected = $answer !== null ? $question->options->firstWhere('id', $answer->option_id) : null;

            $payload = [
                'id' => $question->id,
                'position' => $question->position,
                'prompt' => $question->prompt,
                'document' => $question->document,
                'audio_script' => $question->audio_script,
                'image' => $question->imageSource(),
                'audio' => $question->audioSource(),
                'options' => $question->options->map(fn ($option) => [
                    'id' => $option->id,
                    'label' => $option->label,
                    'text' => $option->text,
                ])->values(),
                'selected_option_id' => $answer?->option_id,
                'selected_label' => $selected?->label,
                'selected_text' => $selected?->text,
            ];

            if ($submitted) {
                $payload['is_correct'] = $answer !== null
                    && $correct !== null
                    && (int) $answer->option_id === (int) $correct->id;
                $payload['correct_option_id'] = $correct?->id;
                $payload['correct_label'] = $correct?->label;
                $payload['correct_text'] = $correct?->text;
                $payload['explanation'] = $question->explanation;
            }

            return $payload;
        })->values();

        $score = $attempt->score;
        $total = $attempt->total;
        $correctCount = $attempt->correct_count;
        $cefr = $attempt->cefr;
        $nclc = $attempt->nclc;
        $bands = [];

        if ($submitted && ! $isExpression) {
            $correctPositions = $questions
                ->filter(fn ($question) => $question['is_correct'] === true)
                ->pluck('position')
                ->all();

            if ($correctCount === null) {
                $correctCount = count($correctPositions);
            }

            if ($score === null) {
                $score = 0;
            }

            if ($total === null || $total === 0) {
                $total = TcfScoring::maxScoreForCount($questions->count(), $attempt->test?->scoringBands());
            }

            if ($cefr === null) {
                $cefr = TcfScoring::cefrQcm((int) $score);
            }

            if ($nclc === null) {
                $nclc = (string) TcfScoring::nclc($skill, (int) $score);
            }

            if ($attempt->test !== null) {
                $bands = TcfScoring::bandBreakdown(
                    $correctPositions,
                    $questions->count(),
                    $attempt->test->scoringBands(),
                );
            }
        }

        $gaps = $submitted && $score !== null
            ? TcfScoring::gapToNext($skill, (int) $score)
            : null;
        $nclcNumber = TcfScoring::nclcValue($nclc);
        $targetNclc = (int) config('tcf_results.target_nclc', 7);

        return [
            'id' => $attempt->id,
            'status' => $attempt->status,
            'section' => $section,
            'section_label' => TcfScoring::sectionLabel($skill),
            'skill' => $skill,
            'is_expression' => $isExpression,
            'is_pending' => $pending,
            'grade_status' => $attempt->grade_status,
            'grading_source' => $attempt->grading_source,
            'task_grades' => $attempt->task_grades ?? [],
            'started_at' => $attempt->started_at?->toIso8601String(),
            'submitted_at' => ($attempt->completed_at ?? $attempt->submitted_at)?->toIso8601String(),
            'completed_at' => ($attempt->completed_at ?? $attempt->submitted_at)?->toIso8601String(),
            'score' => $score,
            'total' => $total,
            'correct_count' => $correctCount,
            'cefr' => $cefr,
            'nclc' => $nclc,
            'score_percent' => $attempt->scorePercent(),
            'duration_seconds' => $attempt->duration_seconds,
            'time_allowed_seconds' => $attempt->test !== null ? (int) $attempt->test->duration_minutes * 60 : null,
            'bands' => $bands,
            'gaps' => $gaps,
            'target_nclc' => $targetNclc,
            'target_nclc_met' => $nclcNumber >= $targetNclc,
            'disclaimer' => (string) config('tcf_results.disclaimer'),
            'result_url' => $attempt->exists ? route('member.result', $attempt) : null,
            'certificate_url' => $attempt->exists && ! $pending ? route('member.certificate', $attempt) : null,
            'test_url' => $attempt->test !== null ? route('tests.show', $attempt->test->slug) : null,
            'next_test_url' => self::nextTestUrl($attempt->test),
            'profile_url' => route('member.profile'),
            'test' => $attempt->test !== null ? self::summary($attempt->test) : null,
            'questions' => $questions,
        ];
    }

    private static function nextTestUrl(?Test $test): string
    {
        if ($test !== null) {
            $next = Test::published()
                ->where('skill', $test->skill)
                ->where('id', '!=', $test->id)
                ->where(function ($query) use ($test) {
                    $query->where('sort', '>', $test->sort)
                        ->orWhere(function ($query) use ($test) {
                            $query->where('sort', $test->sort)->where('id', '>', $test->id);
                        });
                })
                ->orderBy('sort')->orderBy('id')->first();

            if ($next !== null) {
                return route('tests.show', $next->slug);
            }
        }

        return route('member.tests');
    }
}
