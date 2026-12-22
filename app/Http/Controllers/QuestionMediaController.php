<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Models\Test;
use App\Services\PcloudBankMedia;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class QuestionMediaController
{
    public function __invoke(Request $request, Test $test, Question $question, string $kind, PcloudBankMedia $cloud): BinaryFileResponse
    {
        abort_unless($question->test_id === $test->id, 404);
        $user = $request->user();
        abort_unless($user->isAdmin() || ($question->available && ($test->published
            || $test->attempts()->where('user_id', $user->id)->exists())), 404);

        return $this->serve($question, $kind, $cloud);
    }

    public function trial(Request $request, Test $test, Question $question, string $kind, PcloudBankMedia $cloud): BinaryFileResponse
    {
        abort_unless($test->isTrial() && $test->published, 404);
        abort_unless($question->test_id === $test->id && $question->available, 404);

        $user = $request->user();
        $hasFullAccess = $user !== null && ($user->isAdmin() || $user->activePaidEnrollment() !== null);
        if (! $hasFullAccess) {
            $freeQuestionIds = $test->questions()
                ->limit(\App\Support\FreeTrial::QUESTION_LIMIT)
                ->pluck('id');
            abort_unless($freeQuestionIds->contains($question->id), 404);
        }

        return $this->serve($question, $kind, $cloud);
    }

    private function serve(Question $question, string $kind, PcloudBankMedia $cloud): BinaryFileResponse
    {
        $path = $kind === 'audio' ? $question->audio : $question->image;
        abort_unless(Question::isPrivateMedia($path), 404);

        if (! Storage::disk('local')->exists($path)) {
            try {
                $cached = $cloud->cache($path, (int) ($question->source['media_sizes'][$kind] ?? 0));
            } catch (LockTimeoutException) {
                $cached = false;
            }

            abort_unless($cached, 503, 'Document temporairement indisponible.');
        }

        $mime = Storage::disk('local')->mimeType($path);
        $allowed = match ($kind) {
            'image' => ['image/jpeg', 'image/png', 'image/webp', 'image/gif'],
            'audio' => ['audio/mpeg', 'audio/ogg', 'application/ogg', 'audio/wav', 'audio/x-wav', 'audio/mp4', 'audio/aac', 'audio/webm'],
        };
        abort_unless(in_array($mime, $allowed, true), 404);

        $response = response()->file(Storage::disk('local')->path($path), [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=604800, immutable',
        ]);
        $response->setPrivate();
        $response->headers->addCacheControlDirective('max-age', 604800);
        $response->headers->addCacheControlDirective('immutable');
        $response->setAutoEtag();

        return $response;
    }
}
