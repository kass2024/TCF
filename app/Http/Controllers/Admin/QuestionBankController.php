<?php

namespace App\Http\Controllers\Admin;

use App\Models\Question;
use App\Models\Test;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class QuestionBankController
{
    public function create(): View
    {
        return view('admin.question-series', ['title' => 'Nouvelle série', 'test' => null, 'questions' => collect(), 'editable' => false]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'skill' => ['required', Rule::in(['reading', 'listening'])],
            'duration_minutes' => ['required', 'integer', 'between:1,180'],
        ]);

        $test = Test::create([
            ...$data,
            'slug' => Str::ulid()->toBase32(),
            'published' => false,
        ]);

        return redirect()->route('admin.tests.editor', $test)->with('status', 'Série créée. Ajoutez ses questions.');
    }

    public function edit(Test $test): View
    {
        return view('admin.question-series', [
            'title' => $test->title,
            'test' => $test,
            'editable' => $this->isEditable($test),
            'questions' => $test->bankQuestions()->with('options')->paginate(100),
        ]);
    }

    public function revise(Test $test): RedirectResponse
    {
        $revision = DB::transaction(function () use ($test): Test {
            $source = Test::lockForUpdate()->findOrFail($test->id);
            abort_unless($source->published, 409, 'Seule une série publiée peut être révisée.');

            $draft = Test::where('revision_of_id', $source->id)->where('published', false)->latest('id')->first();
            if ($draft && ! $draft->attempts()->exists()) {
                return $draft;
            }

            $revision = $source->replicate(['slug', 'pcloud_quiz_id', 'revision_of_id']);
            $revision->forceFill([
                'slug' => Str::ulid()->toBase32(),
                'revision_of_id' => $source->id,
                'published' => false,
            ])->save();

            $revision->plans()->sync($source->plans()->pluck('plans.id'));
            foreach ($source->bankQuestions()->with('options')->get() as $original) {
                $copy = $original->replicate();
                $revision->bankQuestions()->save($copy);
                foreach ($original->options as $option) {
                    $copy->options()->save($option->replicate());
                }
            }

            return $revision;
        }, 3);

        return redirect()->route('admin.tests.editor', $revision)->with('status', 'Brouillon prêt à modifier.');
    }

    public function publish(Test $test): RedirectResponse
    {
        DB::transaction(function () use ($test): void {
            $draft = $this->lockEditable($test);
            if (! $draft->questions()->exists()) {
                throw ValidationException::withMessages(['test' => 'Ajoutez au moins une question disponible avant de publier.']);
            }

            if ($draft->revision_of_id) {
                $previous = Test::whereKey($draft->revision_of_id)->lockForUpdate()->firstOrFail();
                abort_unless($previous->published, 409, 'Une autre révision de cette série a déjà été publiée.');
                $previous->update(['published' => false]);
            }

            $draft->update(['published' => true]);
        }, 3);

        return back()->with('status', 'La série est disponible dans la banque de tests.');
    }

    public function question(Test $test, ?Question $question = null): View
    {
        if ($question !== null) {
            abort_unless($question->test_id === $test->id, 404);
            $question->load('options');
        }

        return view('admin.question-editor', [
            'title' => $question ? 'Modifier la question '.$question->position : 'Ajouter une question',
            'test' => $test,
            'question' => $question,
            'editable' => $this->isEditable($test),
            'position' => $question?->position ?? (int) $test->bankQuestions()->max('position') + 1,
        ]);
    }

    public function save(Request $request, Test $test, ?Question $question = null): RedirectResponse
    {
        $data = $request->validate([
            'position' => ['required', 'integer', 'between:1,65535'],
            'prompt' => ['required', 'string', 'max:8000'],
            'document' => ['nullable', 'string', 'max:30000'],
            'audio_script' => ['nullable', 'string', 'max:12000'],
            'explanation' => ['nullable', 'string', 'max:8000'],
            'options' => ['required', 'array:A,B,C,D'],
            'options.*' => ['nullable', 'string', 'max:8000'],
            'answer' => ['nullable', Rule::in(['A', 'B', 'C', 'D'])],
            'available' => ['required', 'boolean'],
            'image_upload' => ['nullable', 'file', 'mimes:jpeg,png,webp,gif', 'max:12288'],
            'audio_upload' => ['nullable', 'file', 'mimes:mp3,ogg,wav,m4a,aac,webm', 'max:51200'],
            'remove_image' => ['nullable', 'boolean'],
            'remove_audio' => ['nullable', 'boolean'],
        ]);
        $options = array_filter($data['options'], fn ($value) => filled($value));
        if ($data['available'] && (count($options) < 2 || ! isset($options[$data['answer'] ?? '']))) {
            throw ValidationException::withMessages(['answer' => 'Indiquez au moins deux choix et sélectionnez la bonne réponse.']);
        }

        $uploadPaths = [];
        try {
            DB::transaction(function () use ($request, $test, $question, $data, $options, &$uploadPaths): void {
                $draft = $this->lockEditable($test);
                $row = $question !== null ? $draft->bankQuestions()->findOrFail($question->id) : $draft->bankQuestions()->make();
                $existingPosition = $draft->bankQuestions()->where('position', $data['position']);
                if ($row->exists) {
                    $existingPosition->whereKeyNot($row->id);
                }
                if ($existingPosition->exists()) {
                    throw ValidationException::withMessages(['position' => 'Ce numéro est déjà attribué dans cette série.']);
                }

                $row->fill(Arr::only($data, ['position', 'prompt', 'document', 'audio_script', 'explanation', 'available']));
                foreach (['image', 'audio'] as $kind) {
                    if ($request->hasFile($kind.'_upload')) {
                        $path = $request->file($kind.'_upload')->store('question-media', 'local');
                        abort_unless(is_string($path), 500);
                        $uploadPaths[] = $path;
                        $row->{$kind} = $path;
                    } elseif ($request->boolean('remove_'.$kind)) {
                        $row->{$kind} = null;
                    }
                }
                $row->save();

                $row->options()->delete();
                foreach ($options as $label => $text) {
                    $row->options()->create(['label' => $label, 'text' => $text, 'is_correct' => $label === ($data['answer'] ?? null)]);
                }
            });
        } catch (Throwable $error) {
            Storage::disk('local')->delete($uploadPaths);
            throw $error;
        }

        return redirect()->route('admin.tests.editor', $test)->with('status', 'Question enregistrée.');
    }

    /**
     * Quick image replacement from the series page (draft series only).
     * The previous file is kept: revisions may still point to it.
     */
    public function image(Request $request, Test $test, Question $question): RedirectResponse
    {
        $request->validate([
            'image_upload' => ['required', 'file', 'mimes:jpeg,png,webp,gif', 'max:12288'],
        ]);

        $path = $request->file('image_upload')->store('question-media', 'local');
        abort_unless(is_string($path), 500);

        try {
            DB::transaction(function () use ($test, $question, $path): void {
                $row = $this->lockEditable($test)->bankQuestions()->findOrFail($question->id);
                $row->update(['image' => $path]);
            }, 3);
        } catch (Throwable $error) {
            Storage::disk('local')->delete($path);
            throw $error;
        }

        return back()->with('status', 'Image de la question '.$question->position.' mise à jour.');
    }

    public function destroy(Test $test, Question $question): RedirectResponse
    {
        DB::transaction(function () use ($test, $question): void {
            $this->lockEditable($test)->bankQuestions()->findOrFail($question->id)->delete();
        }, 3);

        return redirect()->route('admin.tests.editor', $test)->with('status', 'Question retirée du brouillon.');
    }

    private function isEditable(Test $test): bool
    {
        return ! $test->published && ! $test->attempts()->exists()
            && ! Test::where('revision_of_id', $test->id)->exists();
    }

    private function lockEditable(Test $test): Test
    {
        $locked = Test::lockForUpdate()->findOrFail($test->id);
        abort_unless($this->isEditable($locked), 409, 'Cette version est verrouillée. Modifiez un brouillon.');

        return $locked;
    }
}
