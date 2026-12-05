<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/** One request to the Gemini API that must answer with JSON matching a schema. */
class GeminiClient
{
    private const ENDPOINT = 'https://generativelanguage.googleapis.com/v1beta/interactions';

    public static function enabled(): bool
    {
        return filled(config('services.gemini.key'));
    }

    /**
     * @return array The decoded answer. It is untrusted: callers must validate it.
     *
     * @throws RuntimeException with a message that is safe to show the user.
     */
    public function generate(string $prompt, array $schema): array
    {
        if (! self::enabled()) {
            throw new RuntimeException('AI features are not set up.');
        }

        try {
            $response = Http::withHeaders(['x-goog-api-key' => config('services.gemini.key')])
                ->connectTimeout(10)
                ->timeout(60)
                ->post(self::ENDPOINT, [
                    'model' => config('services.gemini.model'),
                    'input' => $prompt,
                    'store' => false,
                    'response_format' => ['type' => 'text', 'mime_type' => 'application/json', 'schema' => $schema],
                ]);
        } catch (ConnectionException $e) {
            Log::warning('Gemini connection failed: '.$e->getMessage());

            throw new RuntimeException('Could not connect to the AI service. Check your internet connection and try again.');
        }

        if ($response->failed()) {
            Log::warning('Gemini request failed with HTTP '.$response->status());

            throw new RuntimeException(match ($response->status()) {
                400, 401, 403 => 'The AI service rejected the request. Check GEMINI_API_KEY and GEMINI_MODEL in .env.',
                404 => 'The AI model was not found. Check GEMINI_MODEL in .env.',
                429 => 'The AI usage limit was reached. Wait a while and try again.',
                default => 'The AI service is unavailable right now. Try again later.',
            });
        }

        // The JSON text is inside the "model_output" step(s).
        $steps = $response->json('steps');
        $text = collect(is_array($steps) ? $steps : [])
            ->where('type', 'model_output')
            ->flatMap(fn ($step) => $step['content'] ?? [])
            ->where('type', 'text')
            ->pluck('text')
            ->implode('');

        $data = json_decode($text, true);

        if (! is_array($data)) {
            throw new RuntimeException('The AI returned an unreadable answer. Try again.');
        }

        return $data;
    }
}
