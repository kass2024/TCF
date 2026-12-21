<?php

namespace App\Http\Controllers;

use App\Models\AssistantConversation;
use App\Services\Assistant\GeminiAssistant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AssistantController
{
    public function chat(Request $request, GeminiAssistant $assistant): JsonResponse
    {
        if (filled($request->input('website'))) {
            return response()->json(['reply' => 'Bonjour ! Posez votre question sur nos forfaits, tests ou formations.']);
        }

        $data = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
            'conversation_id' => ['nullable', 'uuid'],
            'history' => ['nullable', 'array', 'max:10'],
            'history.*' => ['array'],
            'history.*.role' => ['required_with:history.*', 'in:user,assistant'],
            'history.*.text' => ['required_with:history.*', 'string', 'max:4000'],
            'page' => ['nullable', 'string', 'max:200'],
        ]);

        $message = trim((string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]+/u', '', $data['message']));
        if ($message === '') {
            return response()->json(['message' => 'Écrivez votre question.'], 422);
        }

        $history = [];
        foreach (array_slice((array) ($data['history'] ?? []), -8) as $item) {
            $history[] = [
                'role' => $item['role'],
                'text' => strip_tags((string) $item['text']),
            ];
        }

        $conversation = null;
        if (! empty($data['conversation_id'])) {
            $conversation = AssistantConversation::where('public_id', $data['conversation_id'])->first();
        }

        if ($conversation === null) {
            $conversation = AssistantConversation::create([
                'public_id' => (string) Str::uuid(),
                'user_id' => $request->user()?->id,
                'title' => Str::limit($message, 120),
                'page' => Str::limit((string) ($data['page'] ?? ''), 255, '') ?: null,
                'last_message_at' => now(),
            ]);
        } else {
            $conversation->forceFill([
                'user_id' => $conversation->user_id ?? $request->user()?->id,
                'page' => Str::limit((string) ($data['page'] ?? $conversation->page ?? ''), 255, '') ?: $conversation->page,
                'last_message_at' => now(),
            ])->save();
        }

        $conversation->messages()->create([
            'role' => 'user',
            'content' => $message,
        ]);

        $result = $assistant->reply($message, $history, $data['page'] ?? null);

        $conversation->messages()->create([
            'role' => 'assistant',
            'content' => $result['reply'],
        ]);
        $conversation->forceFill(['last_message_at' => now()])->save();

        return response()->json([
            'reply' => $result['reply'],
            'conversation_id' => $conversation->public_id,
        ]);
    }
}
