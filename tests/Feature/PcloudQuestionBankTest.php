<?php

namespace Tests\Feature;

use App\Models\Test;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PcloudQuestionBankTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/1WQAAAAASUVORK5CYII=';

    public function test_the_entire_pcloud_bank_is_listed_by_default_without_a_search(): void
    {
        $local = $this->makeTest(['sort' => 0]);
        $imported = array_map(fn (int $number) => [
            'slug' => 'pcloud-'.$number,
            'title' => 'Série importée '.$number,
            'skill' => $number <= 48 ? 'reading' : 'listening',
            'pcloud_quiz_id' => $number,
            'published' => true,
            'sort' => 1000,
        ], range(1, 96));
        Test::insert($imported);

        $this->actingAs(User::factory()->admin()->create())->get(route('admin.tests'))->assertOk()
            ->assertViewHas('catalog', fn ($catalog) => $catalog->first()->pcloud_quiz_id === 1
                && $catalog->getCollection()->whereNotNull('pcloud_quiz_id')->count() === 96)
            ->assertSee('Série importée 96');
        $this->get(route('admin.tests', ['bank_source' => 'local']))->assertOk()
            ->assertViewHas('catalog', fn ($catalog) => $catalog->total() === 1 && $catalog->first()->id === $local->id);
    }

    public function test_paid_members_see_all_published_series_in_the_client_bank_without_pagination(): void
    {
        foreach (range(1, 16) as $number) {
            $this->makeTest([
                'title' => 'Série orale importée '.$number,
                'skill' => 'listening',
                'pcloud_quiz_id' => 100 + $number,
                'sort' => $number,
            ]);
        }

        $assignedPlan = $this->makePlan();
        $last = $this->makeTest([
            'title' => 'Série écrite importée finale',
            'skill' => 'reading',
            'pcloud_quiz_id' => 200,
            'restricted_to_plans' => true,
            'sort' => 1000,
        ]);
        $last->plans()->attach($assignedPlan);
        $draft = $this->makeTest(['title' => 'Série importée brouillon', 'published' => false]);

        foreach (['stripe' => 'formations', 'mopay' => 'simulateur'] as $provider => $group) {
            $student = User::factory()->create();
            $this->enroll($student, $this->makePlan(['group_key' => $group]), [
                'payment_provider' => $provider, 'payment_status' => 'paid',
            ]);

            $this->actingAs($student)->get(route('member.tests'))->assertOk()
                ->assertSee('17 séries · 17 questions disponibles')
                ->assertSee('Série orale importée 16')->assertSee($last->title)
                ->assertSee(route('tests.show', $last->slug), false)
                ->assertDontSee($draft->title);
            $this->get(route('tests.show', $last->slug))->assertOk();
        }

        $this->get(route('member.tests', ['skill' => 'reading', 'q' => 'finale']))->assertOk()
            ->assertSee('1 série · 1 question disponible')
            ->assertSee($last->title)->assertDontSee('Série orale importée 16');
    }

    public function test_confirmed_active_payment_unlocks_package_restricted_questions_and_private_media(): void
    {
        Storage::fake('local');
        $test = $this->makeTest(['restricted_to_plans' => true]);
        $question = $test->questions()->firstOrFail();
        $question->update(['image' => 'pcloud-bank/mirror/301']);
        Storage::disk('local')->put($question->image, base64_decode(self::PNG));
        $media = route('tests.media', ['test' => $test->slug, 'question' => $question, 'kind' => 'image']);
        $this->get($media)->assertRedirect(route('login'));

        $student = User::factory()->create();
        $payment = $this->enroll($student, null, ['payment_provider' => 'stripe', 'payment_status' => 'paid']);
        $this->actingAs($student)->getJson(route('api.tests.index'))->assertOk()->assertJsonPath('data.0.slug', $test->slug);
        $this->get(route('tests.show', $test->slug))->assertOk();
        $this->get($media)->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->postJson(route('api.attempts.store', $test->slug))->assertCreated();

        $payment->update(['expires_at' => now()->subMinute()]);
        $this->getJson($media)->assertForbidden()->assertJsonPath('code', 'enrollment_required');
    }

    public function test_import_preserves_positions_and_is_safe_to_repeat(): void
    {
        Storage::fake('local');
        $disk = Storage::disk('local');
        $image = base64_decode(self::PNG);
        $disk->put('pcloud-bank/mirror/301', $image);
        $disk->put('pcloud-bank/inventory.json', json_encode([
            'files' => [['path' => 'images/q.png', 'fileid' => 301, 'size' => strlen($image)]],
        ]));
        $available = [
            'number' => 1, 'prompt' => "Question\u{FFFC}", 'image' => 'images/q.png', 'audio' => null, 'available' => true,
            'options' => ['A' => "Oui\u{FFFC}", 'B' => 'Non'], 'answer' => 'A',
        ];
        $unavailable = [
            'number' => 2, 'prompt' => null, 'image' => null, 'audio' => null, 'available' => false,
            'options' => [], 'answer' => null,
        ];
        $disk->put('pcloud-bank/questions.json', json_encode([
            'meta' => ['totalTests' => 1, 'totalQuestions' => 2],
            'categories' => [
                'comprehension_ecrite' => ['tests' => [[
                    'quizId' => 1001, 'title' => "Lecture\u{FFFC}", 'questionCount' => 2, 'questions' => [$available, $unavailable],
                ]]],
                'comprehension_orale' => ['tests' => []],
            ],
        ]));

        $this->artisan('tcf:import-pcloud --verify-local')->assertSuccessful();
        $this->artisan('tcf:import-pcloud --verify-local')->assertSuccessful();
        $test = Test::sole();
        $this->assertSame('Lecture', $test->title);
        $this->assertSame(2, $test->bankQuestions()->count());
        $this->assertSame(1, $test->questions()->count());
        $question = $test->questions()->with('options')->firstOrFail();
        $this->assertSame('Question', $question->prompt);
        $this->assertSame('Oui', $question->options->firstWhere('label', 'A')?->text);
        $this->assertDatabaseHas('questions', ['test_id' => $test->id, 'position' => 2, 'available' => false]);
    }

    public function test_an_admin_can_revise_questions_and_manage_media_without_changing_the_original(): void
    {
        Storage::fake('local');
        $original = $this->makeTest();
        $question = $original->questions()->firstOrFail();
        $this->actingAs(User::factory()->admin()->create())
            ->get(route('admin.tests.editor', $original))->assertOk()->assertSee('Préparer une révision');
        $this->post(route('admin.tests.revise', $original))->assertRedirect();

        $draft = Test::where('revision_of_id', $original->id)->sole();
        $rewritten = $draft->bankQuestions()->firstOrFail();
        $this->get(route('admin.questions.edit', [$draft, $rewritten]))->assertOk();
        $this->patch(route('admin.questions.update', [$draft, $rewritten]), [
            'position' => 1, 'prompt' => 'Question mise à jour', 'available' => '1',
            'options' => ['A' => 'Oui', 'B' => 'Non'], 'answer' => 'A',
            'image_upload' => UploadedFile::fake()->createWithContent('illustration.png', base64_decode(self::PNG)),
        ])->assertRedirect(route('admin.tests.editor', $draft));

        $this->assertNotSame($question->prompt, $rewritten->fresh()->prompt);
        Storage::disk('local')->assertExists($rewritten->fresh()->image);
        $this->post(route('admin.questions.store', $draft), [
            'position' => 2, 'prompt' => 'Nouvelle question', 'available' => '1',
            'options' => ['A' => 'Oui', 'B' => 'Non'], 'answer' => 'B',
        ])->assertRedirect(route('admin.tests.editor', $draft));
        $new = $draft->bankQuestions()->where('position', 2)->firstOrFail();
        $this->delete(route('admin.questions.destroy', [$draft, $new]))->assertRedirect(route('admin.tests.editor', $draft));

        $this->post(route('admin.tests.publish', $draft))->assertRedirect();
        $this->assertTrue($draft->fresh()->published);
        $this->assertFalse($original->fresh()->published);
        $this->assertSame(1, $original->bankQuestions()->count());
    }
}
