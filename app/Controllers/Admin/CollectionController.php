<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\ContentCollectionService;
use RuntimeException;

final class CollectionController extends Controller
{
    public function index(Request $r): Response
    {
        page_title('Content collections');
        return $this->view('admin/collections', ['collections' => (new ContentCollectionService())->list()], 'admin');
    }

    public function create(Request $r): Response
    {
        page_title('New content collection');
        return $this->view('admin/collection-edit', ['collection' => ['id' => null, 'name' => '', 'slug' => '', 'description' => '', 'status' => 'published', 'fields' => []], 'entries' => []], 'admin');
    }

    public function store(Request $r): Response
    {
        try {
            $id = (new ContentCollectionService())->create($this->collectionData($r), auth()->id());
            flash('success', 'Collection created.');
            return $this->redirect('/admin/collections/' . $id);
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
            return $this->redirect('/admin/collections/new');
        }
    }

    public function edit(Request $r, string $id): Response
    {
        $service = new ContentCollectionService();
        $collection = $service->find((int) $id);
        if (!$collection) $this->notFound();
        page_title('Edit collection: ' . $collection['name']);
        return $this->view('admin/collection-edit', ['collection' => $collection, 'entries' => $service->entries((int) $id)], 'admin');
    }

    public function update(Request $r, string $id): Response
    {
        try {
            (new ContentCollectionService())->update((int) $id, $this->collectionData($r), auth()->id());
            flash('success', 'Collection saved.');
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
        }
        return $this->redirect('/admin/collections/' . (int) $id);
    }

    public function delete(Request $r, string $id): Response
    {
        (new ContentCollectionService())->delete((int) $id);
        flash('success', 'Collection and its entries deleted.');
        return $this->redirect('/admin/collections');
    }

    public function newEntry(Request $r, string $id): Response
    {
        $collection = (new ContentCollectionService())->find((int) $id);
        if (!$collection) $this->notFound();
        page_title('New entry · ' . $collection['name']);
        return $this->view('admin/collection-entry', ['collection' => $collection, 'entry' => ['id' => null, 'title' => '', 'slug' => '', 'summary' => '', 'status' => 'draft', 'fields' => []]], 'admin');
    }

    public function storeEntry(Request $r, string $id): Response
    {
        try {
            $entryId = (new ContentCollectionService())->saveEntry((int) $id, null, $r->post, auth()->id());
            flash('success', 'Entry saved.');
            return $this->redirect('/admin/collections/' . (int) $id . '/entries/' . $entryId);
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
            return $this->redirect('/admin/collections/' . (int) $id . '/entries/new');
        }
    }

    public function editEntry(Request $r, string $id, string $entryId): Response
    {
        $service = new ContentCollectionService();
        $collection = $service->find((int) $id);
        if (!$collection) $this->notFound();
        $entry = null;
        foreach ($service->entries((int) $id) as $item) if ((int) $item['id'] === (int) $entryId) $entry = $item;
        if (!$entry) $this->notFound();
        page_title('Edit entry · ' . $entry['title']);
        return $this->view('admin/collection-entry', ['collection' => $collection, 'entry' => $entry], 'admin');
    }

    public function updateEntry(Request $r, string $id, string $entryId): Response
    {
        try {
            (new ContentCollectionService())->saveEntry((int) $id, (int) $entryId, $r->post, auth()->id());
            flash('success', 'Entry saved.');
        } catch (RuntimeException $e) {
            flash('error', $e->getMessage());
        }
        return $this->redirect('/admin/collections/' . (int) $id . '/entries/' . (int) $entryId);
    }

    public function deleteEntry(Request $r, string $id, string $entryId): Response
    {
        db()->execute('DELETE FROM content_entries WHERE id = ? AND collection_id = ?', [(int) $entryId, (int) $id]);
        flash('success', 'Entry deleted.');
        return $this->redirect('/admin/collections/' . (int) $id);
    }

    private function collectionData(Request $r): array
    {
        $ids = (array) $r->post('field_id', []);
        $labels = (array) $r->post('field_label', []);
        $types = (array) $r->post('field_type', []);
        $required = (array) $r->post('field_required', []);
        $fields = [];
        foreach ($ids as $i => $id) {
            $id = trim((string) $id);
            $label = trim((string) ($labels[$i] ?? ''));
            if ($id === '' && $label === '') continue;
            $fields[] = ['id' => $id, 'label' => $label, 'type' => (string) ($types[$i] ?? 'text'), 'required' => ($required[$i] ?? '0') === '1'];
        }
        return [
            'name' => $r->post('name', ''),
            'slug' => $r->post('slug', ''),
            'description' => $r->post('description', ''),
            'status' => $r->post('status', 'published'),
            'fields' => $fields,
        ];
    }
}
