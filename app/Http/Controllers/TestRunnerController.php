<?php

namespace App\Http\Controllers;

use App\Models\Attempt;
use App\Models\Test;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TestRunnerController
{
    public function show(Request $request, Test $test): View
    {
        abort_unless($test->published || $test->attempts()->where('user_id', $request->user()->id)
            ->where('status', Attempt::STATUS_IN_PROGRESS)->exists(), 404);

        return view('tests.show', [
            'title' => $test->title,
            'test' => $test->load(['questions.options'])->loadCount('questions'),
            'scoring' => $this->scoring($test),
        ]);
    }

    private function scoring(Test $test): array
    {
        return [
            'section' => $test->section(),
            'skill' => $test->skill,
            'weights' => $test->scoringBands(),
            'qcm_max' => (int) config('tcf_results.qcm_max', 699),
            'expression_max' => (int) config('tcf_results.expression.max', 20),
            'cefr' => config('tcf_results.cefr'),
            'nclc' => config('tcf_results.nclc'),
            'below_min' => (string) config('tcf_results.nclc_below_minimum', '< NCLC 4'),
            'target_nclc' => (int) config('tcf_results.target_nclc', 7),
            'disclaimer' => (string) config('tcf_results.disclaimer'),
        ];
    }
}
