<?php

declare(strict_types=1);

namespace App\Controllers\Student;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\AiMemoryService;
use RuntimeException;

final class AiPrivacyController extends Controller
{
    public function update(Request $r): Response
    {
        $userId = (int) $this->user()['id'];
        (new AiMemoryService())->updateSettings(
            $userId,
            $r->post('personalization_enabled') === '1',
            $r->post('memory_enabled') === '1'
        );
        flash('success', 'AI privacy settings saved.');
        return $this->redirect('/dashboard/ai');
    }

    public function save(Request $r): Response
    {
        try {
            (new AiMemoryService())->save(
                (int) $this->user()['id'],
                (string) $r->post('memory_type', ''),
                (string) $r->post('memory_text', '')
            );
            flash('success', 'Learning memory saved. You can edit or delete it at any time.');
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
        }
        return $this->redirect('/dashboard/ai');
    }

    public function edit(Request $r, string $id): Response
    {
        try {
            (new AiMemoryService())->update(
                (int) $this->user()['id'],
                (int) $id,
                (string) $r->post('memory_type', ''),
                (string) $r->post('memory_text', '')
            );
            flash('success', 'Learning memory updated.');
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
        }
        return $this->redirect('/dashboard/ai');
    }

    public function delete(Request $r, string $id): Response
    {
        (new AiMemoryService())->delete((int) $this->user()['id'], (int) $id);
        flash('success', 'Memory deleted.');
        return $this->redirect('/dashboard/ai');
    }

    public function clear(Request $r): Response
    {
        (new AiMemoryService())->clear((int) $this->user()['id']);
        flash('success', 'All saved AI memories deleted.');
        return $this->redirect('/dashboard/ai');
    }
}
