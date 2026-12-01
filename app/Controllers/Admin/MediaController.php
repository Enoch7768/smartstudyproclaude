<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuditService;
use App\Services\MediaService;
use RuntimeException;

final class MediaController extends Controller
{
    public function index(Request $r): Response
    {
        $cat = (string) $r->query('category', '');
        $rows = db()->all('SELECT m.*, u.name AS uploader FROM media_files m LEFT JOIN users u ON u.id = m.uploaded_by' . (in_array($cat, ['images', 'documents', 'videos', 'audio'], true) ? ' WHERE m.media_category = ?' : '') . ' ORDER BY m.id DESC LIMIT 200', in_array($cat, ['images', 'documents', 'videos', 'audio'], true) ? [$cat] : []);
        $svc = new MediaService();
        foreach ($rows as &$row) {
            $row['in_use'] = $svc->inUse((int) $row['id']);
        }
        page_title('Media library');
        return $this->view('admin/media', ['rows' => $rows, 'category' => $cat], 'admin');
    }

    public function upload(Request $r): Response
    {
        $file = $r->file('file');
        $vis = $r->post('visibility') === 'private' ? 'private' : 'public';
        if (!$file) {
            flash('error', 'Choose a file to upload.');
            return $this->redirect('/admin/media');
        }
        try {
            $m = (new MediaService())->fromUpload($file, $vis, (int) auth()->id(), trim((string) $r->post('alt_text')) ?: null);
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
            return $this->redirect('/admin/media');
        }
        AuditService::admin('media.upload', 'media', (int) $m['id'], null, ['name' => $m['original_name'], 'visibility' => $vis]);
        flash('success', 'Uploaded ' . $m['original_name'] . '.');
        return $this->redirect('/admin/media');
    }

    public function delete(Request $r, string $id): Response
    {
        $svc = new MediaService();
        if ($svc->inUse((int) $id)) {
            flash('error', 'This file is in use by a course, product, lesson or page. Remove it there first.');
            return $this->redirect('/admin/media');
        }
        $svc->delete((int) $id);
        AuditService::admin('media.delete', 'media', (int) $id);
        flash('success', 'File deleted.');
        return $this->redirect('/admin/media');
    }
}
