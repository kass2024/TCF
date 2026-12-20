<?php

namespace App\Http\Controllers\Admin;

use App\Models\Enrollment;
use App\Models\LessonSession;
use App\Models\User;
use App\Services\FormationLessonService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LessonController
{
    public function index(Request $request, FormationLessonService $lessons): View
    {
        $this->ensureStaff($request);

        $enrollments = Enrollment::with(['plan', 'user', 'lessonSessions.teacher'])
            ->whereHas('plan', fn ($query) => $query->where('group_key', 'formations'))
            ->whereIn('payment_status', ['paid', 'partially_refunded'])
            ->latest('id')->get();

        return view('admin.lessons', [
            'title' => 'Cours de formation',
            'enrollments' => $enrollments,
            'lessons' => $lessons,
            'teachers' => User::whereIn('role', ['admin', 'teacher'])->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, Enrollment $enrollment, FormationLessonService $lessons): RedirectResponse
    {
        $this->ensureStaff($request);
        $data = $request->validate([
            'scheduled_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'teacher_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $lessons->schedule($enrollment, $data, $request->user());

        return back()->with('status', 'Cours planifié.');
    }

    public function complete(Request $request, LessonSession $lesson, FormationLessonService $lessons): RedirectResponse
    {
        $this->ensureStaff($request);
        $data = $request->validate(['notes' => ['nullable', 'string', 'max:2000']]);
        $lessons->complete($lesson, $request->user(), $data['notes'] ?? null);

        return back()->with('status', 'Cours terminé : un cours a été déduit du solde du client.');
    }

    public function cancel(Request $request, LessonSession $lesson, FormationLessonService $lessons): RedirectResponse
    {
        $this->ensureStaff($request);
        $data = $request->validate(['notes' => ['nullable', 'string', 'max:2000']]);
        $lessons->cancel($lesson, $request->user(), $data['notes'] ?? null);

        return back()->with('status', 'Cours annulé.');
    }

    public function reschedule(Request $request, LessonSession $lesson, FormationLessonService $lessons): RedirectResponse
    {
        $this->ensureStaff($request);
        $data = $request->validate([
            'scheduled_at' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $lessons->reschedule($lesson, $data['scheduled_at'], $request->user(), $data['notes'] ?? null);

        return back()->with('status', 'Cours reporté.');
    }

    private function ensureStaff(Request $request): void
    {
        abort_unless($request->user()?->isStaff(), 403);
    }
}
