<?php

namespace Tests\Feature;

use App\Models\Attempt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TestApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_api_lists_published_tests(): void
    {
        $user = $this->enrolledUser();
        $test = $this->makeTest(['slug' => 'serie-demo']);

        $this->actingAs($user)
            ->getJson('/api/v1/tests')
            ->assertOk()
            ->assertJsonPath('data.0.slug', 'serie-demo')
            ->assertJsonPath('data.0.question_count', 1);
    }

    public function test_starting_a_test_never_exposes_the_answers(): void
    {
        $user = $this->enrolledUser();
        $test = $this->makeTest();

        $response = $this->actingAs($user)
            ->postJson('/api/v1/tests/'.$test->slug.'/attempts')
            ->assertCreated();

        $response->assertJsonPath('data.status', Attempt::STATUS_IN_PROGRESS);
        $response->assertJsonMissingPath('data.questions.0.options.0.is_correct');
        $response->assertJsonMissingPath('data.questions.0.correct_option_id');
        $response->assertJsonMissingPath('data.questions.0.explanation');
    }

    public function test_an_answer_can_be_saved_and_the_test_scored(): void
    {
        $user = $this->enrolledUser();
        $test = $this->makeTest()->load('questions.options');
        $question = $test->questions->first();
        $correct = $question->options->firstWhere('is_correct', true);

        $attemptId = $this->actingAs($user)
            ->postJson('/api/v1/tests/'.$test->slug.'/attempts')
            ->json('data.id');

        $this->actingAs($user)
            ->patchJson('/api/v1/attempts/'.$attemptId.'/answers', [
                'question_id' => $question->id,
                'option_id' => $correct->id,
            ])
            ->assertOk()
            ->assertJsonPath('saved', true);

        $result = $this->actingAs($user)
            ->postJson('/api/v1/attempts/'.$attemptId.'/submit')
            ->assertOk();

        $result->assertJsonPath('data.score', 3);
        $result->assertJsonPath('data.total', 3);
        $result->assertJsonPath('data.score_percent', 100);
        $result->assertJsonPath('data.correct_count', 1);
        $result->assertJsonPath('data.questions.0.is_correct', true);
        $result->assertJsonPath('data.questions.0.correct_option_id', $correct->id);

        $this->actingAs($user)
            ->getJson('/api/v1/attempts/'.$attemptId.'/results')
            ->assertOk()
            ->assertJsonPath('data.score', 3);
    }

    public function test_an_attempt_is_resumed_instead_of_duplicated(): void
    {
        $user = $this->enrolledUser();
        $test = $this->makeTest();

        $first = $this->actingAs($user)->postJson('/api/v1/tests/'.$test->slug.'/attempts')->json('data.id');
        $second = $this->actingAs($user)->postJson('/api/v1/tests/'.$test->slug.'/attempts')->assertOk()->json('data.id');

        $this->assertSame($first, $second);
        $this->assertSame(1, Attempt::count());
    }

    public function test_a_user_cannot_read_another_users_attempt(): void
    {
        $owner = $this->enrolledUser();
        $other = $this->enrolledUser();
        $test = $this->makeTest();

        $attemptId = $this->actingAs($owner)->postJson('/api/v1/tests/'.$test->slug.'/attempts')->json('data.id');

        $this->actingAs($other)->getJson('/api/v1/attempts/'.$attemptId)->assertForbidden();
        $this->actingAs($other)->postJson('/api/v1/attempts/'.$attemptId.'/submit')->assertForbidden();
    }

    public function test_an_answer_must_belong_to_the_test(): void
    {
        $user = $this->enrolledUser();
        $test = $this->makeTest();
        $otherTest = $this->makeTest()->load('questions.options');

        $attemptId = $this->actingAs($user)->postJson('/api/v1/tests/'.$test->slug.'/attempts')->json('data.id');

        $this->actingAs($user)
            ->patchJson('/api/v1/attempts/'.$attemptId.'/answers', [
                'question_id' => $otherTest->questions->first()->id,
                'option_id' => $otherTest->questions->first()->options->first()->id,
            ])
            ->assertStatus(422);
    }

    public function test_answers_cannot_be_saved_after_the_deadline(): void
    {
        $user = $this->enrolledUser();
        $test = $this->makeTest()->load('questions.options');
        $question = $test->questions->first();

        $attempt = $user->attempts()->create([
            'test_id' => $test->id,
            'status' => Attempt::STATUS_IN_PROGRESS,
            'started_at' => now()->subMinutes(40),
        ]);

        $this->actingAs($user)
            ->patchJson('/api/v1/attempts/'.$attempt->id.'/answers', [
                'question_id' => $question->id,
                'option_id' => $question->options->first()->id,
            ])
            ->assertStatus(422)
            ->assertJsonPath('expired', true);
    }

    public function test_a_submitted_attempt_cannot_be_modified(): void
    {
        $user = $this->enrolledUser();
        $test = $this->makeTest()->load('questions.options');
        $question = $test->questions->first();

        $attempt = $user->attempts()->create([
            'test_id' => $test->id,
            'status' => Attempt::STATUS_SUBMITTED,
            'started_at' => now()->subMinutes(5),
            'submitted_at' => now(),
            'score' => 0,
            'total' => 1,
        ]);

        $this->actingAs($user)
            ->patchJson('/api/v1/attempts/'.$attempt->id.'/answers', [
                'question_id' => $question->id,
                'option_id' => $question->options->first()->id,
            ])
            ->assertStatus(422);
    }

    public function test_the_profile_endpoint_reports_access_and_enrollment(): void
    {
        $user = $this->enrolledUser();

        $this->actingAs($user)
            ->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.access', true)
            ->assertJsonPath('data.enrollment.status', 'active')
            ->assertJsonPath('data.user.email', $user->email);
    }

    public function test_the_health_endpoint_is_public(): void
    {
        $this->getJson('/api/v1/health')->assertOk()->assertJsonPath('status', 'ok');
    }
}
