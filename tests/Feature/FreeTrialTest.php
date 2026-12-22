<?php

namespace Tests\Feature;

use App\Models\Enrollment;
use App\Models\User;
use App\Support\FreeTrial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FreeTrialTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/1WQAAAAASUVORK5CYII=';

    public function test_admin_clients_show_a_countdown_for_clients_without_a_plan(): void
    {
        $admin = User::factory()->admin()->create();
        $recent = User::factory()->create([
            'name' => 'Client Recent',
            'created_at' => now()->subHours(10),
        ]);
        $expired = User::factory()->create([
            'name' => 'Client Expired',
            'created_at' => now()->subHours(80),
        ]);
        $paid = User::factory()->create(['name' => 'Client Paid', 'created_at' => now()->subHours(100)]);
        $this->enroll($paid);

        $response = $this->actingAs($admin)->get(route('admin.customers'));

        $response->assertOk()
            ->assertSee('Essai gratuit')
            ->assertSee('data-trial-countdown', false)
            ->assertSee(FreeTrial::endsAt($recent)->toIso8601String(), false)
            ->assertSee('Essai terminé')
            ->assertSeeInOrder(['Client Expired', 'Essai terminé']);

        $this->assertFalse(FreeTrial::hasExpired($paid));
        $this->assertTrue(FreeTrial::hasExpired($expired));
    }

    public function test_client_without_a_plan_can_use_the_account_during_the_72_hour_trial(): void
    {
        $user = User::factory()->create([
            'created_at' => now()->subHours(71),
            'password' => 'Password1234',
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'Password1234',
        ])->assertRedirect(route('dashboard'));

        $this->actingAs($user)->get(route('dashboard'))->assertOk();
    }

    public function test_expired_free_trial_limits_access_to_payment_and_asks_the_client_to_pay(): void
    {
        $user = User::factory()->create([
            'created_at' => now()->subHours(73),
            'password' => 'Password1234',
        ]);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'Password1234',
        ])->assertRedirect(route('member.plans'))
            ->assertSessionHasErrors('trial');

        $this->actingAs($user)->get(route('member.plans'))
            ->assertOk()
            ->assertSee('Votre essai gratuit de 72 heures est terminé')
            ->assertSee('payez un forfait');

        $this->get(route('dashboard'))
            ->assertRedirect(route('member.plans'))
            ->assertSessionHasErrors(['trial' => FreeTrial::EXPIRED_MESSAGE]);

        $this->get(route('member.tests'))->assertRedirect(route('member.plans'));
        $this->getJson('/api/v1/me')->assertForbidden()->assertJsonPath('code', 'trial_expired');

        $plan = $this->makePlan();
        $this->get(route('forfait', $plan->slug))->assertOk();
        $this->get(route('member.billing'))->assertOk();
    }

    public function test_paid_client_and_staff_are_not_blocked_after_72_hours(): void
    {
        $paid = User::factory()->create(['created_at' => now()->subDays(10)]);
        $this->enroll($paid);
        $this->actingAs($paid)->get(route('dashboard'))->assertOk();

        $admin = User::factory()->admin()->create(['created_at' => now()->subDays(10)]);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    }

    public function test_free_training_series_show_only_five_questions(): void
    {
        Storage::fake('local');

        foreach (['orale' => 'listening', 'ecrite' => 'reading'] as $suffix => $skill) {
            foreach (range(1, 3) as $series) {
                $test = $this->makeTest([
                    'slug' => 'comprehension-'.$suffix.'-'.$series,
                    'skill' => $skill,
                ]);

                for ($position = 2; $position <= 8; $position++) {
                    $question = $test->questions()->create([
                        'position' => $position,
                        'prompt' => 'Question libre numéro '.$position,
                        'image' => $position === 6 ? 'pcloud-bank/mirror/90'.$position : null,
                    ]);
                    $question->options()->create(['label' => 'A', 'text' => 'Réponse', 'is_correct' => true]);
                }

                $url = $skill === 'listening'
                    ? route('listening.test', ['series' => (string) $series])
                    : route('reading.test', ['series' => (string) $series]);

                $response = $this->get($url)->assertOk();
                $this->assertSame(5, substr_count($response->getContent(), 'class="test-question"'));
                $response->assertSee('Les 5 questions de ce test')
                    ->assertSee('Question libre numéro 5')
                    ->assertDontSee('Question libre numéro 6');

                $sixth = $test->questions()->where('position', 6)->firstOrFail();
                Storage::disk('local')->put((string) $sixth->image, base64_decode(self::PNG));
                $this->get(route('trials.media', ['test' => $test->slug, 'question' => $sixth, 'kind' => 'image']))
                    ->assertNotFound();
            }
        }

        $this->get('/comprehension-ecrite-gr')
            ->assertOk()
            ->assertSee('5 questions · 60 min')
            ->assertDontSee('>39 questions · 60 min</p>', false);

        $this->get('/')
            ->assertOk()
            ->assertSee('<small>5 questions · 35 min</small>', false);
    }

    public function test_paid_member_keeps_all_questions_of_a_full_test(): void
    {
        $user = $this->enrolledUser();
        $test = $this->makeTest(['slug' => 'comprehension-ecrite-1']);
        for ($position = 2; $position <= 8; $position++) {
            $test->questions()->create([
                'position' => $position,
                'prompt' => 'Question complète numéro '.$position,
            ]);
        }

        $response = $this->actingAs($user)->get(route('tests.show', $test->slug))->assertOk();
        $this->assertSame(8, substr_count($response->getContent(), 'class="test-question"'));
        $response->assertSee('Question complète numéro 8');
    }
}
