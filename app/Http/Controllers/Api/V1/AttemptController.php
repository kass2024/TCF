<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Answer;
use App\Models\Attempt;
use App\Models\Test;
use App\Services\TcfResultService;
use App\Support\TestPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AttemptController
{
    public function __construct(private readonly TcfResultService $results)
    {
    }

    public function index(Request $request): JsonResponse
    {
        $attempts = $request->user()->attempts()->with('test')->latest('started_at')->limit(50)->get();

        return response()->json([
            'data' => $attempts->map(fn (Attempt $attempt) => [
                'id' => $attempt->id,
                'status' => $attempt->status,
                'section' => $attempt->section,
                'score' => $attempt->score,
                'total' => $attempt->total,
                'correct_count' => $attempt->correct_count,
                'cefr' => $attempt->cefr,
                'nclc' => $attempt->nclc,
                'score_percent' => $attempt->scorePercent(),
                'started_at' => $attempt->started_at?->toIso8601String(),
                'submitted_at' => ($attempt->completed_at ?? $attempt->submitted_at)?->toIso8601String(),
                'test' => TestPresenter::summary($attempt->test),
            ])->values(),
        ]);
    }

    public function store(Request $request, Test $test): JsonResponse
    {
        $attempt = $request->user()->attempts()
            ->where('test_id', $test->id)
            ->where('status', Attempt::STATUS_IN_PROGRESS)
            ->latest('started_at')
            ->first();

        $created = false;

        if ($attempt === null) {
            abort_unless($test->published, 404);

            $attempt = $request->user()->attempts()->create([
                'test_id' => $test->id,
                'enrollment_id' => $request->attributes->get('test_enrollment_id'),
                'section' => $test->section(),
                'status' => Attempt::STATUS_IN_PROGRESS,
                'started_at' => now(),
            ]);
            $created = true;
        } else {
            $attempt = $this->results->autoSubmitIfExpired($attempt);
        }

        return response()->json(['data' => TestPresenter::attempt($attempt)], $created ? 201 : 200);
    }

    public function show(Request $request, Attempt $attempt): JsonResponse
    {
        $this->ensureOwner($request, $attempt);
        $attempt = $this->results->autoSubmitIfExpired($attempt);

        return response()->json(['data' => TestPresenter::attempt($attempt)]);
    }

    public function updateAnswers(Request $request, Attempt $attempt): JsonResponse
    {
        $this->ensureOwner($request, $attempt);

        if ($attempt->isSubmitted()) {
            return response()->json(['message' => 'Ce test est déjà terminé.'], 422);
        }

        $data = $request->validate([
            'question_id' => ['required', 'integer'],
            'option_id' => ['required', 'integer'],
        ]);

        $attempt->load('test.questions.options');
        $question = $attempt->test->questions->firstWhere('id', $data['question_id']);
        $option = $question?->options->firstWhere('id', $data['option_id']);

        if ($question === null || $option === null) {
            return response()->json(['message' => 'Réponse invalide pour ce test.'], 422);
        }

        if ($this->deadlinePassed($attempt)) {
            return response()->json([
                'message' => 'Le temps imparti est écoulé.',
                'expired' => true,
            ], 422);
        }

        Answer::updateOrCreate(
            ['attempt_id' => $attempt->id, 'question_id' => $question->id],
            ['option_id' => $option->id, 'is_correct' => $option->is_correct],
        );

        return response()->json([
            'saved' => true,
            'answered' => $attempt->answers()->count(),
        ]);
    }

    public function submit(Request $request, Attempt $attempt): JsonResponse
    {
        $this->ensureOwner($request, $attempt);

        if ($attempt->isSubmitted()) {
            return response()->json(['data' => TestPresenter::attempt($attempt)]);
        }

        $data = $request->validate([
            'task_grades' => ['nullable', 'array', 'size:3'],
            'task_grades.*' => ['integer', 'between:0,20'],
            'final_grade' => ['nullable', 'integer', 'between:0,20'],
            'grading_source' => ['nullable', Rule::in(config('tcf_results.expression.sources', ['human', 'ai_rubric']))],
        ]);

        $attempt = $this->results->submit(
            $attempt,
            $data['task_grades'] ?? null,
            $data['final_grade'] ?? null,
            $data['grading_source'] ?? null,
        );

        return response()->json(['data' => TestPresenter::attempt($attempt->refresh())]);
    }

    public function results(Request $request, Attempt $attempt): JsonResponse
    {
        $this->ensureOwner($request, $attempt);
        $attempt = $this->results->autoSubmitIfExpired($attempt);

        if (! $attempt->isSubmitted()) {
            return response()->json(['message' => "Ce test n'est pas encore terminé."], 409);
        }

        return response()->json(['data' => TestPresenter::attempt($attempt->refresh())]);
    }

    public function grade(Request $request, Attempt $attempt): JsonResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $data = $request->validate([
            'task_grades' => ['required', 'array', 'size:3'],
            'task_grades.*' => ['integer', 'between:0,20'],
            'final_grade' => ['nullable', 'integer', 'between:0,20'],
            'grading_source' => ['nullable', Rule::in(config('tcf_results.expression.sources', ['human', 'ai_rubric']))],
        ]);

        $attempt = app(\App\Services\Grading\ExpressionGrader::class)->grade(
            $attempt,
            $data['task_grades'],
            $data['final_grade'] ?? null,
            $data['grading_source'] ?? null,
        );

        return response()->json(['data' => TestPresenter::attempt($attempt)]);
    }

    private function ensureOwner(Request $request, Attempt $attempt): void
    {
        abort_unless($attempt->user_id === $request->user()->id, 403);
    }

    private function deadlinePassed(Attempt $attempt): bool
    {
        $deadline = $attempt->started_at
            ->copy()
            ->addMinutes($attempt->test->duration_minutes)
            ->addMinutes(2);

        return now()->greaterThan($deadline);
    }
}
