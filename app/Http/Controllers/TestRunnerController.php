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
        ]);
    }
}
