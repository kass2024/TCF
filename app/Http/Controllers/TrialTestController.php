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

    private function show(string $suffix, string $skill, string $series): View
    {
        abort_unless(in_array($series, ['1', '2', '3'], true), 404);

        $test = Test::where('slug', 'comprehension-'.$suffix.'-'.$series)
            ->where('published', true)
            ->firstOrFail();
        abort_unless($test->isTrial(), 404);

        return view('tests.show', [
            'title' => $test->title,
            'test' => $test->load(['questions.options'])->loadCount('questions'),
            'trial' => true,
            'returnUrl' => route('page', $skill === 'listening' ? 'comprehension-orale-gr' : 'comprehension-ecrite-gr'),
            'returnLabel' => 'Retour à la préparation',
        ]);
    }
}
