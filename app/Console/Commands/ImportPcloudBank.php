<?php

namespace App\Console\Commands;

use App\Models\Test;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ImportPcloudBank extends Command
{
    protected $signature = 'tcf:import-pcloud {--verify-local : Require all original files in the private local mirror}';

    protected $description = 'Import the TCF question manifest and verify the pCloud archive inventory';

    public function handle(): int
    {
        $disk = Storage::disk('local');
        $source = json_decode($disk->get('pcloud-bank/questions.json'), true, flags: JSON_THROW_ON_ERROR);
        $inventory = json_decode($disk->get('pcloud-bank/inventory.json'), true, flags: JSON_THROW_ON_ERROR);
        $files = [];
        $localFiles = 0;

        foreach ($inventory['files'] as $file) {
            if (! preg_match('/\A[0-9]+\z/', (string) $file['fileid']) || isset($files[$file['path']])) {
                throw new RuntimeException('An inventory path is duplicated or has an invalid file ID.');
            }
            $files[$file['path']] = $file;
            $path = 'pcloud-bank/mirror/'.$file['fileid'];
            if ($disk->exists($path) && $disk->size($path) === $file['size']) {
                $localFiles++;
            }
        }

        $this->line($localFiles.'/'.count($files).' pCloud files verified on disk.');
        if ($this->option('verify-local') && $localFiles !== count($files)) {
            $this->error('The local mirror is incomplete.');

            return self::FAILURE;
        }

        $series = [];
        $missing = [];
        foreach (['comprehension_ecrite' => 'reading', 'comprehension_orale' => 'listening'] as $category => $skill) {
            foreach ($source['categories'][$category]['tests'] as $test) {
                $series[] = $this->prepareTest($test, $skill, $files, $missing);
            }
        }

        $positions = array_sum(array_map(fn (array $test) => count($test['questions']), $series));
        if (count($series) !== $source['meta']['totalTests'] || $positions !== $source['meta']['totalQuestions']
            || count(array_unique(array_column($series, 'pcloud_id'))) !== count($series)) {
            throw new RuntimeException('The question counts or test identifiers do not match questions.json.');
        }

        $sourceUnavailable = [];
        foreach ($series as $test) {
            foreach ($test['questions'] as $question) {
                if (! $question['source']['available']) {
                    $sourceUnavailable[] = ['quiz_id' => $test['pcloud_id'], 'position' => $question['position']];
                }
            }
        }
        if (isset($source['meta']['availableQuestions']) && $positions - count($sourceUnavailable) !== $source['meta']['availableQuestions']) {
            throw new RuntimeException('The number of available positions differs from questions.json.');
        }

        $added = 0;
        foreach ($series as $test) {
            $added += DB::transaction(fn () => $this->storeTest($test), 3);
        }

        $disk->put('pcloud-bank/import-report.json', json_encode([
            'tests' => count($series), 'positions' => $positions,
            'files' => count($files), 'local_files' => $localFiles,
            'missing_media' => $missing, 'source_unavailable' => $sourceUnavailable,
            'unavailable' => array_sum(array_map(
                fn (array $test) => count(array_filter($test['questions'], fn (array $question) => ! $question['available'])),
                $series,
            )),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        $this->info(count($series)." source tests and $positions question positions checked. $added new tests imported.");
        $this->line(count($missing).' unresolved question media references. See the private import report for details.');

        return self::SUCCESS;
    }

    private function prepareTest(array $test, string $skill, array $files, array &$missing): array
    {
        $questions = [];
        foreach ($test['questions'] as $source) {
            $number = (int) $source['number'];
            if (isset($questions[$number]) || $number < 1) {
                throw new RuntimeException('Invalid question number in quiz '.$test['quizId'].'.');
            }

            $available = $source['available'] === true;
            $options = [];
            foreach ((array) $source['options'] as $label => $text) {
                $options[$label] = $this->cleanText((string) $text);
            }
            $data = [
                'position' => $number,
                'prompt' => $this->cleanText($source['prompt'] ?: null) ?: ($skill === 'reading'
                    ? 'Lisez le document et choisissez la bonne réponse.'
                    : 'Écoutez le document et choisissez la bonne réponse.'),
                'available' => $available,
                'source' => [
                    'image' => $source['image'], 'audio' => $source['audio'], 'available' => $available,
                    'quiz_id' => $test['quizId'], 'media_sizes' => [], 'missing' => [],
                ],
                'options' => $options,
                'answer' => $source['answer'],
            ];

            if ($available && (! array_key_exists($source['answer'], $source['options']) || count($source['options']) < 2
                || array_diff(array_keys($source['options']), ['A', 'B', 'C', 'D']))) {
                throw new RuntimeException('Invalid answer choices in quiz '.$test['quizId'].', question '.$number.'.');
            }

            foreach (['image', 'audio'] as $kind) {
                $asset = $source[$kind];
                if ($asset === null) {
                    continue;
                }
                if (! isset($files[$asset])) {
                    $missing[] = ['quiz_id' => $test['quizId'], 'position' => $number, 'path' => $asset];
                    $data['source']['missing'][] = $asset;
                    $data['available'] = false;

                    continue;
                }
                $file = $files[$asset];
                $data[$kind] = 'pcloud-bank/mirror/'.$file['fileid'];
                $data['source']['media_sizes'][$kind] = $file['size'];
            }

            $questions[$number] = $data;
        }

        if (count($questions) !== $test['questionCount']) {
            throw new RuntimeException('Question count differs for quiz '.$test['quizId'].'.');
        }

        return [
            'pcloud_id' => $test['quizId'],
            'title' => $this->cleanText((string) $test['title']),
            'skill' => $skill,
            'questions' => $questions,
        ];
    }

    private function cleanText(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        return trim(str_replace(["\u{FFFC}", "\u{FFFD}", "\u{FEFF}"], '', $value));
    }

    private function storeTest(array $data): int
    {
        $test = Test::firstOrCreate(['pcloud_quiz_id' => $data['pcloud_id']], [
            'slug' => 'pcloud-'.$data['pcloud_id'],
            'title' => $data['title'],
            'skill' => $data['skill'],
            'duration_minutes' => $data['skill'] === 'reading' ? 60 : 35,
            'level' => 'A1–C2',
            'published' => true,
            'sort' => 1000,
        ]);

        if (! $test->wasRecentlyCreated) {
            return 0;
        }

        foreach ($data['questions'] as $item) {
            $options = $item['options'];
            $answer = $item['answer'];
            unset($item['options'], $item['answer']);
            $question = $test->bankQuestions()->create($item);

            foreach ($options as $label => $text) {
                $question->options()->create(['label' => $label, 'text' => $text, 'is_correct' => $label === $answer]);
            }
        }

        return 1;
    }
}
