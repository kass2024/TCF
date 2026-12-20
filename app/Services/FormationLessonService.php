<?php

namespace App\Services;

use App\Models\Enrollment;
use App\Models\LessonSession;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FormationLessonService
{
    public function snapshotFor(Plan $plan): array
    {
        if (! $plan->isFormation()) {
            return [];
        }

        return [
            'lessons_total' => $plan->lessons_count,
            'lessons_remaining' => $plan->lessons_count,
            'lesson_minutes' => $plan->lesson_minutes ?? 60,
        ];
    }

    public function totalFor(Enrollment $enrollment): int
    {
        if ($enrollment->lessons_total !== null) {
            return (int) $enrollment->lessons_total;
        }

        if ($enrollment->relationLoaded('lessonSessions')) {
            $completed = $enrollment->lessonSessions->where('status', LessonSession::STATUS_COMPLETED)->count();
        } else {
            $completed = $enrollment->lessonSessions()->where('status', LessonSession::STATUS_COMPLETED)->count();
        }

        return max(0, (int) ($enrollment->plan?->lessons_count ?? 0));
    }

    public function remainingFor(Enrollment $enrollment): int
    {
        if ($enrollment->lessons_remaining !== null) {
            return max(0, (int) $enrollment->lessons_remaining);
        }

        $completed = $enrollment->relationLoaded('lessonSessions')
            ? $enrollment->lessonSessions->where('status', LessonSession::STATUS_COMPLETED)->count()
            : $enrollment->lessonSessions()->where('status', LessonSession::STATUS_COMPLETED)->count();

        return max(0, $this->totalFor($enrollment) - $completed);
    }

    public function canBook(Enrollment $enrollment): bool
    {
        return ($enrollment->plan?->isFormation() ?? false)
            && $enrollment->status === Enrollment::STATUS_ACTIVE
            && ! $enrollment->isExpiredPackage()
            && in_array($enrollment->payment_status, ['paid', 'partially_refunded'], true)
            && $this->remainingFor($enrollment) > 0;
    }

    public function schedule(Enrollment $enrollment, array $data, ?User $actor = null): LessonSession
    {
        $enrollment->loadMissing('plan');

        if (! ($enrollment->plan?->isFormation() ?? false)) {
            throw ValidationException::withMessages(['lesson' => 'Ce forfait ne contient pas de cours de formation.']);
        }

        if ($enrollment->isExpiredPackage()) {
            throw ValidationException::withMessages(['lesson' => 'Ce forfait est expiré : aucune nouvelle réservation n’est possible.']);
        }

        if (! $this->canBook($enrollment)) {
            throw ValidationException::withMessages(['lesson' => 'Aucun cours restant ou forfait inactif.']);
        }

        return $enrollment->lessonSessions()->create([
            'user_id' => $enrollment->user_id,
            'teacher_id' => $data['teacher_id'] ?? ($actor?->isTeacher() ? $actor->id : null),
            'scheduled_at' => $data['scheduled_at'] ?? null,
            'status' => LessonSession::STATUS_SCHEDULED,
            'notes' => $data['notes'] ?? null,
            'created_by' => $actor?->id,
        ]);
    }

    public function complete(LessonSession $lesson, ?User $actor = null, ?string $notes = null): LessonSession
    {
        return DB::transaction(function () use ($lesson, $actor, $notes): LessonSession {
            $row = LessonSession::lockForUpdate()->findOrFail($lesson->id);
            if ($row->status === LessonSession::STATUS_COMPLETED) {
                return $row;
            }
            if ($row->status === LessonSession::STATUS_CANCELLED) {
                throw ValidationException::withMessages(['lesson' => 'Ce cours est annulé.']);
            }

            $enrollment = Enrollment::lockForUpdate()->with('plan')->findOrFail($row->enrollment_id);
            $total = $this->totalFor($enrollment);
            $remaining = $enrollment->lessons_remaining ?? $this->remainingFor($enrollment);
            if ($remaining <= 0) {
                throw ValidationException::withMessages(['lesson' => 'Aucun cours restant sur ce forfait.']);
            }

            $row->forceFill([
                'status' => LessonSession::STATUS_COMPLETED,
                'completed_at' => now(),
                'teacher_id' => $row->teacher_id ?? ($actor?->isTeacher() ? $actor->id : null),
                'notes' => $notes !== null && $notes !== '' ? trim($notes) : $row->notes,
            ])->save();

            $enrollment->forceFill([
                'lessons_total' => $enrollment->lessons_total ?? $total,
                'lessons_remaining' => max(0, $remaining - 1),
                'lesson_minutes' => $enrollment->lesson_minutes ?? $enrollment->plan?->lesson_minutes ?? 60,
            ])->save();

            return $row->refresh();
        }, 3);
    }

    public function cancel(LessonSession $lesson, ?User $actor = null, ?string $notes = null): LessonSession
    {
        $row = LessonSession::findOrFail($lesson->id);
        if ($row->status === LessonSession::STATUS_COMPLETED) {
            throw ValidationException::withMessages(['lesson' => 'Un cours terminé ne peut pas être annulé.']);
        }

        $row->forceFill([
            'status' => LessonSession::STATUS_CANCELLED,
            'notes' => $notes !== null && $notes !== '' ? trim($notes) : $row->notes,
        ])->save();

        return $row->refresh();
    }

    public function reschedule(LessonSession $lesson, string $scheduledAt, ?User $actor = null, ?string $notes = null): LessonSession
    {
        $row = LessonSession::findOrFail($lesson->id);
        if ($row->status === LessonSession::STATUS_COMPLETED) {
            throw ValidationException::withMessages(['lesson' => 'Un cours terminé ne peut pas être reporté.']);
        }

        $row->forceFill([
            'scheduled_at' => $scheduledAt,
            'status' => LessonSession::STATUS_RESCHEDULED,
            'notes' => $notes !== null && $notes !== '' ? trim($notes) : $row->notes,
        ])->save();

        return $row->refresh();
    }
}
