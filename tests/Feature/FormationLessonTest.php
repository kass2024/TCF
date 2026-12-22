<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\LessonSession;
use App\Models\Plan;
use App\Models\User;
use App\Services\EnrollmentService;
use App\Services\FormationLessonService;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class FormationLessonTest extends TestCase
{
    use RefreshDatabase;

    public function test_purchase_snapshots_lessons_and_customer_dashboard_shows_balance(): void
    {
        $this->seed(PlanSeeder::class);
        $plan = Plan::whereSlug('progression')->firstOrFail();
        $student = User::factory()->create();
        $service = app(EnrollmentService::class);

        $payment = $service->startPending($student, $plan, 'mopay', [
            'payment_amount_minor' => 47999,
            'payment_currency' => 'cad',
            'provider_reference' => 'TCF_LESSON_TEST',
            'metadata' => ['mopay_receiver' => '250788000111'],
        ]);
        $payment = $service->settleMopay($payment);

        $this->assertSame('paid', $payment->payment_status);
        $this->assertSame(8, $payment->lessons_total);
        $this->assertSame(8, $payment->lessons_remaining);
        $this->assertSame(60, $payment->lesson_minutes);
        $this->assertTrue($payment->expires_at->equalTo($payment->starts_at->copy()->addDays(75)));

        $this->actingAs($student)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Mes cours de formation — Formation Progression')
            ->assertSee('Cours achetés')
            ->assertSee('Cours restants')
            ->assertSee('8');

        $this->get(route('member.lessons'))
            ->assertOk()
            ->assertSee('Progression')
            ->assertSee('Cours achetés')
            ->assertSee('Cours restants')
            ->assertSee('Date d’expiration')
            ->assertSee('Historique des cours');

        $this->actingAs(User::factory()->admin()->create())->patch(route('admin.formation-plans.update', $plan), [
            'name' => 'Progression',
            'price' => '199,99',
            'lessons_count' => '15',
            'lesson_minutes' => '90',
            'duration_days' => '120',
            'features' => 'Nouveaux cours',
            'active' => '1',
        ])->assertRedirect();

        $payment->refresh();
        $this->assertSame(47999, $payment->amount_cents);
        $this->assertSame(8, $payment->lessons_total);
        $this->assertSame(8, $payment->lessons_remaining);
    }

    public function test_teacher_can_complete_lessons_and_balance_is_deducted_once(): void
    {
        $this->seed(PlanSeeder::class);
        $plan = Plan::whereSlug('progression')->firstOrFail();
        $student = User::factory()->create();
        $enrollment = app(EnrollmentService::class)->startPending($student, $plan, 'stripe');
        $enrollment->forceFill([
            'status' => Enrollment::STATUS_ACTIVE,
            'payment_status' => 'paid',
            'starts_at' => now(),
            'expires_at' => now()->addDays(60),
            'lessons_total' => 8,
            'lessons_remaining' => 8,
            'lesson_minutes' => 60,
        ])->save();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(route('admin.lessons.index'))->assertOk()
            ->assertSee('Cours de formation')
            ->assertSee($student->name)
            ->assertSee('8 cours restants');

        $this->post(route('admin.lessons.store', $enrollment), [
            'scheduled_at' => now()->addDay()->format('Y-m-d\TH:i'),
            'notes' => 'Expression orale tâche 2',
        ])->assertRedirect();

        $lesson = LessonSession::sole();
        $this->assertSame(LessonSession::STATUS_SCHEDULED, $lesson->status);
        $this->assertSame(8, $enrollment->fresh()->lessons_remaining);

        $teacher = User::factory()->create(['role' => 'teacher']);
        $this->actingAs($teacher)->post(route('admin.lessons.complete', $lesson), ['notes' => 'Très bon travail'])
            ->assertRedirect();
        $this->assertSame(LessonSession::STATUS_COMPLETED, $lesson->fresh()->status);
        $this->assertSame(7, $enrollment->fresh()->lessons_remaining);
        $this->assertSame($teacher->id, $lesson->fresh()->teacher_id);

        $this->post(route('admin.lessons.complete', $lesson))->assertRedirect();
        $this->assertSame(7, $enrollment->fresh()->lessons_remaining);

        $student->forceFill(['active_session_id' => null])->save();
        $this->actingAs($student)->get(route('member.lessons'))
            ->assertOk()
            ->assertSee('7')
            ->assertSee('Terminé')
            ->assertSee('Très bon travail');
    }

    public function test_cancelled_and_rescheduled_lessons_do_not_deduct_balance_and_expired_package_cannot_book(): void
    {
        $this->seed(PlanSeeder::class);
        $plan = Plan::whereSlug('progression')->firstOrFail();
        $student = User::factory()->create();
        $enrollment = app(EnrollmentService::class)->startPending($student, $plan, 'stripe');
        $enrollment->forceFill([
            'status' => Enrollment::STATUS_ACTIVE,
            'payment_status' => 'paid',
            'starts_at' => now(),
            'expires_at' => now()->addDays(60),
            'lessons_total' => 8,
            'lessons_remaining' => 8,
            'lesson_minutes' => 60,
        ])->save();

        $lessons = app(FormationLessonService::class);
        $lesson = $lessons->schedule($enrollment, ['scheduled_at' => now()->addDay()], User::factory()->admin()->create());
        $lessons->reschedule($lesson, now()->addDays(2)->toDateTimeString());
        $this->assertSame(LessonSession::STATUS_RESCHEDULED, $lesson->fresh()->status);
        $lessons->cancel($lesson);
        $this->assertSame(LessonSession::STATUS_CANCELLED, $lesson->fresh()->status);
        $this->assertSame(8, $enrollment->fresh()->lessons_remaining);

        $enrollment->update(['expires_at' => now()->subDay()]);
        try {
            $lessons->schedule($enrollment->fresh(), ['scheduled_at' => now()->addDay()]);
            $this->fail('Expired package must not allow new lesson booking.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('lesson', $exception->errors());
        }

        $this->assertSame(8, $enrollment->fresh()->lessons_remaining);
    }

    public function test_teacher_cannot_modify_prices_but_can_manage_lessons(): void
    {
        $plan = $this->makePlan(['group_key' => 'formations', 'lessons_count' => 4, 'lesson_minutes' => 60]);
        $teacher = User::factory()->create(['role' => 'teacher']);

        $this->actingAs($teacher)->get(route('admin.formation-plans.index'))->assertForbidden();
        $this->patch(route('admin.formation-plans.update', $plan), [
            'name' => 'Hack', 'price' => '1,00', 'lessons_count' => 4,
            'lesson_minutes' => 60, 'duration_days' => 30,
        ])->assertForbidden();
        $this->assertSame(2999, $plan->fresh()->price_cents);

        $this->actingAs($teacher)->get(route('admin.lessons.index'))->assertOk();
    }
}
