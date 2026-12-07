<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;

final class FormSubmissionController extends Controller
{
    public function index(Request $r): Response
    {
        $rows = db()->all('SELECT s.*, p.title AS page_title, p.slug AS page_slug FROM form_submissions s JOIN pages p ON p.id = s.page_id ORDER BY s.created_at DESC, s.id DESC LIMIT 200');
        foreach ($rows as &$row) {
            $row['fields'] = json_decode((string) $row['fields_json'], true) ?: [];
        }
        unset($row);
        page_title('Form submissions');
        return $this->view('admin/form-submissions', ['submissions' => $rows], 'admin');
    }

    public function read(Request $r, string $id): Response
    {
        $submissionId = filter_var($id, FILTER_VALIDATE_INT);
        if (!$submissionId || !db()->value('SELECT 1 FROM form_submissions WHERE id = ?', [$submissionId])) $this->notFound();
        db()->execute('UPDATE form_submissions SET read_at = ? WHERE id = ?', [\App\Support\Clock::nowUtc(), $submissionId]);
        flash('success', 'Submission marked as read.');
        return $this->redirect('/admin/form-submissions');
    }

    public function delete(Request $r, string $id): Response
    {
        $submissionId = filter_var($id, FILTER_VALIDATE_INT);
        if (!$submissionId) $this->notFound();
        db()->execute('DELETE FROM form_submissions WHERE id = ?', [$submissionId]);
        flash('success', 'Submission deleted.');
        return $this->redirect('/admin/form-submissions');
    }
}
