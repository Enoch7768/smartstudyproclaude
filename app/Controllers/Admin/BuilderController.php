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
        $isSystemPage = (int) ($page['is_system'] ?? 0) === 1;
        $documents = new BuilderDocumentService();
        $builderState = $documents->get((int) $id);
        if ($isSystemPage && !empty($builderState['can_initialize'])) {
            $documents->save((int) $id, (int) $builderState['revision'], $this->defaultChromeDocument((string) $page['slug']), auth()->id());
            $builderState = $documents->get((int) $id);
        }
        page_title('Visual editor: ' . $page['title']);
        return $this->view('admin/builder/editor', [
            'page' => $page,
            'pages' => $pageService->listAll(),
            'siteTheme' => (new BuilderThemeService())->get(),
            'builderState' => $builderState,
            'isSystemPage' => $isSystemPage,
            'blockTypes' => BlockRegistry::types(),
        ], 'admin');
    }

    public function siteChrome(Request $request, string $part): Response
    {
        if (!in_array($part, ['header', 'footer'], true)) $this->notFound();
        $slug = '__site_' . $part;
        $page = db()->one('SELECT * FROM pages WHERE slug = ? AND is_system = 1', [$slug]);
        if (!$page) {
            $now = \App\Support\Clock::nowUtc();
            $id = db()->insert('pages', [
                'public_id' => \App\Support\Str::publicId(),
                'title' => $part === 'header' ? 'Site header' : 'Site footer',
                'slug' => $slug,
                'page_type' => 'page',
                'status' => 'draft',
                'created_at' => $now,
                'updated_at' => $now,
                'is_system' => 1,
            ]);
            $page = (new PageService())->find($id);
        }
        return $this->editor($request, (string) $page['id']);
    }

    private function defaultChromeDocument(string $slug): array
    {
        if ($slug === '__site_header') {
            return [
                'schema_version' => DocumentSchema::VERSION,
                'theme' => [],
                'nodes' => [[
                    'id' => 'site-header',
                    'type' => 'section',
                    'props' => ['label' => 'Site header', 'tag' => 'header', 'ariaLabel' => 'Site header'],
                    'style' => [
                        'desktop' => ['position' => 'sticky', 'top' => '0', 'zIndex' => 100, 'backgroundColor' => 'var(--surface)', 'color' => 'var(--ink)', 'paddingTop' => '12px', 'paddingBottom' => '12px', 'borderWidth' => '1px', 'borderStyle' => 'solid', 'borderColor' => 'var(--line)'],
                        'tablet' => [],
                        'mobile' => [],
                    ],
                    'children' => [[
                        'id' => 'header-container',
                        'type' => 'container',
                        'props' => ['maxWidth' => '1200px', 'width' => '100%'],
                        'style' => ['desktop' => ['paddingLeft' => '24px', 'paddingRight' => '24px'], 'tablet' => ['paddingLeft' => '20px', 'paddingRight' => '20px'], 'mobile' => ['paddingLeft' => '16px', 'paddingRight' => '16px']],
                        'children' => [[
                            'id' => 'header-layout',
                            'type' => 'stack',
                            'props' => ['direction' => 'horizontal', 'gap' => '24px', 'align' => 'center', 'justify' => 'space-between'],
                            'style' => ['desktop' => ['alignItems' => 'center', 'justifyContent' => 'space-between'], 'tablet' => ['gap' => '16px'], 'mobile' => ['flexDirection' => 'column', 'alignItems' => 'stretch', 'gap' => '12px']],
                            'children' => [
                                ['id' => 'brand-logo', 'type' => 'image', 'props' => ['src' => asset('images/smartstudypro-logo.png'), 'alt' => 'SmartStudyPro', 'fit' => 'contain'], 'style' => ['desktop' => ['width' => '150px', 'height' => '56px'], 'tablet' => ['width' => '140px', 'height' => '52px'], 'mobile' => ['width' => '132px', 'height' => '48px']], 'children' => []],
                                ['id' => 'main-navigation', 'type' => 'nav', 'props' => ['menuId' => 'nav_main', 'orientation' => 'horizontal', 'label' => 'Main navigation', 'primary' => true], 'style' => ['desktop' => ['gap' => '20px'], 'tablet' => ['gap' => '14px'], 'mobile' => ['width' => '100%']], 'children' => []],
                                ['id' => 'site-actions', 'type' => 'site-actions', 'props' => ['showThemeToggle' => true, 'showCart' => true, 'showAccount' => true, 'showCta' => true, 'showMobileMenu' => true, 'ctaLabel' => 'Explore Courses', 'ctaUrl' => '/courses'], 'style' => ['desktop' => ['gap' => '10px'], 'mobile' => ['justifyContent' => 'space-between']], 'children' => []],
                            ],
                        ]],
                    ]],
                ]],
            ];
        }
        return [
            'schema_version' => DocumentSchema::VERSION,
            'theme' => [],
            'nodes' => [[
                'id' => 'site-footer',
                'type' => 'section',
                'props' => ['label' => 'Site footer', 'tag' => 'footer', 'ariaLabel' => 'Site footer'],
                'style' => ['desktop' => ['backgroundColor' => 'var(--primary)', 'color' => 'var(--on-primary)', 'paddingTop' => '52px', 'paddingBottom' => '28px', 'paddingLeft' => '24px', 'paddingRight' => '24px'], 'tablet' => ['paddingTop' => '44px'], 'mobile' => ['paddingTop' => '36px', 'paddingLeft' => '20px', 'paddingRight' => '20px']],
                'children' => [[
                    'id' => 'footer-container',
                    'type' => 'container',
                    'props' => ['maxWidth' => '1200px', 'width' => '100%'],
                    'style' => ['desktop' => [], 'tablet' => [], 'mobile' => []],
                    'children' => [
                        [
                            'id' => 'footer-grid',
                            'type' => 'grid',
                            'props' => ['columns' => 3, 'gap' => '32px'],
                            'style' => ['desktop' => ['gridTemplateColumns' => '2fr 1fr 1fr'], 'tablet' => ['gridTemplateColumns' => 'repeat(2,minmax(0,1fr))'], 'mobile' => ['gridTemplateColumns' => '1fr', 'gap' => '28px']],
                            'children' => [
                                ['id' => 'footer-brand-info', 'type' => 'site-footer-info', 'props' => ['showContact' => true, 'showSocial' => true, 'showOfferings' => true], 'style' => ['desktop' => [], 'tablet' => [], 'mobile' => []], 'children' => []],
                                ['id' => 'footer-main-links', 'type' => 'stack', 'props' => ['direction' => 'vertical', 'gap' => '14px'], 'style' => ['desktop' => [], 'tablet' => [], 'mobile' => []], 'children' => [
                                    ['id' => 'footer-main-title', 'type' => 'heading', 'props' => ['text' => 'Quick Navigation', 'level' => 3], 'style' => ['desktop' => ['color' => '#FFFFFF', 'fontSize' => '16px'], 'tablet' => [], 'mobile' => []], 'children' => []],
                                    ['id' => 'footer-main-menu', 'type' => 'nav', 'props' => ['menuId' => 'nav_main', 'orientation' => 'vertical', 'label' => 'Quick navigation'], 'style' => ['desktop' => ['color' => '#FFFFFF'], 'tablet' => [], 'mobile' => []], 'children' => []],
                                ]],
                                ['id' => 'footer-legal-links', 'type' => 'stack', 'props' => ['direction' => 'vertical', 'gap' => '14px'], 'style' => ['desktop' => [], 'tablet' => [], 'mobile' => []], 'children' => [
                                    ['id' => 'footer-legal-title', 'type' => 'heading', 'props' => ['text' => 'Legal', 'level' => 3], 'style' => ['desktop' => ['color' => '#FFFFFF', 'fontSize' => '16px'], 'tablet' => [], 'mobile' => []], 'children' => []],
                                    ['id' => 'footer-legal-menu', 'type' => 'nav', 'props' => ['menuId' => 'nav_footer', 'orientation' => 'vertical', 'label' => 'Legal links'], 'style' => ['desktop' => ['color' => '#FFFFFF'], 'tablet' => [], 'mobile' => []], 'children' => []],
                                ]],
                            ],
                        ],
                        ['id' => 'footer-copyright', 'type' => 'site-copyright', 'props' => [], 'style' => ['desktop' => ['marginTop' => '36px', 'paddingTop' => '20px'], 'tablet' => [], 'mobile' => []], 'children' => []],
                    ],
                ]],
            ]],
        ];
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

    public function updateComponent(Request $request, string $componentId): Response
    {
        $payload = $request->isJson() ? $request->json() : $request->post;
        $node = $payload['node'] ?? null;
        $checksum = (string) ($payload['checksum'] ?? '');
        $revision = filter_var($payload['revision'] ?? null, FILTER_VALIDATE_INT);
        if (!is_array($node) || !preg_match('/^[a-f0-9]{64}$/D', $checksum) || $revision === false || $revision === null || $revision < 1) {
            return Response::json(['ok' => false, 'message' => 'A section and its current checksum are required.'], 422);
        }
        try {
            $saved = (new BuilderComponentService())->update((int) $componentId, (string) ($payload['name'] ?? ''), $node, $checksum, (int) $revision);
            AuditService::admin('builder.component.update', 'builder_component', (int) $componentId, null, ['name' => $saved['name'], 'checksum' => $saved['checksum']]);
            return Response::json(['ok' => true, 'component' => $saved]);
        } catch (RuntimeException $e) {
            return Response::json(['ok' => false, 'message' => $e->getMessage()], $this->status($e));
        }
    }

    public function componentHistory(Request $request, string $componentId): Response
    {
        try {
            return Response::json(['revisions' => (new BuilderComponentService())->history((int) $componentId)]);
        } catch (RuntimeException $e) {
            return Response::json(['ok' => false, 'message' => $e->getMessage()], $this->status($e));
        }
    }

    public function restoreComponent(Request $request, string $componentId, string $revision): Response
    {
        $payload = $request->isJson() ? $request->json() : $request->post;
        $checksum = (string) ($payload['checksum'] ?? '');
        $currentRevision = filter_var($payload['revision'] ?? null, FILTER_VALIDATE_INT);
        if (!preg_match('/^[a-f0-9]{64}$/D', $checksum) || $currentRevision === false || $currentRevision === null || $currentRevision < 1) return Response::json(['ok' => false, 'message' => 'The current component revision and checksum are required.'], 422);
        try {
            $restored = (new BuilderComponentService())->restore((int) $componentId, (int) $revision, $checksum, (int) $currentRevision);
            AuditService::admin('builder.component.restore', 'builder_component', (int) $componentId, null, ['source_revision' => (int) $revision, 'revision' => $restored['revision']]);
            return Response::json(['ok' => true, 'component' => $restored]);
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

    public function previewLegacyImport(Request $request, string $id): Response
    {
        try {
            return Response::json((new BuilderDocumentService())->previewLegacy((int) $id));
        } catch (RuntimeException $e) {
            return Response::json(['ok' => false, 'message' => $e->getMessage()], $this->status($e));
        }
    }

    public function importLegacy(Request $request, string $id): Response
    {
        $payload = $request->isJson() ? $request->json() : $request->post;
        $checksum = isset($payload['source_checksum']) ? (string) $payload['source_checksum'] : '';
        if (!preg_match('/^[a-f0-9]{64}$/D', $checksum)) {
            return Response::json(['ok' => false, 'message' => 'Preview the existing page and include its source checksum before importing.'], 422);
        }
        try {
            $result = (new BuilderDocumentService())->importLegacy((int) $id, auth()->id(), $checksum);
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
