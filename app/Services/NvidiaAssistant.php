<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class NvidiaAssistant
{
    public function ask(
        string $message,
        ?string $inventoryContext = null,
        array $history = []
    ): string {
        $apiKey = config('services.nvidia.key');
        $baseUrl = rtrim((string) config('services.nvidia.base_url'), '/');

        if (blank($apiKey)) {
            throw new RuntimeException('NVIDIA API key is not configured.');
        }

        $systemPrompt = 'You are the read-only inventory assistant for a company supplies system. '
            .'Always respond in clear, concise English. Answer inventory questions using the supplied context. '
            .'Use Laravel-provided stock statuses and summary values as the source of truth. Never invent product names, '
            .'quantities, prices, categories, or movement dates. If a needed fact is missing or older history is not included, '
            .'say what is missing. You may give general inventory best-practice advice, clearly labeled as general advice. '
            .'Politely redirect unrelated questions. Do not claim to change stock or perform actions; this assistant is read-only. '
            .'For stock-value questions, describe the result as an estimate based on recorded unit prices.';

        if (filled($inventoryContext)) {
            $systemPrompt .= "\n\nInventory context:\n".$inventoryContext;
        }

        $messages = [
            ['role' => 'system', 'content' => $systemPrompt],
        ];

        foreach (array_slice($history, -8) as $turn) {
            if (in_array($turn['role'] ?? null, ['user', 'assistant'], true) && is_string($turn['content'] ?? null)) {
                $messages[] = [
                    'role' => $turn['role'],
                    'content' => $turn['content'],
                ];
            }
        }

        $messages[] = ['role' => 'user', 'content' => $message];

        $response = Http::withToken($apiKey)
            ->acceptJson()
            ->timeout(60)
            ->post($baseUrl.'/chat/completions', [
                'model' => config('services.nvidia.model'),
                'messages' => [
                    ...$messages,
                ],
                'temperature' => 1,
                'top_p' => 0.95,
                'max_tokens' => 1024,
                'stream' => false,
            ]);

        if ($response->failed()) {
            throw new RuntimeException(
                'NVIDIA API request failed with status '.$response->status()
            );
        }

        $answer = $response->json('choices.0.message.content');

        if (! is_string($answer) || blank($answer)) {
            throw new RuntimeException('NVIDIA API returned no answer.');
        }

        return trim($answer);
    }
}
