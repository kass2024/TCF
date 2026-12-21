<?php

namespace App\Http\Controllers;

use App\Services\Assistant\GeminiAssistant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssistantController
{
    public function chat(Request $request, GeminiAssistant $assistant): JsonResponse
    {
        if (filled($request->input('website'))) {
            return response()->json(['reply' => 'Bonjour ! Posez votre question sur nos forfaits, tests ou formations.']);
        }

        $data = $request->validate([
            'message' => ['required', 'string', 'max:1000'],
            'history' => ['nullable', 'array', 'max:10'],
            'history.*' => ['array'],
            'history.*.role' => ['required_with:history.*', 'in:user,assistant'],
            'history.*.text' => ['required_with:history.*', 'string', 'max:700'],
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

        $result = $assistant->reply($message, $history, $data['page'] ?? null);

        return response()->json(['reply' => $result['reply']]);
    }
}
