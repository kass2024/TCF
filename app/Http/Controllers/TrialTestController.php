<?php

namespace App\Http\Controllers;

use App\Models\Test;
use Illuminate\View\View;

class TrialTestController
{
    public function listening(string $series): View
    {
        return $this->show('orale', 'listening', $series);
    }

    public function reading(string $series): View
    {
        return $this->show('ecrite', 'reading', $series);
    }

    private function limitToFreeQuestions(Test $test): Test
    {
        $test->load(['questions' => fn ($questions) => $questions
            ->limit(\App\Support\FreeTrial::QUESTION_LIMIT)
            ->with('options')]);
        $test->questions_count = $test->questions->count();

        return $test;
    }

    private function show(string $suffix, string $skill, string $series): View
    {
        abort_unless(in_array($series, ['1', '2', '3'], true), 404);

        $test = Test::where('slug', 'comprehension-'.$suffix.'-'.$series)
            ->where('published', true)
            ->firstOrFail();
        abort_unless($test->isTrial(), 404);

        return view('tests.show', [
            'title' => $test->title,
            'test' => $this->limitToFreeQuestions($test),
            'trial' => true,
            'returnUrl' => route('page', $skill === 'listening' ? 'comprehension-orale-gr' : 'comprehension-ecrite-gr'),
            'returnLabel' => 'Retour à la préparation',
            'scoring' => [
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
            ],
        ]);
    }
}
