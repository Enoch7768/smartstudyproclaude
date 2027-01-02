<?php

declare(strict_types=1);

namespace App\Controllers\Student;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\AiService;
use App\Services\AiMemoryService;
use App\Services\LearningService;
use RuntimeException;

final class AiController extends Controller
{
    public function index(Request $r, ?string $conversation = null): Response
    {
        $u = $this->user();
        $ai = new AiService();
        $current = $conversation ? $ai->conversation($conversation, (int) $u['id']) : null;
        if ($conversation && !$current) {
            $this->notFound();
        }
        page_title('AI companion');
        \App\Core\View::set('scripts', ['js/ai.js']);
        return $this->view('student/ai', [
            'available' => $ai->available(), 'conversations' => $ai->conversations((int) $u['id']), 'current' => $current,
            'messages' => $current ? $ai->messages((int) $current['id']) : [], 'courses' => (new LearningService())->enrollments((int) $u['id']),
            'courseId' => (int) $r->query('course', $current['course_id'] ?? 0),
            'lessonId' => max(0, (int) $r->query('lesson', 0)), 'prompt' => (string) $r->query('prompt', ''),
            'aiSettings' => (new AiMemoryService())->settings((int) $u['id']), 'aiMemories' => (new AiMemoryService())->memories((int) $u['id']),
        ], 'student');
    }

    public function show(Request $r, string $conversation): Response
    {
        return $this->index($r, $conversation);
    }

    public function delete(Request $r, string $conversation): Response
    {
        if (!(new AiService())->deleteConversation($conversation, (int) $this->user()['id'])) {
            $this->notFound();
        }
        flash('success', 'Conversation deleted.');
        return $this->redirect('/dashboard/ai');
    }

    public function clear(Request $r): Response
    {
        $count = (new AiService())->deleteAllConversations((int) $this->user()['id']);
        flash('success', $count === 1 ? 'Conversation history cleared.' : $count . ' conversations deleted.');
        return $this->redirect('/dashboard/ai');
    }

    public function message(Request $r): Response
    {
        if (function_exists('set_time_limit')) { @set_time_limit(75); }
        $data = $r->isJson() || (!$r->post && $r->expectsJson()) ? $r->json() : $r->post;
        try {
            $res = (new AiService())->ask(
                (int) $this->user()['id'],
                (string) ($data['message'] ?? ''),
                !empty($data['conversation']) ? (string) $data['conversation'] : null,
                !empty($data['course_id']) ? (int) $data['course_id'] : null,
                !empty($data['lesson_id']) ? (int) $data['lesson_id'] : null
            );
        } catch (RuntimeException $e) {
            $message = $e->getMessage();
            $status = match (true) {
                str_contains($message, 'not switched on'), str_contains($message, 'could not answer') => 503,
                str_contains($message, 'asking quickly'), str_contains($message, 'usage limit') => 429,
                str_contains($message, 'Conversation not found') => 404,
                str_starts_with($message, 'Type a question') || str_starts_with($message, 'Please keep your question') => 422,
                default => 500,
            };
            if ($status === 500) {
                \App\Core\Logger::warning('ai.controller', 'Unexpected AI request failure', ['exception' => get_class($e)]);
                $message = 'The AI companion encountered an internal error. Please try again.';
            }
            return $this->json(['success' => false, 'error' => ['message' => $message]], $status);
        }
        return $this->json(['success' => true] + $res);
    }
}
