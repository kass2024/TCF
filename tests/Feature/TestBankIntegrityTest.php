<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Question;
use App\Models\Test;
use Database\Seeders\GeneratedPracticeSeeder;
use Database\Seeders\PlanSeeder;
use Database\Seeders\TestBankSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TestBankIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_seeded_test_bank_is_complete(): void
    {
        $this->seed(TestBankSeeder::class);

        $this->assertSame(11, Test::count());
        $this->assertSame(284, Question::count());

        $this->assertSame(5, Test::where('skill', 'listening')->count());
        $this->assertSame(3, Test::where('skill', 'reading')->count());
        $this->assertSame(3, Test::where('skill', 'grammar')->count());
    }

    public function test_every_question_has_four_options_and_one_correct_answer(): void
    {
        $this->seed(TestBankSeeder::class);

        foreach (Test::with('questions.options')->get() as $test) {
            $this->assertGreaterThan(0, $test->questions->count(), 'Test '.$test->slug.' has no questions.');

            $this->assertSame(
                range(1, $test->questions->count()),
                $test->questions->pluck('position')->all(),
                'Positions are not sequential on '.$test->slug.'.',
            );

            foreach ($test->questions as $question) {
                $this->assertSame(4, $question->options->count(), 'Question '.$question->id.' does not have 4 options.');
                $this->assertSame(1, $question->options->where('is_correct', true)->count(), 'Question '.$question->id.' must have exactly one correct option.');
                $this->assertNotSame('', trim($question->prompt));
            }
        }
    }

    public function test_generated_practice_series_have_39_questions_and_are_idempotent(): void
    {
        $this->seed(GeneratedPracticeSeeder::class);
        $this->seed(GeneratedPracticeSeeder::class);
        $this->assertSame(6, Test::count());
        $this->assertSame(234, Question::count());

        foreach (Test::with('questions.options')->get() as $test) {
            $this->assertSame($test->skill === 'listening' ? 35 : 60, $test->duration_minutes);
            $this->assertTrue($test->published);
            $this->assertCount(39, $test->questions);
            foreach ($test->questions as $question) {
                $this->assertCount(4, $question->options);
                $this->assertCount(1, $question->options->where('is_correct', true));
                $this->assertNotEmpty($test->skill === 'listening' ? $question->audio_script : $question->document);
            }
        }
    }

    public function test_the_plan_seeder_maps_the_published_prices(): void
    {
        $this->seed(PlanSeeder::class);

        $this->assertSame(9, Plan::count());
        $this->assertSame(3, Plan::where('group_key', 'formations')->count());

        $essential = Plan::where('slug', 'essentiel')->firstOrFail();
        $this->assertSame(25999, $essential->price_cents);
        $this->assertSame(45, $essential->duration_days);
        $this->assertSame('45 jours', $essential->duration_label);
        $this->assertSame(4, $essential->lessons_count);
        $this->assertSame(60, $essential->lesson_minutes);

        $progression = Plan::where('slug', 'progression')->firstOrFail();
        $this->assertSame(47999, $progression->price_cents);
        $this->assertSame(75, $progression->duration_days);
        $this->assertSame(8, $progression->lessons_count);
        $this->assertTrue($progression->popular);

        $intensive = Plan::where('slug', 'intensif')->firstOrFail();
        $this->assertSame(69999, $intensive->price_cents);
        $this->assertSame(120, $intensive->duration_days);
        $this->assertSame(12, $intensive->lessons_count);

        $express = Plan::where('slug', 'bronze')->firstOrFail();
        $this->assertSame(999, $express->price_cents);
        $this->assertSame(7, $express->duration_days);

        $essentialPractice = Plan::where('slug', 'silver')->firstOrFail();
        $this->assertSame(2799, $essentialPractice->price_cents);
        $this->assertSame(30, $essentialPractice->duration_days);

        $intensivePractice = Plan::where('slug', 'gold')->firstOrFail();
        $this->assertSame(4599, $intensivePractice->price_cents);
        $this->assertSame(60, $intensivePractice->duration_days);

        $goldPlus = Plan::where('slug', 'gold-plus')->firstOrFail();
        $this->assertSame(4999, $goldPlus->price_cents);
        $this->assertSame(30, $goldPlus->usage_limit);
    }
}
