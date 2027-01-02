<?php

declare(strict_types=1);

use App\Integrations\AI\GroqClient;
use App\Services\AiService;

T::group('AI provider fallback and student request limits');
T::fresh(['GROQ_API_KEY' => 'test-key', 'GROQ_MODEL' => 'retired-provider-model']);

$fallbackClient = new class extends GroqClient {
    public array $models = [];

    public function configured(): bool
    {
        return true;
    }

    protected function sendRequest(array $headers, array $payload, int $timeout): array
    {
        $this->models[] = $payload['model'];
        if (count($this->models) === 1) {
            return ['status' => 422, 'json' => ['error' => ['message' => 'Model unavailable']]];
        }
        return ['status' => 200, 'json' => [
            'model' => $payload['model'],
            'choices' => [['message' => ['content' => 'A clear, helpful answer.']]],
            'usage' => ['prompt_tokens' => 18, 'completion_tokens' => 9],
        ]];
    }
};
$providerReply = $fallbackClient->chat([['role' => 'user', 'content' => 'Explain fractions']]);
T::eq($fallbackClient->models, ['retired-provider-model', 'openai/gpt-oss-120b'], 'Unsupported configured models retry once with the supported fallback');
T::eq($providerReply['content'], 'A clear, helpful answer.', 'Fallback response is returned');
T::eq($providerReply['model'], 'openai/gpt-oss-120b', 'Actual fallback model is recorded');

T::fresh(['GROQ_API_KEY' => 'test-key', 'GROQ_MODEL' => 'openai/gpt-oss-120b']);
$noLoopClient = new class extends GroqClient {
    public int $calls = 0;

    public function configured(): bool
    {
        return true;
    }

    protected function sendRequest(array $headers, array $payload, int $timeout): array
    {
        $this->calls++;
        return ['status' => 422, 'json' => ['error' => ['message' => 'Invalid request: parameter mismatch']]];
    }
};
$providerFailed = false;
$providerDiagnostic = '';
try {
    $noLoopClient->chat([['role' => 'user', 'content' => 'Explain fractions']]);
} catch (RuntimeException $e) {
    $providerFailed = str_starts_with($e->getMessage(), 'provider_error:');
    $providerDiagnostic = $e->getMessage();
}
T::ok($providerFailed, 'A rejected fallback returns a controlled provider error');
T::eq($noLoopClient->calls, 1, 'Fallback model is never retried recursively');
T::contains($providerDiagnostic, 'Invalid request: parameter mismatch', 'Provider validation detail is retained for internal diagnostics');

T::group('AI student quota remains request-rate based, not token based');
T::fresh();
$studentId = make_user('ai-rate-limit@example.com');
$rateClient = new class extends GroqClient {
    public function configured(): bool
    {
        return true;
    }

    public function chat(array $messages): array
    {
        return ['content' => str_repeat('Useful explanation. ', 80), 'input_tokens' => 120, 'output_tokens' => 900, 'model' => 'test-model'];
    }
};
$service = new AiService($rateClient);
$accepted = 0;
for ($i = 1; $i <= 6; $i++) {
    $service->ask($studentId, 'Explain topic ' . $i, null, null);
    $accepted++;
}
T::eq($accepted, 6, 'A student can use the configured six requests in one minute');
T::eq((int) db()->value("SELECT COUNT(*) FROM ai_usage WHERE user_id = ? AND status = 'ok'", [$studentId]), 6, 'Successful requests are recorded for provider usage tracking');
$limited = false;
try {
    $service->ask($studentId, 'Explain one more topic', null, null);
} catch (RuntimeException $e) {
    $limited = str_contains($e->getMessage(), 'asking quickly');
}
T::ok($limited, 'The next request is blocked by the per-minute request limit');
T::eq((int) db()->value("SELECT COUNT(*) FROM ai_usage WHERE user_id = ?", [$studentId]), 6, 'Rate-limited requests do not consume provider usage reservations');


T::group('AI conversation privacy and ownership');
T::fresh();
$conversationOwner = make_user('ai-delete-owner@example.com');
$otherOwner = make_user('ai-delete-other@example.com');
$now = \App\Support\Clock::nowUtc();
$ownedPublicId = \App\Support\Str::publicId();
$otherPublicId = \App\Support\Str::publicId();
$ownedConversationId = db()->insert('ai_conversations', [
    'public_id' => $ownedPublicId, 'user_id' => $conversationOwner, 'title' => 'Private study chat',
    'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
]);
$otherConversationId = db()->insert('ai_conversations', [
    'public_id' => $otherPublicId, 'user_id' => $otherOwner, 'title' => 'Another student chat',
    'status' => 'active', 'created_at' => $now, 'updated_at' => $now,
]);
db()->insert('ai_messages', ['conversation_id' => $ownedConversationId, 'role' => 'user', 'content' => 'Private question', 'created_at' => $now]);
db()->insert('ai_messages', ['conversation_id' => $otherConversationId, 'role' => 'user', 'content' => 'Other private question', 'created_at' => $now]);
$aiPrivacy = new AiService();
T::eq($aiPrivacy->deleteConversation($ownedPublicId, $otherOwner), false, 'A different student cannot delete another user conversation');
T::eq($aiPrivacy->deleteConversation($ownedPublicId, $conversationOwner), true, 'A student can delete their own conversation');
T::eq((int) db()->value('SELECT COUNT(*) FROM ai_messages WHERE conversation_id = ?', [$ownedConversationId]), 0, 'Deleting a conversation also deletes its messages');
T::eq((int) db()->value('SELECT COUNT(*) FROM ai_conversations WHERE public_id = ?', [$otherPublicId]), 1, 'Deleting one conversation does not affect another student');


T::group('AI usage reservation recovery follows the application clock');
T::fresh();
$recoveryUser = make_user('ai-reservation-recovery@example.com');
\App\Support\Clock::$fixed = '2026-12-11 12:00:00';
$staleReservation = db()->insert('ai_usage', [
    'user_id' => $recoveryUser, 'provider' => 'groq', 'model' => 'test-model', 'status' => 'reserved',
    'input_tokens' => 0, 'output_tokens' => 0, 'usage_date' => date('Y-m-d'),
    'created_at' => \App\Support\Clock::plusMinutes(-16),
]);
$recoveryClient = new class extends GroqClient {
    public function configured(): bool { return true; }
    public function chat(array $messages): array {
        return ['content' => 'Recovered successfully.', 'input_tokens' => 10, 'output_tokens' => 5, 'model' => 'test-model'];
    }
};
(new AiService($recoveryClient))->ask($recoveryUser, 'Continue my lesson', null, null);
T::eq(db()->value('SELECT status FROM ai_usage WHERE id = ?', [$staleReservation]), 'error', 'Expired in-flight usage reservations are closed using the application clock');
\App\Support\Clock::$fixed = null;


T::group('AI JSON message endpoint validation');
T::fresh(['GROQ_API_KEY' => 'test-key']);
$jsonUser = make_user('ai-json-endpoint@example.com');
$jsonClient = new Client();
$jsonClient->login('ai-json-endpoint@example.com');
$csrf = $jsonClient->csrf();
App\Core\Kernel::build(['session' => ['driver' => 'array', 'store' => &$jsonClient->store]]);
$jsonRequest = new App\Core\Request(
    'POST',
    '/dashboard/ai/message',
    [],
    [],
    [],
    [
        'REMOTE_ADDR' => $jsonClient->ip,
        'REQUEST_METHOD' => 'POST',
        'CONTENT_TYPE' => 'application/json; charset=UTF-8',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_CSRF_TOKEN' => $csrf,
    ],
    [],
    json_encode(['message' => str_repeat('x', 2001)], JSON_THROW_ON_ERROR)
);
$jsonResponse = App\Core\Kernel::handle($jsonRequest);
T::eq($jsonResponse->status, 422, 'JSON AI requests reach the message validator with their decoded payload');
T::contains($jsonResponse->body, 'under 2000 characters', 'JSON validation returns the correct message instead of treating the request as empty');


T::group('AI conversation history is bounded');
T::fresh();
$historyUser = make_user('ai-history-bound@example.com');
$historyNow = \App\Support\Clock::nowUtc();
$historyConversation = db()->insert('ai_conversations', [
    'public_id' => bin2hex(random_bytes(16)), 'user_id' => $historyUser, 'title' => 'Long conversation',
    'status' => 'active', 'created_at' => $historyNow, 'updated_at' => $historyNow,
]);
for ($i = 1; $i <= 120; $i++) {
    db()->insert('ai_messages', [
        'conversation_id' => $historyConversation, 'role' => $i % 2 === 0 ? 'assistant' : 'user',
        'content' => 'message-' . $i, 'created_at' => $historyNow,
    ]);
}
$historyService = new AiService();
$visibleHistory = $historyService->messages($historyConversation);
T::eq(count($visibleHistory), 100, 'Conversation screen reads at most the latest 100 messages');
T::eq($visibleHistory[0]['content'], 'message-21', 'Bounded screen history preserves chronological order');
T::eq($visibleHistory[99]['content'], 'message-120', 'Bounded screen history includes the newest message');
$promptHistory = $historyService->messages($historyConversation, 8);
T::eq(count($promptHistory), 8, 'AI prompt history can be limited to eight messages');
T::eq($promptHistory[0]['content'], 'message-113', 'Prompt history starts with the eight most recent messages');
T::eq($promptHistory[7]['content'], 'message-120', 'Prompt history ends with the latest message');


T::group('AI course retrieval relevance and course boundaries');
T::fresh();
$retrievalUser = make_user('ai-retrieval@example.com');
$algebraCourse = make_course('Algebra Foundations', 'app', 0, 'UGX', 'published', 1);
$biologyCourse = make_course('Biology Foundations', 'app', 0, 'UGX', 'published', 1);
$enrol = new App\Services\FulfilmentService();
db()->transaction(fn ($db) => $enrol->enrol($db, $retrievalUser, $algebraCourse, null, 'Algebra'));
db()->transaction(fn ($db) => $enrol->enrol($db, $retrievalUser, $biologyCourse, null, 'Biology'));
db()->run("UPDATE lessons SET title = 'Quadratic equations', content = 'A quadratic equation contains a squared variable and can be solved by factoring.' WHERE section_id IN (SELECT id FROM course_sections WHERE course_id = ?)", [$algebraCourse]);
db()->run("UPDATE lessons SET title = 'Cellular respiration', content = 'Cells release energy from glucose through cellular respiration.' WHERE section_id IN (SELECT id FROM course_sections WHERE course_id = ?)", [$biologyCourse]);
$retrieval = new AiService();
$algebraSources = $retrieval->retrieve($retrievalUser, 'Explain quadratic equations', $algebraCourse);
T::eq(count($algebraSources), 1, 'Course-specific retrieval returns only matching published lessons from that course');
T::eq($algebraSources[0]['course_title'], 'Algebra Foundations', 'Course-specific retrieval preserves the selected course boundary');
$biologySources = $retrieval->retrieve($retrievalUser, 'Explain quadratic equations', $biologyCourse);
T::eq(count($biologySources), 0, 'A course-specific query does not pull a different enrolled course lesson');
$stopWordSources = $retrieval->retrieve($retrievalUser, 'what is and how to', null);
T::eq(count($stopWordSources), 0, 'Stop-word-only questions do not retrieve unrelated lesson content');
$blockedSources = $retrieval->retrieve($retrievalUser, 'quadratic equations', 0);
T::eq(count($blockedSources), 0, 'A revoked course context cannot broaden into other enrolled courses');


T::group('AI reply persistence failure recovery');
T::fresh();
$persistUser = make_user('ai-persist-failure@example.com');
$persistClient = new class extends GroqClient {
    public function configured(): bool { return true; }
    public function chat(array $messages): array {
        return ['content' => 'Provider reply that cannot be saved.', 'input_tokens' => 17, 'output_tokens' => 9, 'model' => 'test-model'];
    }
};
db()->run("CREATE TRIGGER fail_ai_message_insert BEFORE INSERT ON ai_messages BEGIN SELECT RAISE(ABORT, 'simulated storage failure'); END");
$persistError = '';
try {
    (new AiService($persistClient))->ask($persistUser, 'Explain a topic', null, null);
} catch (RuntimeException $e) {
    $persistError = $e->getMessage();
}
T::contains($persistError, 'could not save this reply', 'A persistence failure returns a controlled student-facing message');
$failedUsage = db()->one('SELECT status, input_tokens, output_tokens FROM ai_usage WHERE user_id = ?', [$persistUser]);
T::eq($failedUsage['status'], 'error', 'A successful provider call with failed persistence does not leave a reserved usage row');
T::eq((int) $failedUsage['input_tokens'], 17, 'Provider input usage is retained when reply persistence fails');
T::eq((int) $failedUsage['output_tokens'], 9, 'Provider output usage is retained when reply persistence fails');
T::eq((int) db()->value('SELECT COUNT(*) FROM ai_conversations WHERE user_id = ?', [$persistUser]), 0, 'A failed first message does not leave an empty conversation behind');


T::group('AI invalid course selection cannot reuse conversation course context');
T::fresh();
$scopeUser = make_user('ai-course-scope@example.com');
$scopeCourse = make_course('Scoped Course', 'app', 0, 'UGX', 'published', 1);
$scopeFulfilment = new \App\Services\FulfilmentService();
db()->transaction(fn ($db) => $scopeFulfilment->enrol($db, $scopeUser, $scopeCourse, null, 'Scoped course'));
$scopePublicId = bin2hex(random_bytes(16));
$scopeNow = date('Y-m-d H:i:s');
db()->insert('ai_conversations', [
    'public_id' => $scopePublicId, 'user_id' => $scopeUser, 'course_id' => $scopeCourse,
    'title' => 'Scoped conversation', 'status' => 'active', 'created_at' => $scopeNow, 'updated_at' => $scopeNow,
]);
$scopeClient = new class extends GroqClient {
    public array $seenMessages = [];
    public function configured(): bool { return true; }
    public function chat(array $messages): array {
        $this->seenMessages = $messages;
        return ['content' => 'General explanation.', 'input_tokens' => 12, 'output_tokens' => 6, 'model' => 'test-model'];
    }
};
(new AiService($scopeClient))->ask($scopeUser, 'Explain the topic', $scopePublicId, 999999);
T::ok(!str_contains($scopeClient->seenMessages[0]['content'], '[Source 1: Scoped Course >'), 'An invalid explicit course selection cannot silently fall back to a conversation course context');


T::group('AI conversation history bulk deletion remains owner-scoped');
T::fresh();
$clearOwner = make_user('ai-clear-owner@example.com');
$clearOther = make_user('ai-clear-other@example.com');
$clearNow = date('Y-m-d H:i:s');
$clearOwned = db()->insert('ai_conversations', [
    'public_id' => bin2hex(random_bytes(16)), 'user_id' => $clearOwner, 'title' => 'My chat',
    'status' => 'active', 'created_at' => $clearNow, 'updated_at' => $clearNow,
]);
$clearOtherId = db()->insert('ai_conversations', [
    'public_id' => bin2hex(random_bytes(16)), 'user_id' => $clearOther, 'title' => 'Other chat',
    'status' => 'active', 'created_at' => $clearNow, 'updated_at' => $clearNow,
]);
db()->insert('ai_messages', ['conversation_id' => $clearOwned, 'role' => 'user', 'content' => 'Delete me', 'created_at' => $clearNow]);
db()->insert('ai_usage', [
    'user_id' => $clearOwner, 'conversation_id' => $clearOwned, 'provider' => 'groq', 'model' => 'test-model',
    'status' => 'ok', 'input_tokens' => 4, 'output_tokens' => 2, 'usage_date' => date('Y-m-d'), 'created_at' => $clearNow,
]);
$clearCount = (new AiService())->deleteAllConversations($clearOwner);
T::eq($clearCount, 1, 'Bulk deletion reports only the signed-in student conversation count');
T::eq((int) db()->value('SELECT COUNT(*) FROM ai_messages WHERE conversation_id = ?', [$clearOwned]), 0, 'Bulk deletion cascades to the student messages');
T::eq(db()->value('SELECT conversation_id FROM ai_usage WHERE user_id = ?', [$clearOwner]), null, 'Usage accounting is retained without the deleted conversation link');
T::eq((int) db()->value('SELECT COUNT(*) FROM ai_conversations WHERE id = ?', [$clearOtherId]), 1, 'Bulk deletion cannot remove another student conversation');


T::group('AI Markdown renderer preserves structured answers safely');
$markdownRenderer = file_get_contents(dirname(__DIR__, 2) . '/public/assets/js/markdown-renderer.js');
T::ok(is_string($markdownRenderer) && $markdownRenderer !== '', 'Shared AI Markdown renderer is present');
T::contains($markdownRenderer, 'ssp-ai-table-wrap', 'AI Markdown renderer supports responsive tables');
T::contains($markdownRenderer, '<thead>', 'AI Markdown renderer creates semantic table headers');
T::contains($markdownRenderer, '<pre><code', 'AI Markdown renderer supports fenced code blocks');
T::contains($markdownRenderer, 'function esc', 'AI Markdown renderer escapes untrusted HTML');
T::contains(file_get_contents(dirname(__DIR__, 2) . '/public/assets/js/ai.js'), 'window.SSPMarkdown.render', 'Main AI chat uses the shared Markdown renderer');
T::contains(file_get_contents(dirname(__DIR__, 2) . '/public/assets/js/lesson-ai.js'), 'window.SSPMarkdown.render', 'Lesson tutor uses the shared Markdown renderer');
