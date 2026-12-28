<?php

namespace Tests;

use App\Models\Enrollment;
use App\Models\Plan;
use App\Models\Test;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Str;

abstract class TestCase extends BaseTestCase
{
    protected bool $autoBindDevice = true;

    /**
     * Sign a user in on a stable test session: the session cookie and the
     * account's device binding share the same id, exactly like a real login.
     */
    protected function signIn(User $user): User
    {
        $this->actingAs($user);

        return $user;
    }

    public function actingAs($user, $guard = null)
    {
        if ($this->autoBindDevice && $user instanceof User && $user->active_session_id === null) {
            $session = $this->app['session']->driver();
            $session->setId(Str::random(40));
            $sessionId = $session->getId();

            $user->forceFill(['active_session_id' => $sessionId])->save();

            $this->withCookie(config('session.cookie'), $sessionId);
            $this->withCredentials();
        }

        return parent::actingAs($user, $guard);
    }

    protected function makePlan(array $attributes = []): Plan
    {
        return Plan::create([
            'slug' => 'plan-test-'.uniqid(),
            'name' => 'Forfait test',
            'group_key' => 'entrainement',
            'price_cents' => 2999,
            'currency' => 'usd',
            'duration_days' => 30,
            'duration_label' => '1 mois',
            'features' => ['Accès aux tests.'],
            'active' => true,
            'sort' => 0,
            ...$attributes,
        ]);
    }

    protected function enroll(User $user, ?Plan $plan = null, array $attributes = []): Enrollment
    {
        $plan ??= $this->makePlan();
        $status = $attributes['status'] ?? Enrollment::STATUS_ACTIVE;

        return $user->enrollments()->create([
            'plan_id' => $plan->id,
            'status' => $status,
            'amount_cents' => $plan->price_cents,
            'currency' => $plan->currency,
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addDays(30),
            ...($status === Enrollment::STATUS_ACTIVE ? [
                'payment_provider' => 'stripe',
                'payment_status' => 'paid',
                'paid_at' => now(),
            ] : []),
            ...$attributes,
        ]);
    }

    protected function enrolledUser(): User
    {
        $user = User::factory()->create();
        $this->enroll($user);

        return $user;
    }

    protected function makeTest(array $attributes = []): Test
    {
        $test = Test::create([
            'slug' => 'test-'.uniqid(),
            'title' => 'Test de démonstration',
            'skill' => 'reading',
            'description' => 'Une série de démonstration.',
            'duration_minutes' => 20,
            'level' => 'B1',
            'pass_score' => 60,
            'published' => true,
            'sort' => 0,
            ...$attributes,
        ]);

        $question = $test->questions()->create([
            'position' => 1,
            'prompt' => 'Quelle est la bonne réponse ?',
            'document' => 'Un court document de test.',
            'explanation' => 'La première proposition est correcte.',
        ]);

        foreach (['A' => true, 'B' => false, 'C' => false, 'D' => false] as $label => $correct) {
            $question->options()->create([
                'label' => $label,
                'text' => 'Proposition '.$label,
                'is_correct' => $correct,
            ]);
        }

        return $test;
    }
}
