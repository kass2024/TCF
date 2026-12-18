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

        $questions = $attempt->test->questions->map(function ($question) use ($answers, $submitted) {
            $answer = $answers->get($question->id);
            $correct = $question->options->firstWhere('is_correct', true);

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
            ];

            if ($submitted) {
                $payload['is_correct'] = $answer?->is_correct;
                $payload['correct_option_id'] = $correct?->id;
                $payload['correct_label'] = $correct?->label;
                $payload['correct_text'] = $correct?->text;
                $payload['explanation'] = $question->explanation;
            }

            return $payload;
        })->values();

        return [
            'id' => $attempt->id,
            'status' => $attempt->status,
            'started_at' => $attempt->started_at?->toIso8601String(),
            'submitted_at' => $attempt->submitted_at?->toIso8601String(),
            'score' => $attempt->score,
            'total' => $attempt->total,
            'score_percent' => $attempt->scorePercent(),
            'duration_seconds' => $attempt->duration_seconds,
            'test' => self::summary($attempt->test),
            'questions' => $questions,
        ];
    }
}
