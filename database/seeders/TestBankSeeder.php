<?php

namespace Database\Seeders;

use App\Models\Test;
use Illuminate\Database\Seeder;

class TestBankSeeder extends Seeder
{
    public function run(): void
    {
        $sort = 0;

        // The three original listening series live in config/listening-tests.php.
        foreach (config('listening-tests.tests', []) as $series => $test) {
            $this->store([
                'slug' => 'comprehension-orale-'.$series,
                'title' => $test['title'],
                'skill' => 'listening',
                'description' => 'Série '.$series.' : '.count($test['questions']).' questions au format TCF Canada.',
                'duration_minutes' => $test['duration'] ?? 25,
                'level' => 'B1-B2',
                'sort' => $sort++,
                'questions' => array_map(fn (array $question) => [
                    'prompt' => $question['question'],
                    'document' => null,
                    'audio_script' => $question['document'] ?? null,
                    'audio' => $question['audio'] ?? null,
                    'image' => $question['image'] ?? null,
                    'explanation' => $question['explanation'] ?? null,
                    'options' => $question['options'],
                    'answer' => $question['answer'],
                ], $test['questions']),
            ]);
        }

        foreach (['reading', 'grammar', 'listening-extra'] as $file) {
            $path = database_path('seeders/data/'.$file.'.php');

            if (! is_file($path)) {
                continue;
            }

            foreach (require $path as $test) {
                $test['sort'] = $sort++;
                $this->store($test);
            }
        }
    }

    private function store(array $data): void
    {
        $test = Test::updateOrCreate(['slug' => $data['slug']], [
            'title' => $data['title'],
            'skill' => $data['skill'],
            'description' => $data['description'] ?? null,
            'duration_minutes' => $data['duration_minutes'] ?? 20,
            'level' => $data['level'] ?? null,
            'pass_score' => $data['pass_score'] ?? 60,
            'published' => $data['published'] ?? true,
            'sort' => $data['sort'] ?? 0,
        ]);

        foreach (array_values($data['questions']) as $index => $question) {
            $model = $test->questions()->updateOrCreate(
                ['position' => $index + 1],
                [
                    'prompt' => $question['prompt'],
                    'document' => $question['document'] ?? null,
                    'audio_script' => $question['audio_script'] ?? null,
                    'audio' => $question['audio'] ?? null,
                    'image' => $question['image'] ?? null,
                    'explanation' => $question['explanation'] ?? null,
                    'available' => $question['available'] ?? true,
                ],
            );

            foreach ($question['options'] as $label => $text) {
                $model->options()->updateOrCreate(
                    ['label' => $label],
                    ['text' => $text, 'is_correct' => $label === $question['answer']],
                );
            }
        }
    }
}
