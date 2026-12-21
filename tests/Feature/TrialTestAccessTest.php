<?php

namespace Tests\Feature;

use App\Support\ReadingPassages;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TrialTestAccessTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/1WQAAAAASUVORK5CYII=';

    public function test_guests_can_open_the_three_trial_series_without_login(): void
    {
        foreach (range(1, 3) as $series) {
            $oral = $this->makeTest([
                'slug' => 'comprehension-orale-'.$series,
                'title' => 'Compréhension orale test '.$series,
                'skill' => 'listening',
            ]);
            $written = $this->makeTest([
                'slug' => 'comprehension-ecrite-'.$series,
                'title' => 'Compréhension écrite test '.$series,
                'skill' => 'reading',
            ]);

            $this->get(route('listening.test', ['series' => (string) $series]))
                ->assertOk()
                ->assertSee($oral->title)
                ->assertSee('data-public="1"', false);
            $this->get(route('reading.test', ['series' => (string) $series]))
                ->assertOk()
                ->assertSee($written->title)
                ->assertSee('data-public="1"', false);
        }
    }

    public function test_reading_trial_displays_transcribed_text_and_retains_an_untranscribed_illustration(): void
    {
        Storage::fake('local');
        $trial = $this->makeTest(['slug' => 'comprehension-ecrite-1']);
        $question = $trial->questions()->firstOrFail();
        $question->update(['image' => 'pcloud-bank/mirror/101', 'document' => null]);
        $illustrated = $trial->questions()->create([
            'position' => 2,
            'image' => 'pcloud-bank/mirror/102',
            'prompt' => 'Que montre cette illustration ?',
        ]);
        Storage::disk('local')->put(ReadingPassages::STORAGE_CATALOG, json_encode([
            101 => "Annonce de la bibliothèque\n\nLa bibliothèque ouvre à midi.",
        ], JSON_UNESCAPED_UNICODE));

        $this->get(route('reading.test', ['series' => '1']))
            ->assertOk()
            ->assertSeeInOrder(['Document à lire', 'Annonce de la bibliothèque', 'La bibliothèque ouvre à midi.'])
            ->assertDontSee($question->imageSource())
            ->assertSee($illustrated->imageSource());
    }

    public function test_guests_can_load_trial_media_but_not_paid_media(): void
    {
        Storage::fake('local');
        $trial = $this->makeTest(['slug' => 'comprehension-orale-1', 'skill' => 'listening']);
        $question = $trial->questions()->firstOrFail();
        $question->update(['image' => 'pcloud-bank/mirror/301']);
        Storage::disk('local')->put($question->image, base64_decode(self::PNG));

        $paid = $this->makeTest(['slug' => 'pcloud-999']);
        $paidQuestion = $paid->questions()->firstOrFail();
        $paidQuestion->update(['image' => 'pcloud-bank/mirror/302']);
        Storage::disk('local')->put($paidQuestion->image, base64_decode(self::PNG));

        $this->get(route('trials.media', ['test' => $trial->slug, 'question' => $question, 'kind' => 'image']))
            ->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->get(route('tests.media', ['test' => $paid->slug, 'question' => $paidQuestion, 'kind' => 'image']))
            ->assertRedirect(route('login'));
    }

    public function test_a_paid_test_with_the_same_series_name_is_not_a_trial(): void
    {
        $this->makeTest(['slug' => 'comprehension-orale-1', 'pcloud_quiz_id' => 123]);

        $this->get(route('listening.test', ['series' => '1']))->assertNotFound();
    }
}
