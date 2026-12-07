<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\AuditService;
use App\Services\BlockRegistry;
use App\Services\MediaService;
use App\Services\Builder\BuilderDocumentService;
use App\Services\Builder\BuilderComponentService;
use App\Services\Builder\BuilderThemeService;
use App\Services\Builder\DocumentRenderer;
use App\Services\Builder\DocumentSchema;
use App\Services\PageService;
use RuntimeException;

final class BuilderController extends Controller
{
    public function editor(Request $request, string $id): Response
    {
        $pageService = new PageService();
        $page = $pageService->find((int) $id);
        if (!$page) $this->notFound();
        page_title('Visual editor: ' . $page['title']);
        return $this->view('admin/builder/editor', [
            'page' => $page,
            'pages' => $pageService->listAll(),
            'siteTheme' => (new BuilderThemeService())->get(),
            'builderState' => (new BuilderDocumentService())->get((int) $id),
            'blockTypes' => BlockRegistry::types(),
        ], 'admin');
    }

    public function document(Request $request, string $id): Response
    {
        try {
            return Response::json((new BuilderDocumentService())->get((int) $id));
        } catch (RuntimeException $e) {
            return Response::json(['ok' => false, 'message' => $e->getMessage()], $this->status($e));
        }
    }

    public function saveDocument(Request $request, string $id): Response
    {
        $payload = $request->post;
        if ($request->isJson()) $payload = $request->json();
        $document = $payload['document'] ?? null;
        $baseRevision = filter_var($payload['base_revision'] ?? null, FILTER_VALIDATE_INT);
        if (!is_array($document) || $baseRevision === false || $baseRevision === null) {
            return Response::json(['ok' => false, 'message' => 'A document and base_revision are required.'], 422);
        }
        try {
            $saved = (new BuilderDocumentService())->save((int) $id, (int) $baseRevision, $document, auth()->id());
            AuditService::admin('builder.document.save', 'page', (int) $id, null, ['revision' => $saved['revision'], 'checksum' => $saved['checksum']]);
            return Response::json(['ok' => true] + $saved);
        } catch (RuntimeException $e) {
            return Response::json(['ok' => false, 'message' => $e->getMessage()], $this->status($e));
        }
    }

    public function canvas(Request $request, string $id): Response
    {
        $page = (new PageService())->find((int) $id);
        if (!$page) return Response::json(['ok' => false, 'message' => 'Page not found.'], 404);
        $payload = $request->isJson() ? $request->json() : $request->post;
        $document = $payload['document'] ?? null;
        if (!is_array($document)) {
            return Response::json(['ok' => false, 'message' => 'A page document is required.'], 422);
        }
        $errors = DocumentSchema::validate($document);
        if ($errors) return Response::json(['ok' => false, 'message' => implode(' ', $errors)], 422);
        $artifacts = DocumentRenderer::renderArtifacts($document, true);
        return Response::json($artifacts);
    }

    public function theme(Request $request): Response
    {
        return Response::json(['theme' => (new BuilderThemeService())->get()]);
    }

    public function saveTheme(Request $request): Response
    {
        $payload = $request->isJson() ? $request->json() : $request->post;
        $tokens = $payload['tokens'] ?? null;
        if (!is_array($tokens)) return Response::json(['ok' => false, 'message' => 'Theme settings are required.'], 422);
        try {
            $theme = (new BuilderThemeService())->save($tokens, (int) ($payload['base_revision'] ?? 0), auth()->id());
            AuditService::admin('builder.theme.update', 'site_theme', 1, null, ['keys' => array_keys($tokens), 'revision' => $theme['revision']]);
            return Response::json(['ok' => true, 'theme' => $theme]);
        } catch (RuntimeException $e) {
            return Response::json(['ok' => false, 'message' => $e->getMessage()], $this->status($e));
        }
    }

    public function media(Request $request): Response
    {
        $query = trim(mb_substr((string) $request->query('q', ''), 0, 80));
        $category = (string) $request->query('category', 'images');
        if (!in_array($category, ['images', 'videos'], true)) $category = 'images';
        $params = [$category];
        $where = "visibility = 'public' AND media_category = ?";
        if ($query !== '') {
            $where .= " AND (original_name LIKE ? OR COALESCE(alt_text, '') LIKE ?)";
            $needle = '%' . str_replace(['%', '_'], '', $query) . '%';
            $params = array_merge($params, [$needle, $needle]);
        }
        $rows = db()->all('SELECT public_id, original_name, alt_text FROM media_files WHERE ' . $where . ' ORDER BY id DESC LIMIT 60', $params);
        $items = array_map(static fn (array $row): array => [
            'name' => $row['original_name'],
            'alt' => $row['alt_text'] ?? '',
            'publicId' => $row['public_id'],
            'url' => '/media/' . $row['public_id'],
            'category' => $category,
        ], $rows);
        return Response::json(['items' => $items]);
    }

    public function uploadMedia(Request $request): Response
    {
        $file = $request->file('file');
        $category = (string) $request->post('category', 'images');
        if (!in_array($category, ['images', 'videos'], true)) return Response::json(['ok' => false, 'message' => 'Only images and videos can be added to the visual editor.'], 422);
        if (!$file) {
            return Response::json(['ok' => false, 'message' => 'Choose a file to upload.'], 422);
        }
        try {
            $media = (new MediaService())->fromUpload($file, 'public', auth()->id(), null, [$category]);
            AuditService::admin('builder.media.upload', 'media', (int) $media['id'], null, ['name' => $media['original_name'], 'category' => $category]);
            return Response::json(['ok' => true, 'item' => [
                'name' => $media['original_name'],
                'alt' => $media['alt_text'] ?? '',
                'publicId' => $media['public_id'],
                'url' => '/media/' . $media['public_id'],
                'category' => $media['media_category'],
            ]], 201);
        } catch (RuntimeException $e) {
            return Response::json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function components(Request $request): Response
    {
        return Response::json(['components' => (new BuilderComponentService())->list()]);
    }

    public function saveComponent(Request $request): Response
    {
        $payload = $request->isJson() ? $request->json() : $request->post;
        $node = $payload['node'] ?? null;
        if (!is_array($node)) {
            return Response::json(['ok' => false, 'message' => 'A section is required.'], 422);
        }
        try {
            $saved = (new BuilderComponentService())->create((string) ($payload['name'] ?? ''), $node, auth()->id());
            AuditService::admin('builder.component.create', 'builder_component', (int) $saved['id'], null, ['name' => $saved['name']]);
            return Response::json(['ok' => true, 'component' => $saved], 201);
        } catch (RuntimeException $e) {
            return Response::json(['ok' => false, 'message' => $e->getMessage()], $this->status($e));
        }
    }

    public function deleteComponent(Request $request, string $componentId): Response
    {
        try {
            (new BuilderComponentService())->delete((int) $componentId);
            AuditService::admin('builder.component.delete', 'builder_component', (int) $componentId);
            return Response::json(['ok' => true]);
        } catch (RuntimeException $e) {
            return Response::json(['ok' => false, 'message' => $e->getMessage()], $this->status($e));
        }
    }

    public function importLegacy(Request $request, string $id): Response
    {
        try {
            $result = (new BuilderDocumentService())->importLegacy((int) $id, auth()->id());
            AuditService::admin('builder.document.import_legacy', 'page', (int) $id, null, ['revision' => $result['revision'], 'checksum' => $result['checksum']]);
            return Response::json(['ok' => true] + $result);
        } catch (RuntimeException $e) {
            return Response::json(['ok' => false, 'message' => $e->getMessage()], $this->status($e));
        }
    }

    public function restoreRevision(Request $request, string $id, string $revision): Response
    {
        try {
            $restored = (new BuilderDocumentService())->restore((int) $id, (int) $revision, auth()->id());
            AuditService::admin('builder.document.restore', 'page', (int) $id, null, ['source_revision' => (int) $revision, 'revision' => $restored['revision']]);
            return Response::json(['ok' => true] + $restored);
        } catch (RuntimeException $e) {
            return Response::json(['ok' => false, 'message' => $e->getMessage()], $this->status($e));
        }
    }

    public function history(Request $request, string $id): Response
    {
        try {
            return Response::json(['revisions' => (new BuilderDocumentService())->history((int) $id)]);
        } catch (RuntimeException $e) {
            return Response::json(['ok' => false, 'message' => $e->getMessage()], $this->status($e));
        }
    }

    private function status(RuntimeException $error): int
    {
        return in_array($error->getCode(), [404, 409, 422], true) ? $error->getCode() : 500;
    }
}
