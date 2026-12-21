<?php

namespace App\Support;

use App\Models\Question;
use Illuminate\Support\Facades\Storage;

final class ReadingPassages
{
    public const CATALOG = 'data/reading-passages.json';
    public const STORAGE_CATALOG = 'pcloud-bank/reading-passages.json';

    public const GENERIC_PROMPT = 'Lisez le document et choisissez la bonne réponse.';

    private ?array $passages = null;

    public function transcription(?Question $question): ?string
    {
        $entry = $this->entry($question);

        if ($entry === null) {
            return null;
        }

        $text = is_array($entry) ? ($entry['text'] ?? null) : $entry;

        return is_string($text) && filled($text) ? $text : null;
    }

    /**
     * The question printed at the bottom of the scanned document, when the
     * stored prompt is only the generic instruction.
     */
    public function prompt(?Question $question): ?string
    {
        if ($question === null) {
            return null;
        }

        $stored = (string) $question->prompt;

        if (trim($stored) !== self::GENERIC_PROMPT || $this->transcription($question) === null) {
            return $stored;
        }

        $entry = $this->entry($question);
        $embedded = is_array($entry) ? ($entry['question'] ?? null) : null;

        return is_string($embedded) && filled($embedded) ? $embedded : $stored;
    }

    private function entry(?Question $question): mixed
    {
        if ($question === null || filled($question->document)) {
            return null;
        }

        if (! preg_match('~\Apcloud-bank/mirror/([0-9]+)\z~', $question->image ?? '', $matches)) {
            return null;
        }

        $this->passages ??= $this->loadCatalog();

        return $this->passages[$matches[1]] ?? null;
    }

    private function loadCatalog(): array
    {
        $disk = Storage::disk('local');

        if ($disk->exists(self::STORAGE_CATALOG)) {
            $parsed = json_decode($disk->get(self::STORAGE_CATALOG) ?? '', true);

            return is_array($parsed) ? $parsed : [];
        }

        $bundled = resource_path(self::CATALOG);
        if (! is_file($bundled)) {
            return [];
        }

        $parsed = json_decode((string) file_get_contents($bundled), true);

        return is_array($parsed) ? $parsed : [];
    }
}
