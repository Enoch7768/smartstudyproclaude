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
        $sort = (string) $r->query('sort', 'newest');
        $sortSql = match ($sort) {
            'oldest' => 'm.id ASC',
            'name' => 'm.original_name COLLATE NOCASE ASC, m.id DESC',
            'largest' => 'm.size_bytes DESC, m.id DESC',
            default => 'm.id DESC',
        };
        if (!in_array($sort, ['newest', 'oldest', 'name', 'largest'], true)) $sort = 'newest';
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
        $clause = $where ? ' WHERE ' . implode(' AND ', $where) : '';
        $total = (int) db()->value('SELECT COUNT(*) FROM media_files m' . $clause, $params);
        $perPage = 40;
        $pages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($pages, (int) $r->query('page', 1)));
        $offset = ($page - 1) * $perPage;
        $sql = 'SELECT m.*, u.name AS uploader FROM media_files m LEFT JOIN users u ON u.id = m.uploaded_by' . $clause . ' ORDER BY ' . $sortSql . ' LIMIT ? OFFSET ?';
        $rows = db()->all($sql, array_merge($params, [$perPage, $offset]));
        $svc = new MediaService();
        foreach ($rows as &$row) {
            $row['in_use'] = $svc->inUse((int) $row['id']);
        }
        page_title('Media library');
        $totals = db()->all('SELECT media_category AS category, COUNT(*) AS files, SUM(size_bytes) AS bytes FROM media_files GROUP BY media_category');
        return $this->view('admin/media', ['totals' => $totals, 'rows' => $rows, 'category' => $cat, 'query' => $query, 'sort' => $sort, 'page' => $page, 'pages' => $pages, 'total' => $total], 'admin');
    }

    public function preview(Request $r, string $id): Response
    {
        $service = new MediaService();
        $media = $service->find((int) $id);
        if (!$media) {
            $this->notFound();
        }
        page_title($media['original_name']);
        \App\Core\View::set('scripts', ['js/media-viewer.js']);
        return $this->view('admin/media-view', ['m' => $media, 'usage' => $service->usage((int) $id)], 'admin');
    }

    public function file(Request $r, string $id): Response
    {
        $service = new MediaService();
        $media = $service->find((int) $id);
        if (!$media || !MediaService::allowsFetch($r, $media)) {
            $this->notFound();
        }
        try {
            $path = $service->path($media);
        } catch (RuntimeException) {
            $this->notFound();
        }
        $response = Response::file($path, $media['original_name'], $media['mime_type'], true, $r);
        $response->headers['Cache-Control'] = 'private, no-store';
        $response->headers['Cross-Origin-Resource-Policy'] = 'same-origin';
        return $response;
    }

    public function rename(Request $r, string $id): Response
    {
        try {
            (new MediaService())->rename((int) $id, (string) $r->post('name', ''));
            AuditService::admin('media.rename', 'media', (int) $id);
            flash('success', 'File renamed.');
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
        }
        return $this->redirect('/admin/media/' . (int) $id . '/view');
    }

    public function bulkDelete(Request $r): Response
    {
        $service = new MediaService();
        $deleted = 0;
        $kept = 0;
        foreach (array_slice((array) $r->post('ids', []), 0, 40) as $id) {
            if ($service->inUse((int) $id)) {
                $kept++;
                continue;
            }
            $service->delete((int) $id);
            AuditService::admin('media.delete', 'media', (int) $id);
            $deleted++;
        }
        flash('success', 'Deleted ' . $deleted . ' file(s).' . ($kept ? ' Kept ' . $kept . ' still in use.' : ''));
        return $this->redirect('/admin/media');
    }

    public function searchImages(Request $r): Response
    {
        $query = trim(mb_substr((string) $r->query('q', ''), 0, 80));
        $offset = max(0, min(100000, (int) $r->query('offset', 0)));
        $limit = 60;
        $category = (string) $r->query('category', 'images');
        $visibility = (string) $r->query('visibility', 'public');
        if (!in_array($category, ['all', 'images', 'documents', 'videos', 'audio'], true)) $category = 'images';
        if (!in_array($visibility, ['public', 'private'], true)) $visibility = 'public';
        $where = ['visibility = ?'];
        $params = [$visibility];
        if ($category !== 'all') {
            $where[] = 'media_category = ?';
            $params[] = $category;
        }
        if ($query !== '') {
            $where[] = "(original_name LIKE ? OR COALESCE(alt_text, '') LIKE ?)";
            $needle = '%' . str_replace(['%', '_'], '', $query) . '%';
            $params[] = $needle;
            $params[] = $needle;
        }
        $clause = ' WHERE ' . implode(' AND ', $where);
        $total = (int) db()->value('SELECT COUNT(*) FROM media_files' . $clause, $params);
        $items = db()->all('SELECT id, public_id, original_name, alt_text, media_category, visibility, size_bytes FROM media_files' . $clause . ' ORDER BY id DESC LIMIT ? OFFSET ?', array_merge($params, [$limit, $offset]));
        return Response::json(['items' => $items, 'total' => $total, 'next_offset' => count($items) === $limit ? $offset + $limit : null]);
    }

    public function upload(Request $r): Response
    {
        $files = $r->fileList('files');
        if (!$files) {
            $single = $r->file('file');
            if ($single) $files = [$single];
        }
        $async = str_contains((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''), 'XMLHttpRequest') || str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');
        if (!$files) {
            if ($async) return Response::json(['ok' => false, 'message' => 'Choose a file to upload.'], 422);
            flash('error', 'Choose one or more files to upload.');
            return $this->redirect('/admin/media');
        }
        if (count($files) > 20) {
            if ($async) return Response::json(['ok' => false, 'message' => 'Upload up to 20 files at a time.'], 422);
            flash('error', 'Upload up to 20 files at a time.');
            return $this->redirect('/admin/media');
        }
        $service = new MediaService();
        $uploaded = 0;
        $errors = [];
        foreach ($files as $file) {
            try {
                $extension = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
                $category = config('storage.categories')[$extension] ?? '';
                // Only image assets uploaded to the general Media Library are
                // eligible for public website presentation. Every other format
                // is private by default and must pass its owning feature's ACL.
                $visibility = $category === 'images' ? 'public' : 'private';
                $media = $service->fromUpload($file, $visibility, (int) auth()->id(), null);
                AuditService::admin('media.upload', 'media', (int) $media['id'], null, ['name' => $media['original_name'], 'category' => $media['media_category']]);
                $uploaded++;
            } catch (RuntimeException $e) {
                $name = trim((string) ($file['name'] ?? 'File'));
                $errors[] = $name . ': ' . $e->getMessage();
            }
        }
        if ($uploaded > 0) {
            flash('success', 'Uploaded ' . $uploaded . ' file' . ($uploaded === 1 ? '' : 's') . '.');
        }
        if ($errors) {
            flash('error', implode(' ', array_slice($errors, 0, 3)) . (count($errors) > 3 ? ' More files were rejected.' : ''));
        }
        if ($async) return Response::json(['ok' => $uploaded > 0, 'uploaded' => $uploaded, 'errors' => $errors, 'message' => $errors ? implode(' ', array_slice($errors, 0, 3)) : 'Upload complete.'], $uploaded > 0 ? 201 : 422);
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
        AuditService::admin('media.replace', 'media', (int) $id, null, ['name' => $media['original_name'], 'category' => $media['media_category']]);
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
