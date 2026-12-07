<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Services\ContentCollectionService;

final class ContentCollectionController extends Controller
{
    public function index(Request $r, string $collection): Response
    {
        $items = (new ContentCollectionService())->publishedCollection($collection);
        if (!$items) $this->notFound();
        page_title($items['name']);
        return $this->view('public/collection-index', ['collection' => $items], 'public');
    }

    public function show(Request $r, string $collection, string $entry): Response
    {
        $item = (new ContentCollectionService())->publishedEntry($collection, $entry);
        if (!$item) $this->notFound();
        page_title($item['title']);
        return $this->view('public/collection-entry', ['entry' => $item], 'public');
    }
}
