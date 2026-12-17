<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Test;
use App\Support\TestPresenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TestController
{
    public function index(Request $request): JsonResponse
    {
        $tests = Test::published()->availableTo($request->user())->withCount('questions')->orderBy('sort')->get();
        $attempts = $request->user()->attempts()->where('status', 'submitted')->get()->groupBy('test_id');

        return response()->json([
            'data' => $tests->map(function (Test $test) use ($attempts) {
                $results = $attempts->get($test->id);

                return [
                    ...TestPresenter::summary($test),
                    'attempt_count' => $results?->count() ?? 0,
                    'best_score' => $results?->max(fn ($attempt) => $attempt->scorePercent()),
                ];
            })->values(),
        ]);
    }

    public function show(Test $test): JsonResponse
    {
        abort_unless($test->published, 404);

        return response()->json([
            'data' => TestPresenter::withQuestions($test->load('questions.options')),
        ]);
    }
}
