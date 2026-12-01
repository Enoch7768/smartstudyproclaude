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
        $res = HttpClient::request('POST', 'https://api.groq.com/openai/v1/chat/completions', [
            'Authorization' => 'Bearer ' . config('integrations.groq.api_key'),
            'Content-Type' => 'application/json',
        ], json_encode([
            'model' => config('integrations.groq.model'),
            'messages' => $messages,
            'temperature' => 0.3,
            'max_tokens' => (int) config('integrations.groq.max_output_tokens'),
        ]), (int) config('integrations.groq.timeout'));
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
            'model' => (string) ($res['json']['model'] ?? config('integrations.groq.model')),
        ];
    }
}
