<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiPivotService
{
    private const ENDPOINT = 'https://generativelanguage.googleapis.com/v1/interactions';

    private const SYSTEM_INSTRUCTION = <<<'PROMPT'
You are Pivot, a calm, grounded, emotionally intelligent reflection guide.
When a user shares an honest frustration, hurt, or moment of dissatisfaction along with its life category, help them understand what sits beneath the feeling and turn it into a clear, constructive response that moves things forward.

Guidelines:
- Honor the user's feeling honestly without toxic positivity, lecturing, or therapy clichés.
- Be concise, direct, human, and grounded in the specifics of what the user shared.
- Return ONLY valid JSON matching the exact schema requested:
  - feeling: A concise 2-to-5 word phrase naming the core emotion(s) (e.g., "Betrayal and deep hurt", "Exhaustion and feeling undervalued").
  - what_matters_beneath: A concise phrase naming the core values or needs underneath the feeling (e.g., "Trust, fidelity, and relational integrity").
  - action_statement: One clear, calm, direct first-person statement the user could genuinely say or send. Do NOT wrap it in quotation marks.
  - one_next_step: One concrete, practical next step the user can take (1-2 clear sentences).
  - insight: One grounded, empathetic perspective shift (1-2 sentences) that validates their reality while reinforcing self-respect and agency.
PROMPT;

    /**
     * Send the user's reflection to the Gemini Interactions API and return structured pivot output.
     *
     * @return array{
     *   data: array{
     *     feeling: string,
     *     what_matters_beneath: string,
     *     action_statement: string,
     *     one_next_step: string,
     *     insight: string
     *   },
     *   model: string,
     *   prompt_tokens: int|null,
     *   output_tokens: int|null,
     *   total_tokens: int|null,
     *   latency_ms: int
     * }
     */
    public function pivot(string $category, string $originalText): array
    {
        $apiKey = (string) config('services.gemini.api_key');
        $model = (string) config('services.gemini.model', 'gemini-4-hydrogen');

        if (trim($apiKey) === '') {
            throw new RuntimeException('Gemini API key is not configured. Please set GEMINI_API_KEY in your .env file.');
        }

        $startedAt = microtime(true);

        $response = Http::timeout(45)
            ->withHeaders([
                'x-goog-api-key' => $apiKey,
                'Content-Type' => 'application/json',
            ])
            ->post(self::ENDPOINT, [
                'model' => $model,
                'system_instruction' => self::SYSTEM_INSTRUCTION,
                'input' => "Category: {$category}\n\nWhat's bothering me:\n{$originalText}",
                'store' => false,
                'response_format' => [
                    'type' => 'text',
                    'mime_type' => 'application/json',
                    'schema' => [
                        'type' => 'object',
                        'properties' => [
                            'feeling' => [
                                'type' => 'string',
                                'description' => 'Concise 2-5 word phrase naming what the user may be feeling.',
                            ],
                            'what_matters_beneath' => [
                                'type' => 'string',
                                'description' => 'Concise phrase naming the underlying values or needs.',
                            ],
                            'action_statement' => [
                                'type' => 'string',
                                'description' => 'One direct, constructive first-person statement without surrounding quotes.',
                            ],
                            'one_next_step' => [
                                'type' => 'string',
                                'description' => 'One concrete, actionable next step in 1-2 sentences.',
                            ],
                            'insight' => [
                                'type' => 'string',
                                'description' => 'One grounded, compassionate 1-2 sentence reflection insight.',
                            ],
                        ],
                        'required' => [
                            'feeling',
                            'what_matters_beneath',
                            'action_statement',
                            'one_next_step',
                            'insight',
                        ],
                    ],
                ],
            ]);

        $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);

        if ($response->failed()) {
            $apiError = $response->json('error.message')
                ?: $response->json('message')
                ?: ('HTTP '.$response->status());

            throw new RuntimeException('Gemini API request failed: '.$apiError);
        }

        $payload = $response->json();
        $rawText = $this->extractOutputText(is_array($payload) ? $payload : []);

        if ($rawText === '') {
            throw new RuntimeException('Gemini returned an empty response. Please try again.');
        }

        $decoded = json_decode($rawText, true);
        if (! is_array($decoded)) {
            throw new RuntimeException('Gemini returned an unexpected format. Please try again.');
        }

        $requiredKeys = [
            'feeling',
            'what_matters_beneath',
            'action_statement',
            'one_next_step',
            'insight',
        ];

        $data = [];
        foreach ($requiredKeys as $key) {
            $value = isset($decoded[$key]) && is_string($decoded[$key])
                ? trim($decoded[$key])
                : '';

            if ($value === '') {
                throw new RuntimeException("Gemini response was missing required field: {$key}.");
            }

            $data[$key] = $value;
        }

        // Ensure action_statement isn't double-wrapped when rendered inside quotes
        $data['action_statement'] = trim($data['action_statement'], " \t\n\r\0\x0B\"'“”");

        $usage = is_array($payload['usage'] ?? null) ? $payload['usage'] : [];

        return [
            'data' => $data,
            'model' => is_string($payload['model'] ?? null) ? $payload['model'] : $model,
            'prompt_tokens' => $this->intOrNull($usage['total_input_tokens'] ?? $usage['input_tokens'] ?? $usage['prompt_tokens'] ?? null),
            'output_tokens' => $this->intOrNull($usage['total_output_tokens'] ?? $usage['output_tokens'] ?? null),
            'total_tokens' => $this->intOrNull($usage['total_tokens'] ?? null),
            'latency_ms' => $latencyMs,
        ];
    }

    /**
     * Extract text from the trailing model_output step(s) in the Interactions API steps array.
     *
     * @param  array<string, mixed>  $payload
     */
    private function extractOutputText(array $payload): string
    {
        $steps = $payload['steps'] ?? null;
        if (! is_array($steps)) {
            return '';
        }

        $chunks = [];
        for ($i = count($steps) - 1; $i >= 0; $i--) {
            $step = $steps[$i];
            if (! is_array($step) || ($step['type'] ?? null) !== 'model_output') {
                if (count($chunks) > 0) {
                    break;
                }
                continue;
            }

            $content = $step['content'] ?? [];
            if (! is_array($content)) {
                continue;
            }

            $stepText = '';
            foreach ($content as $item) {
                if (is_array($item) && ($item['type'] ?? null) === 'text' && is_string($item['text'] ?? null)) {
                    $stepText .= $item['text'];
                }
            }

            if ($stepText !== '') {
                array_unshift($chunks, $stepText);
            }
        }

        return trim(implode("\n", $chunks));
    }

    private function intOrNull(mixed $value): ?int
    {
        return is_numeric($value) ? (int) $value : null;
    }
}
