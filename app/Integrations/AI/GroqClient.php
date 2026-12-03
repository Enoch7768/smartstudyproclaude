<?php

declare(strict_types=1);

namespace App\Integrations\AI;

use App\Integrations\HttpClient;
use RuntimeException;

class GroqClient
{
    public function configured(): bool
    {
        return (string) config('integrations.groq.api_key') !== '';
    }

    public function chat(array $messages): array
    {
        if (!$this->configured()) {
            throw new RuntimeException('not_configured');
        }
        $model = (string) config('integrations.groq.model');
        $headers = [
            'Authorization' => 'Bearer ' . config('integrations.groq.api_key'),
            'Content-Type' => 'application/json',
        ];
        $request = static function (string $model) use ($headers, $messages): array {
            $payload = [
                'model' => $model,
                'messages' => $messages,
                'max_completion_tokens' => (int) config('integrations.groq.max_output_tokens'),
            ];
            if (!str_starts_with($model, 'openai/gpt-oss-')) {
                $payload['temperature'] = 0.3;
            }
            return HttpClient::request('POST', 'https://api.groq.com/openai/v1/chat/completions', $headers, json_encode($payload), (int) config('integrations.groq.timeout'));
        };
        $res = $request($model);
        if (in_array($res['status'], [400, 404, 422], true) && in_array($model, ['llama-3.3-70b-versatile', 'llama-3.1-8b-instant'], true)) {
            $model = 'openai/gpt-oss-120b';
            $res = $request($model);
        }
        if ($res['status'] === 429) {
            throw new RuntimeException('rate_limited');
        }
        if ($res['status'] !== 200 || empty($res['json']['choices'][0]['message']['content'])) {
            throw new RuntimeException('provider_error:' . $res['status']);
        }
        return [
            'content' => (string) $res['json']['choices'][0]['message']['content'],
            'input_tokens' => (int) ($res['json']['usage']['prompt_tokens'] ?? 0),
            'output_tokens' => (int) ($res['json']['usage']['completion_tokens'] ?? 0),
            'model' => (string) ($res['json']['model'] ?? $model),
        ];
    }
}
