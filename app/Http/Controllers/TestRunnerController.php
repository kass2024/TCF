<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\Test;
use Illuminate\View\View;

class TestRunnerController
{
    public function show(Test $test): View
    {
        abort_unless($test->published, 404);

        return view('tests.show', [
            'title' => $test->title,
            'test' => $test->load(['questions.options'])->loadCount('questions'),
        ]);
    }
}
