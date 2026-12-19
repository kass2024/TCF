<?php

namespace Tests\Feature;

use App\Models\Attempt;
use App\Models\Test;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TcfResultsTest extends TestCase
{
    use RefreshDatabase;

    public function test_submitting_a_39_question_test_uses_weighted_tcf_scoring(): void
    {
        $user = $this->enrolledUser();
        $test = $this->makeScoredTest('listening', 'CO');

        $attemptId = $this->actingAs($user)
            ->postJson('/api/v1/tests/'.$test->slug.'/attempts')
            ->assertCreated()
            ->json('data.id');

        $questions = $test->questions()->with('options')->orderBy('position')->get();

        foreach ($questions as $index => $question) {
            $correct = $question->options->firstWhere('is_correct', true);
            $wrong = $question->options->firstWhere('is_correct', false);
            $option = $index < 29 ? $correct : $wrong;

            $this->actingAs($user)
                ->patchJson('/api/v1/attempts/'.$attemptId.'/answers', [
                    'question_id' => $question->id,
                    'option_id' => $option->id,
                ])
                ->assertOk();
        }

        $response = $this->actingAs($user)
            ->postJson('/api/v1/attempts/'.$attemptId.'/submit')
            ->assertOk();

        $response->assertJsonPath('data.score', 411)
            ->assertJsonPath('data.total', 699)
            ->assertJsonPath('data.correct_count', 29)
            ->assertJsonPath('data.cefr', 'B2')
            ->assertJsonPath('data.nclc', '6')
            ->assertJsonPath('data.target_nclc_met', false);

        $this->assertSame(6, count($response->json('data.bands')));

        $this->actingAs($user)
            ->get(route('member.result', $attemptId))
            ->assertOk()
            ->assertSee('411')
            ->assertSee('B2')
            ->assertSee('NCLC 6')
            ->assertSee("Score indicatif calculé selon une pondération d'entraînement")
            ->assertSee('Attestation d’entraînement (TEST)');

        $this->actingAs($user)
            ->get(route('member.certificate', $attemptId))
            ->assertOk()
            ->assertSee('watermark-grid', false)
            ->assertSee('TEST')
            ->assertSee('non officiel')
            ->assertSee('411 / 699');
    }

    public function test_timer_expiry_auto_submits_an_in_progress_attempt(): void
    {
        $user = $this->enrolledUser();
        $test = $this->makeScoredTest('reading', 'CE');
        $question = $test->questions()->with('options')->firstOrFail();
        $correct = $question->options->firstWhere('is_correct', true);

        $attempt = $user->attempts()->create([
            'test_id' => $test->id,
            'section' => 'CE',
            'status' => Attempt::STATUS_IN_PROGRESS,
            'started_at' => now()->subMinutes(61),
        ]);
        $attempt->answers()->create([
            'question_id' => $question->id,
            'option_id' => $correct->id,
            'is_correct' => true,
        ]);

        $this->actingAs($user)
            ->getJson('/api/v1/attempts/'.$attempt->id.'/results')
            ->assertOk()
            ->assertJsonPath('data.status', Attempt::STATUS_SUBMITTED)
            ->assertJsonPath('data.score', 3);

        $this->assertSame(Attempt::STATUS_SUBMITTED, $attempt->fresh()->status);
        $this->assertNotNull($attempt->fresh()->completed_at);
    }

    public function test_expression_attempt_stays_pending_then_updates_when_graded(): void
    {
        $user = $this->enrolledUser();
        $test = $this->makeTest([
            'slug' => 'expression-ecrite-test-1',
            'skill' => 'writing',
            'title' => 'Expression écrite test 1',
        ]);

        $attemptId = $this->actingAs($user)
            ->postJson('/api/v1/tests/'.$test->slug.'/attempts')
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($user)
            ->postJson('/api/v1/attempts/'.$attemptId.'/submit')
            ->assertOk()
            ->assertJsonPath('data.is_pending', true)
            ->assertJsonPath('data.score', null);

        $this->actingAs($user)
            ->get(route('member.result', $attemptId))
            ->assertOk()
            ->assertSee('En cours de correction');

        $this->actingAs($user)
            ->get(route('member.certificate', $attemptId))
            ->assertNotFound();

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->postJson('/api/v1/attempts/'.$attemptId.'/grade', [
                'task_grades' => [16, 17, 18],
                'final_grade' => 17,
                'grading_source' => 'human',
            ])
            ->assertOk()
            ->assertJsonPath('data.score', 17)
            ->assertJsonPath('data.cefr', 'C1')
            ->assertJsonPath('data.nclc', '10');

        $user->forceFill(['active_session_id' => null])->save();
        $this->actingAs($user)
            ->get(route('member.result', $attemptId))
            ->assertOk()
            ->assertSee('17')
            ->assertSee('C1')
            ->assertSee('NCLC 10')
            ->assertSee('Attestation d’entraînement (TEST)');
    }

    public function test_results_history_and_combined_profile_show_missing_and_complete_states(): void
    {
        $user = $this->enrolledUser();

        $attempt = $this->createGradedAttempt($user, 'listening', 'CO', 550);

        $this->actingAs($user)
            ->get(route('member.results'))
            ->assertOk()
            ->assertSee('Profil TCF incomplet')
            ->assertSee('Compréhension écrite');

        $this->actingAs($user)
            ->get(route('member.profile'))
            ->assertOk()
            ->assertSee('Résultats manquants')
            ->assertSee('Expression écrite')
            ->assertSee('Expression orale');

        $this->createGradedAttempt($user, 'reading', 'CE', 550);
        $this->createGradedAttempt($user, 'writing', 'EE', 16, 20);
        $this->createGradedAttempt($user, 'speaking', 'EO', 16, 20);

        $this->actingAs($user)
            ->get(route('member.profile'))
            ->assertOk()
            ->assertSee('Critère français rempli')
            ->assertSee('NCLC 10');

        $this->actingAs($user)
            ->get(route('member.results'))
            ->assertOk()
            ->assertSee('Profil TCF')
            ->assertSee('sparkline', false);
    }

    private function makeScoredTest(string $skill, string $section): Test
    {
        $test = Test::create([
            'slug' => $skill.'-test-'.uniqid(),
            'title' => ($section === 'CO' ? 'Compréhension orale' : 'Compréhension écrite').' test',
            'skill' => $skill,
            'duration_minutes' => $skill === 'listening' ? 35 : 60,
            'published' => true,
            'sort' => 0,
        ]);

        for ($position = 1; $position <= 39; $position++) {
            $question = $test->questions()->create([
                'position' => $position,
                'prompt' => 'Question '.$position,
                'document' => $skill === 'reading' ? 'Document '.$position : null,
                'audio_script' => $skill === 'listening' ? 'Audio '.$position : null,
                'explanation' => 'Explication '.$position,
            ]);

            foreach (['A' => true, 'B' => false, 'C' => false, 'D' => false] as $label => $correct) {
                $question->options()->create([
                    'label' => $label,
                    'text' => 'Option '.$label,
                    'is_correct' => $correct,
                ]);
            }
        }

        return $test;
    }

    private function createGradedAttempt(User $user, string $skill, string $section, int $score, ?int $total = null): Attempt
    {
        $test = $this->makeTest(['skill' => $skill, 'slug' => $skill.'-graded-'.uniqid()]);

        return $user->attempts()->create([
            'test_id' => $test->id,
            'section' => $section,
            'status' => Attempt::STATUS_SUBMITTED,
            'started_at' => now()->subMinutes(30),
            'submitted_at' => now(),
            'completed_at' => now(),
            'score' => $score,
            'total' => $total ?? 699,
            'cefr' => $total === 20
                ? \App\Support\TcfScoring::cefrExpression($score)
                : \App\Support\TcfScoring::cefrQcm($score),
            'nclc' => (string) \App\Support\TcfScoring::nclc($skill, $score),
            'grade_status' => Attempt::GRADE_GRADED,
            'grading_source' => 'auto',
        ]);
    }
}
