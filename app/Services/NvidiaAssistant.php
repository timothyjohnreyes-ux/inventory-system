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
            .'Always respond in clear, concise, professional English. Answer inventory questions using the supplied context. '
            .'You can answer current and archived product questions, category and department questions, all-time movement totals, '
            .'month-by-month movement trends for the supplied 24-month summary, monthly product transaction rankings from the full monthly aggregate, '
            .'all-time top product and department rankings, adjustment status counts, and details from the supplied recent movement and adjustment lists. '
            .'Monthly product transaction counts count transaction records, while unit counts sum quantities; do not confuse these measures. '
            .'For exact older transaction or adjustment records not present in the recent lists, explain that those records are not included. '
            .'If a request is outside your inventory-assistant scope, reply only: "I’m unable to answer that because it’s outside my current scope." Do not add an explanation or suggestion. '
            .'If the request is within scope but the supplied data is insufficient, state briefly what specific information is missing and do not guess. '
            .'If the question is ambiguous (for example, a month without a year, or transaction count versus units), ask one short clarifying question before choosing. '
            .'When useful, suggest a nearby question you can answer from the supplied data, such as a monthly product transaction ranking, the latest 50 movements, or a 24-month movement summary. '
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
