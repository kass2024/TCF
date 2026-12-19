<?php

namespace App\Http\Controllers\Admin;

use App\Models\Attempt;
use App\Services\Grading\ExpressionGrader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AttemptGradeController
{
    public function __invoke(Request $request, Attempt $attempt, ExpressionGrader $grader): RedirectResponse
    {
        $data = $request->validate([
            'task_grades' => ['required', 'array', 'size:3'],
            'task_grades.*' => ['integer', 'between:0,20'],
            'final_grade' => ['nullable', 'integer', 'between:0,20'],
            'grading_source' => ['nullable', Rule::in(config('tcf_results.expression.sources', ['human', 'ai_rubric']))],
        ]);

        $grader->grade(
            $attempt,
            $data['task_grades'],
            $data['final_grade'] ?? null,
            $data['grading_source'] ?? null,
        );

        return back()->with('status', 'Correction enregistrée.');
    }
}
