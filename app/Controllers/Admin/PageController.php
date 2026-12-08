<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Core\View;
use App\Services\AuditService;
use App\Services\BlockRegistry;
use App\Services\BlockRenderer;
use App\Services\PageService;
use App\Support\Str;
use RuntimeException;

final class PageController extends Controller
{
    public function index(Request $r): Response
    {
        page_title('Pages');
        $svc = new PageService();
        return $this->view('admin/pages', ['pages' => $svc->listAll(), 'templates' => $svc->templates()], 'admin');
    }

    public function store(Request $r): Response
    {
        $v = Validator::make($r->post, ['title' => 'required|max:140', 'slug' => 'nullable|slug|max:80']);
        if ($v->fails()) {
            return $this->fail($v->errors(), $r->post, '/admin/pages');
        }
        $svc = new PageService();
        $d = $v->data();
        $template = (string) $r->post('template', 'blank');
        if (!array_key_exists($template, $svc->templates())) {
            return $this->fail(['template' => 'Choose a valid page template.'], $r->post, '/admin/pages');
        }
        try {
            $slug = $svc->uniqueSlug($d['slug'] ?: Str::slug($d['title']));
            $id = $svc->create($d['title'], $slug, 'page');
            $svc->applyTemplate($id, $template);
        } catch (RuntimeException $e) {
            return $this->fail(['slug' => $e->getMessage()], $r->post, '/admin/pages');
        }
        AuditService::admin('page.create', 'page', $id, null, ['slug' => $slug]);
        flash('success', 'Page created. Continue in the visual editor and publish when ready.');
        return $this->redirect((string) $r->post('open_builder', '') === '1' ? '/admin/builder/pages/' . $id : '/admin/pages/' . $id);
    }

    public function edit(Request $r, string $id): Response
    {
        $svc = new PageService();
        $page = $svc->find((int) $id);
        if (!$page) {
            $this->notFound();
        }
        if ((int) ($page['is_system'] ?? 0) === 1) {
            return $this->redirect($page['slug'] === '__site_header' ? '/admin/builder/site/header' : '/admin/builder/site/footer');
        }
        if (db()->value('SELECT 1 FROM page_builder_documents WHERE page_id = ?', [(int) $page['id']])) {
            return $this->redirect('/admin/builder/pages/' . (int) $page['id']);
        }
        $published = $page['published_revision_id'] ? $svc->publishedContent($page) : null;
        $draftNow = $svc->draftForRender((int) $page['id']);
        $changed = $published ? json_encode($published['blocks'] ?? []) !== json_encode($draftNow) : true;
        page_title('Edit page: ' . $page['title']);
        return $this->view('admin/page-edit', [
            'page' => $page, 'blocks' => $svc->draftBlocks((int) $page['id']), 'types' => BlockRegistry::types(), 'revisions' => $svc->revisions((int) $page['id']),
            'unpublishedChanges' => $changed, 'openBlock' => (int) $r->query('block', 0), 'reusableBlocks' => $svc->reusableBlocks(), 'draftHistory' => $svc->draftHistoryState((int) $page['id']),
        ], 'admin');
    }

    public function updateMeta(Request $r, string $id): Response
    {
        $svc = new PageService();
        $page = $svc->find((int) $id);
        if (!$page) {
            $this->notFound();
        }
        if ((int) ($page['is_system'] ?? 0) === 1) {
            flash('error', 'Global site sections must be edited in the visual builder.');
            return $this->redirect($page['slug'] === '__site_header' ? '/admin/builder/site/header' : '/admin/builder/site/footer');
        }
        $v = Validator::make($r->post, ['title' => 'required|max:140', 'slug' => 'required|slug|max:80', 'seo_title' => 'nullable|max:70', 'seo_description' => 'nullable|max:170']);
        if ($v->fails()) {
            return $this->fail($v->errors(), $r->post, '/admin/pages/' . $id);
        }
        $d = $v->data();
        if ($page['page_type'] === 'home') {
            $d['slug'] = $page['slug'];
        } elseif (in_array($d['slug'], PageService::RESERVED, true)) {
            return $this->fail(['slug' => 'This address is reserved by the application.'], $r->post, '/admin/pages/' . $id);
        } elseif (db()->value('SELECT 1 FROM pages WHERE slug = ? AND id != ?', [$d['slug'], $page['id']])) {
            return $this->fail(['slug' => 'Another page already uses this address.'], $r->post, '/admin/pages/' . $id);
        }
        $svc->updateMeta((int) $page['id'], ['title' => $d['title'], 'slug' => $d['slug'], 'seo_title' => $d['seo_title'], 'seo_description' => $d['seo_description']]);
        AuditService::admin('page.meta', 'page', (int) $page['id'], ['slug' => $page['slug']], ['slug' => $d['slug']]);
        flash('success', 'Page details saved. Publish to make the change live.');
        return $this->redirect((string) $r->post('open_builder', '') === '1' ? '/admin/builder/pages/' . $id : '/admin/pages/' . $id);
    }

    public function addBlock(Request $r, string $id): Response
    {
        $svc = new PageService();
        try {
            $blockId = $svc->addBlock((int) $id, (string) $r->post('type'));
        } catch (RuntimeException $e) {
            if ($r->expectsJson()) {
                return Response::json(['ok' => false, 'message' => $e->getMessage()], 422);
            }
            flash('error', $e->getMessage());
            return $this->redirect('/admin/pages/' . $id);
        }
        if ($r->expectsJson()) {
            return Response::json(['ok' => true, 'id' => $blockId, 'history' => $svc->draftHistoryState((int) $id)]);
        }
        flash('success', 'Block added. Fill it in below.');
        return $this->redirect('/admin/pages/' . $id . '?block=' . $blockId . '#block-' . $blockId);
    }

    public function saveBlock(Request $r, string $id, string $blockId): Response
    {
        $svc = new PageService();
        try {
            $errors = $svc->updateBlock((int) $id, (int) $blockId, (array) ($r->post['c'] ?? []));
        } catch (RuntimeException $e) {
            $this->notFound();
        }
        if ($errors) {
            if ($r->expectsJson()) {
                return Response::json(['ok' => false, 'errors' => $errors], 422);
            }
            flash('error', implode(' ', $errors));
            return $this->redirect('/admin/pages/' . $id . '?block=' . $blockId . '#block-' . $blockId);
        }
        if ($r->expectsJson()) {
            return Response::json(['ok' => true, 'saved_at' => gmdate('c'), 'history' => $svc->draftHistoryState((int) $id)]);
        }
        flash('success', 'Block saved to the draft. Publish to make it live.');
        return $this->redirect('/admin/pages/' . $id . '?block=' . $blockId . '#block-' . $blockId);
    }

    public function reorderBlocks(Request $r, string $id): Response
    {
        try {
            (new PageService())->reorderBlocks((int) $id, (array) $r->post('order', []));
            return Response::json(['ok' => true, 'history' => (new PageService())->draftHistoryState((int) $id)]);
        } catch (RuntimeException $e) {
            return Response::json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function undoDraft(Request $r, string $id): Response
    {
        $svc = new PageService();
        if (!$svc->find((int) $id)) $this->notFound();
        $ok = $svc->undoDraft((int) $id);
        return Response::json(['ok' => $ok, 'history' => $svc->draftHistoryState((int) $id)], $ok ? 200 : 409);
    }

    public function redoDraft(Request $r, string $id): Response
    {
        $svc = new PageService();
        if (!$svc->find((int) $id)) $this->notFound();
        $ok = $svc->redoDraft((int) $id);
        return Response::json(['ok' => $ok, 'history' => $svc->draftHistoryState((int) $id)], $ok ? 200 : 409);
    }

    public function duplicateBlock(Request $r, string $id, string $blockId): Response
    {
        try {
            $newId = (new PageService())->duplicateBlock((int) $id, (int) $blockId);
        } catch (RuntimeException $e) {
            $this->notFound();
        }
        flash('success', 'Section duplicated. Edit the copy independently.');
        return $this->redirect('/admin/pages/' . $id . '?block=' . $newId . '#block-' . $newId);
    }

    public function moveBlock(Request $r, string $id, string $blockId): Response
    {
        (new PageService())->moveBlock((int) $id, (int) $blockId, (string) $r->post('dir') === 'up' ? 'up' : 'down');
        return $this->redirect('/admin/pages/' . $id . '#block-' . $blockId);
    }

    public function deleteBlock(Request $r, string $id, string $blockId): Response
    {
        (new PageService())->deleteBlock((int) $id, (int) $blockId);
        flash('success', 'Block removed from the draft.');
        return $this->redirect('/admin/pages/' . $id);
    }

    public function saveReusable(Request $r, string $id, string $blockId): Response
    {
        $v = Validator::make($r->post, ['name' => 'required|min:2|max:100']);
        if ($v->fails()) {
            return $this->fail($v->errors(), $r->post, '/admin/pages/' . $id . '?block=' . $blockId . '#block-' . $blockId);
        }
        try {
            $reusableId = (new PageService())->saveAsReusable((int) $id, (int) $blockId, (string) $v->data()['name'], auth()->id());
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
            return $this->redirect('/admin/pages/' . $id);
        }
        AuditService::admin('page.block.reuse', 'reusable_block', $reusableId, null, ['page_id' => (int) $id, 'block_id' => (int) $blockId]);
        flash('success', 'Shared block saved. Changes to it will appear on every page that uses it.');
        return $this->redirect('/admin/pages/' . $id . '?block=' . $blockId . '#block-' . $blockId);
    }

    public function addReusable(Request $r, string $id, string $reusableId): Response
    {
        try {
            $blockId = (new PageService())->addReusableBlock((int) $id, (int) $reusableId);
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
            return $this->redirect('/admin/pages/' . $id);
        }
        AuditService::admin('page.block.reuse.add', 'reusable_block', (int) $reusableId, null, ['page_id' => (int) $id, 'block_id' => $blockId]);
        flash('success', 'Shared block added to this page.');
        return $this->redirect('/admin/pages/' . $id . '?block=' . $blockId . '#block-' . $blockId);
    }

    public function deleteReusable(Request $r, string $id, string $reusableId): Response
    {
        (new PageService())->deleteReusableBlock((int) $reusableId);
        AuditService::admin('page.block.reuse.delete', 'reusable_block', (int) $reusableId, null, ['page_id' => (int) $id]);
        flash('success', 'Shared block removed from the library. Pages keep their current content as independent blocks.');
        return $this->redirect('/admin/pages/' . $id);
    }



    public function publish(Request $r, string $id): Response
    {
        try {
            $rev = (new PageService())->publish((int) $id, auth()->id());
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
            return $this->redirect('/admin/pages/' . $id);
        }
        AuditService::admin('page.publish', 'page', (int) $id, null, ['revision' => $rev]);
        flash('success', 'Page published.');
        return $this->redirect('/admin/pages/' . $id);
    }

    public function unpublish(Request $r, string $id): Response
    {
        try {
            (new PageService())->unpublish((int) $id);
            AuditService::admin('page.unpublish', 'page', (int) $id);
            flash('success', 'Page unpublished. Visitors will see a not-found page.');
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
        }
        return $this->redirect('/admin/pages/' . $id);
    }

    public function restore(Request $r, string $id, string $revisionId): Response
    {
        try {
            (new PageService())->restore((int) $id, (int) $revisionId, auth()->id());
            AuditService::admin('page.restore', 'page', (int) $id, null, ['revision' => (int) $revisionId]);
            flash('success', 'Revision loaded into the draft. Preview it, then publish if you are happy.');
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
        }
        return $this->redirect('/admin/pages/' . $id);
    }

    public function delete(Request $r, string $id): Response
    {
        try {
            (new PageService())->delete((int) $id);
            AuditService::admin('page.delete', 'page', (int) $id);
            flash('success', 'Page deleted.');
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
            return $this->redirect('/admin/pages/' . $id);
        }
        return $this->redirect('/admin/pages');
    }

    public function preview(Request $r, string $id): Response
    {
        $svc = new PageService();
        $page = $svc->find((int) $id);
        if (!$page) {
            $this->notFound();
        }
        page_title('Preview: ' . $page['title']);
        View::set('noindex', true);
        $builder = (new \App\Services\Builder\BuilderDocumentService())->get((int) $page['id']);
        $html = View::render('public/page', ['title' => $page['title'], 'blocks' => $svc->draftForRender((int) $page['id']), 'document' => $builder['document'] ?? null, 'isHome' => $page['page_type'] === 'home', 'isPreview' => true], 'public');
        $banner = '<div class="preview-banner" role="status">Draft preview. Visitors cannot see this. <a href="/admin/pages/' . (int) $page['id'] . '" style="color:inherit">Back to editor</a></div>';
        return Response::html(preg_replace('/<body\\b[^>]*>/', '$0' . $banner, $html, 1) ?? $html);
    }
}
