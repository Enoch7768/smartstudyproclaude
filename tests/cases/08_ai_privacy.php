<?php

declare(strict_types=1);

use App\Services\AiMemoryService;

T::group('AI privacy and learning memory');
T::fresh();

$first = make_user('ai-memory-one@example.com');
$second = make_user('ai-memory-two@example.com');
$memory = new AiMemoryService();

T::eq((int) $memory->settings($first)['personalization_enabled'], 0, 'Personalization is off by default');
T::eq((int) $memory->settings($first)['memory_enabled'], 0, 'Long-term memory is off by default');
T::eq($memory->promptContext($first), '', 'No learning profile is shared without consent');

$memory->save($first, 'learning_preference', 'Explain concepts with practical examples');
T::eq($memory->promptContext($first), '', 'Saved memories are not used until memory consent is enabled');
$memory->updateSettings($first, false, true);
T::contains($memory->promptContext($first), 'practical examples', 'Only the opted-in user memory enters AI context');
T::eq($memory->promptContext($second), '', 'A different user cannot read another user memory');

$memory->save($second, 'current_focus', 'Learning basic algebra');
T::lacks($memory->promptContext($first), 'basic algebra', 'User context remains isolated');
$memory->delete($first, (int) $memory->memories($first)[0]['id']);
T::eq(count($memory->memories($first)), 0, 'A user can delete an individual memory');

$memory->updateSettings($first, true, true);
$courseId = make_course('AI Context Expiry Course', 'app', 0, 'UGX', 'published', 0);
(new App\Services\FulfilmentService())->enrol(db(), $first, $courseId, null, 'AI Context Expiry Course');
T::contains($memory->promptContext($first), 'AI Context Expiry Course', 'Personalized AI context includes a currently valid enrollment');
db()->run('UPDATE enrollments SET expires_at = ? WHERE user_id = ? AND course_id = ?', [App\Support\Clock::plusMinutes(-1), $first, $courseId]);
T::lacks($memory->promptContext($first), 'AI Context Expiry Course', 'Expired enrollments are excluded from personalized AI context');
$memory->updateSettings($first, false, true);

$memory->save($first, 'learning_goal', 'Finish the introductory course');
$memory->clear($first);
T::eq(count($memory->memories($first)), 0, 'A user can clear all saved memories');
T::eq(count($memory->memories($second)), 1, 'Clearing memory does not affect another user');

$invalid = false;
try {
    $memory->save($first, 'health_profile', 'Sensitive profile data');
} catch (RuntimeException) {
    $invalid = true;
}
T::ok($invalid, 'Only approved learning memory categories can be saved');

$memory->save($first, 'learning_preference', 'Use diagrams when explaining systems');
$memory->update($first, (int) $memory->memories($first)[0]['id'], 'learning_goal', 'Complete the web development course');
T::contains($memory->memories($first)[0]['memory_text'], 'web development', 'A user can update their own saved memory');
T::eq($memory->memories($second)[0]['memory_text'], 'Learning basic algebra', 'Updating memory does not affect another user');

T::group('AI companion: message flow persists conversations and usage');
T::fresh();
$aiUser = make_user('ai-flow@example.com', 'AI Flow Student');
$fakeGroq = new class extends App\Integrations\AI\GroqClient {
    public function configured(): bool { return true; }
    public function chat(array $messages): array {
        return ['content' => 'A focused test reply.', 'input_tokens' => 24, 'output_tokens' => 12, 'model' => 'test-model'];
    }
};
$aiResult = (new App\Services\AiService($fakeGroq))->ask($aiUser, 'Explain photosynthesis', null, null);
T::eq($aiResult['reply'], 'A focused test reply.', 'AI message flow returns the provider response');
T::ok((bool) db()->value('SELECT 1 FROM ai_conversations WHERE public_id = ? AND user_id = ?', [$aiResult['conversation'], $aiUser]), 'AI message flow creates a user-owned conversation');
T::eq((int) db()->value('SELECT COUNT(*) FROM ai_messages WHERE conversation_id = (SELECT id FROM ai_conversations WHERE public_id = ?)', [$aiResult['conversation']]), 2, 'AI message flow stores both sides of the exchange');
T::eq((int) db()->value("SELECT COUNT(*) FROM ai_usage WHERE user_id = ? AND status = 'ok'", [$aiUser]), 1, 'AI message flow finalizes its usage reservation');
