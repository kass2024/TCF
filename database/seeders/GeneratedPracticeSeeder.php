<?php

namespace Database\Seeders;

use App\Models\Test;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use UnexpectedValueException;

class GeneratedPracticeSeeder extends Seeder
{
    public function run(): void
    {
        foreach (File::glob(database_path('seeders/data/tcf-blanc-*.json')) as $file) {
            $data = json_decode(File::get($file), true, flags: JSON_THROW_ON_ERROR);
            $this->import($data);
        }
    }

    private function import(array $data): void
    {
        if (! in_array($data['skill'] ?? null, ['listening', 'reading'], true)
            || count($data['questions'] ?? []) !== 39) {
            throw new UnexpectedValueException('A TCF practice series must have one supported skill and 39 questions.');
        }

        DB::transaction(function () use ($data): void {
            $test = Test::firstOrCreate(['slug' => $data['slug']], [
                'title' => $data['title'],
                'skill' => $data['skill'],
                'description' => $data['description'],
                'duration_minutes' => $data['duration_minutes'],
                'level' => $data['level'],
                'pass_score' => 60,
                'published' => true,
                'sort' => 100 + (int) substr($data['slug'], strrpos($data['slug'], '-') + 1),
            ]);

            // Published tests with attempts retain their original documents and answer keys.
            if (! $test->wasRecentlyCreated) {
                return;
            }

            foreach (array_values($data['questions']) as $index => $question) {
                $document = $data['skill'] === 'listening' ? 'audio_script' : 'document';
                if (array_keys($question['options'] ?? []) !== ['A', 'B', 'C', 'D']
                    || ! in_array($question['answer'] ?? null, ['A', 'B', 'C', 'D'], true)
                    || blank($question[$document] ?? null)
                    || blank($question['prompt'] ?? null)
                    || blank($question['explanation'] ?? null)) {
                    throw new UnexpectedValueException('Invalid question '.($index + 1).' in '.$test->slug.'.');
                }

                $item = $test->questions()->create([
                    'position' => $index + 1,
                    'prompt' => $question['prompt'],
                    $document => $question[$document],
                    'explanation' => $question['explanation'],
                ]);
                foreach ($question['options'] as $label => $option) {
                    $item->options()->create([
                        'label' => $label,
                        'text' => $option,
                        'is_correct' => $label === $question['answer'],
                    ]);
                }
            }
        });
    }
}
