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
        $query = trim(mb_substr((string) $r->query('q', ''), 0, 80));
        $where = [];
        $params = [];
        if (in_array($cat, ['images', 'documents', 'videos', 'audio'], true)) {
            $where[] = 'm.media_category = ?';
            $params[] = $cat;
        }
        if ($query !== '') {
            $where[] = '(m.original_name LIKE ? OR COALESCE(m.alt_text, \'\') LIKE ?)';
            $needle = '%' . str_replace(['%', '_'], '', $query) . '%';
            $params[] = $needle;
            $params[] = $needle;
        }
        $sql = 'SELECT m.*, u.name AS uploader FROM media_files m LEFT JOIN users u ON u.id = m.uploaded_by' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY m.id DESC LIMIT 200';
        $rows = db()->all($sql, $params);
        $svc = new MediaService();
        foreach ($rows as &$row) {
            $row['in_use'] = $svc->inUse((int) $row['id']);
        }
        page_title('Media library');
        return $this->view('admin/media', ['rows' => $rows, 'category' => $cat, 'query' => $query], 'admin');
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

    public function replace(Request $r, string $id): Response
    {
        $file = $r->file('file');
        if (!$file) {
            flash('error', 'Choose a replacement file.');
            return $this->redirect('/admin/media');
        }
        try {
            $media = (new MediaService())->replaceUpload((int) $id, $file, auth()->id());
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
            return $this->redirect('/admin/media');
        }
        AuditService::admin('media.replace', 'media', (int) $id, null, ['name' => $media['original_name'], 'visibility' => $media['visibility']]);
        flash('success', 'File replaced. Existing page and product references remain connected.');
        return $this->redirect('/admin/media?category=' . rawurlencode($media['media_category']));
    }

    public function updateAltText(Request $r, string $id): Response
    {
        $media = (new MediaService())->find((int) $id);
        if (!$media) {
            $this->notFound();
        }
        $alt = trim((string) $r->post('alt_text', ''));
        if (mb_strlen($alt) > 160) {
            flash('error', 'Image descriptions must be 160 characters or fewer.');
            return $this->redirect('/admin/media?category=images');
        }
        (new MediaService())->updateAltText((int) $id, $alt);
        AuditService::admin('media.alt_text', 'media', (int) $id);
        flash('success', 'Image description saved.');
        return $this->redirect('/admin/media?category=images');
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
