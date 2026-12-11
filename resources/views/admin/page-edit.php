<?php
$pid = (int) $page['id'];
$mediaRows = db()->all("SELECT public_id, original_name, alt_text FROM media_files WHERE visibility = 'public' AND media_category = 'images' ORDER BY id DESC LIMIT 200");
$mediaOptions = ['' => 'None'] + array_column($mediaRows, 'original_name', 'public_id');
$mediaLookup = array_column($mediaRows, null, 'public_id');
$renderField = function (string $name, array $f, mixed $value, string $prefix, int $bid) use ($mediaOptions, $mediaLookup) {
    $id = 'b' . $bid . '-' . preg_replace('/[^a-z0-9]+/i', '-', $prefix . $name);
    $label = e($f['label']) . (!empty($f['required']) ? ' <span class="req">*</span>' : '');
    $help = !empty($f['help']) ? '<p class="help">' . e($f['help']) . '</p>' : '';
    $nm = e($prefix . '[' . $name . ']');
    $out = '<div class="field"><label for="' . e($id) . '">' . $label . '</label>';
    switch ($f['type']) {
        case 'textarea':
            if (!empty($f['toolbar'])) {
                $out .= '<div class="ssp-admin-richtext" data-markdown-editor><div class="ssp-admin-richtext-toolbar" role="toolbar" aria-label="Text formatting">';
                $out .= '<button type="button" data-markdown-wrap="**" aria-label="Bold" title="Bold"><strong>B</strong></button><button type="button" data-markdown-wrap="*" aria-label="Italic" title="Italic"><em>I</em></button><button type="button" data-markdown-link aria-label="Insert link" title="Insert link">↗</button><button type="button" data-markdown-list aria-label="Bulleted list" title="Bulleted list">☷</button>';
                $out .= '</div><textarea id="' . e($id) . '" name="' . $nm . '" rows="8" data-richtext-input>' . e($value) . '</textarea></div>';
            } else {
                $out .= '<textarea id="' . e($id) . '" name="' . $nm . '" rows="4">' . e($value) . '</textarea>';
            }
            break;
        case 'position':
            $positions = ['left top' => 'Top left', 'center top' => 'Top centre', 'right top' => 'Top right', 'left center' => 'Middle left', 'center' => 'Centre', 'right center' => 'Middle right', 'left bottom' => 'Bottom left', 'center bottom' => 'Bottom centre', 'right bottom' => 'Bottom right'];
            $legacyPosition = ['top' => 'center top', 'bottom' => 'center bottom', 'left' => 'left center', 'right' => 'right center'];
            $selectedPosition = $legacyPosition[(string) $value] ?? ((string) $value !== '' ? (string) $value : 'center');
            $out .= '<input type="hidden" id="' . e($id) . '" name="' . $nm . '" value="' . e($selectedPosition) . '" data-position-value-input><div class="ssp-admin-position-picker" data-position-picker role="group" aria-label="' . e($f['label']) . '">';
            foreach ($positions as $position => $labelText) {
                $out .= '<button type="button" class="ssp-admin-position-option' . ($position === $selectedPosition ? ' is-active' : '') . '" data-position-value="' . e($position) . '" aria-label="' . e($labelText) . '" aria-pressed="' . ($position === $selectedPosition ? 'true' : 'false') . '" title="' . e($labelText) . '"><span aria-hidden="true"></span></button>';
            }
            $out .= '</div>';
            break;
        case 'select':
            $out .= '<select id="' . e($id) . '" name="' . $nm . '">';
            foreach ($f['options'] as $k => $l) {
                $optionAlt = $mediaLookup[(string) $k]['alt_text'] ?? '';
                $out .= '<option value="' . e($k) . '" data-alt="' . e($optionAlt) . '"' . ((string) $k === (string) $value ? ' selected' : '') . '>' . e($l) . '</option>';
            }
            $out .= '</select>';
            break;
        case 'media':
            $selectedMedia = $mediaLookup[(string) $value] ?? null;
            $out .= '<div class="ssp-admin-media-field"><select class="ssp-admin-visually-hidden" id="' . e($id) . '" name="' . $nm . '" data-media-select aria-label="' . e($f['label']) . '">';
            foreach ($mediaOptions as $k => $l) {
                $out .= '<option value="' . e($k) . '"' . ((string) $k === (string) $value ? ' selected' : '') . '>' . e($l) . '</option>';
            }
            $out .= '</select><div class="ssp-admin-media-field-actions"><button class="btn btn-sm" type="button" data-media-picker-open data-media-target="' . e($id) . '" aria-haspopup="dialog" aria-controls="ssp-media-picker">Choose from library</button><a class="small" href="/admin/media?category=images" target="_blank" rel="noopener">Upload or manage images</a></div><div class="ssp-admin-media-field-preview" data-media-preview-wrap' . ($selectedMedia ? '' : ' hidden') . '>';
            $out .= '<img data-media-preview src="' . ($selectedMedia ? '/media/' . e($selectedMedia['public_id']) : '') . '" alt="' . e($selectedMedia['alt_text'] ?? '') . '" loading="lazy">';
            $out .= '<span class="small muted" data-media-preview-name>' . e($selectedMedia['original_name'] ?? '') . '</span></div></div>';
            break;
        case 'int':
            $out .= '<input id="' . e($id) . '" type="number" name="' . $nm . '" value="' . e($value) . '" min="' . (int) ($f['min'] ?? 0) . '" max="' . (int) ($f['max'] ?? 1000) . '">';
            break;
        case 'range':
            $out .= '<div class="ssp-admin-range-field"><input id="' . e($id) . '" type="range" name="' . $nm . '" value="' . e($value) . '" min="' . (int) ($f['min'] ?? 0) . '" max="' . (int) ($f['max'] ?? 1000) . '" step="' . (int) ($f['step'] ?? 1) . '" data-range-value><output for="' . e($id) . '" data-range-output>' . e($value) . '%</output></div>';
            break;

        default:
            $out .= '<input id="' . e($id) . '" type="text" name="' . $nm . '" value="' . e($value) . '" maxlength="' . (int) ($f['max'] ?? 255) . '">';
    }
    return $out . $help . '</div>';
};
?>
<div class="page-head ssp-admin-page-head ssp-admin-editor-head"><div><a class="small" href="/admin/pages"><?= icon('back') ?> Pages</a><h1><?= e($page['title']) ?></h1><p class="muted" style="margin:0">Address: <span class="code"><?= $page['page_type'] === 'home' ? '/' : '/' . e($page['slug']) ?></span></p></div>
<div class="actions"><?= status_badge($page['status']) ?><?php if ($unpublishedChanges): ?><span class="badge badge-warning">Unpublished changes</span><?php endif; ?><a class="btn btn-sm" href="/admin/builder/pages/<?= $pid ?>">Open visual editor</a><a class="btn btn-sm" href="/admin/pages/<?= $pid ?>/preview" target="_blank">Preview draft</a>
<form method="post" action="/admin/pages/<?= $pid ?>/publish"><?= csrf_field() ?><button class="btn btn-primary btn-sm" type="submit">Publish</button></form>
<?php if ($page['status'] === 'published' && $page['page_type'] !== 'home'): ?><form method="post" action="/admin/pages/<?= $pid ?>/unpublish" data-confirm="Unpublish this page?"><?= csrf_field() ?><button class="btn btn-sm" type="submit" data-no-loading>Unpublish</button></form><?php endif; ?></div></div>
<?php component('form-errors'); ?>
<div class="detail-grid ssp-admin-page-builder-layout">
<div class="ssp-admin-page-builder-main" data-sortable-list data-reorder-url="/admin/pages/<?= $pid ?>/blocks/reorder">
  <div class="ssp-admin-builder-intro"><div><span class="ssp-admin-kicker">PAGE COMPOSITION</span><h2>Content blocks</h2><p>Drag sections to reorder them. Use the move controls for keyboard access. Save content before publishing.</p></div><span class="ssp-admin-kicker"><?= count($blocks) ?> <?= count($blocks) === 1 ? 'BLOCK' : 'BLOCKS' ?></span></div>

<form hidden data-reorder-token><?= csrf_field() ?></form>
<dialog class="ssp-admin-media-picker" id="ssp-media-picker" data-media-picker data-media-picker-url="/admin/media/search" aria-labelledby="ssp-media-picker-title">
  <div class="ssp-admin-media-picker-head"><div><span class="ssp-admin-kicker">SMARTSTUDYPRO ASSETS</span><h2 id="ssp-media-picker-title">Choose an image</h2><p class="small muted">Select a public image for this section. Your page draft will update automatically.</p></div><button class="btn btn-sm" type="button" data-media-picker-close aria-label="Close image library">Close</button></div>
  <label class="field ssp-admin-media-picker-search"><span>Search images</span><input type="search" data-media-picker-search placeholder="Search by filename or description" autocomplete="off"></label>
  <div class="ssp-admin-media-picker-grid" data-media-picker-grid>
    <button class="ssp-admin-media-picker-item ssp-admin-media-picker-none" type="button" data-media-picker-item data-media-id="" data-media-name="No image" data-media-alt="" aria-label="Remove selected image"><span class="ssp-admin-media-picker-none-icon" aria-hidden="true">×</span><strong>No image</strong><span class="small muted">Clear this selection</span></button>
    <?php foreach ($mediaRows as $asset): ?><button class="ssp-admin-media-picker-item" type="button" data-media-picker-item data-media-id="<?= e($asset['public_id']) ?>" data-media-name="<?= e($asset['original_name']) ?>" data-media-alt="<?= e($asset['alt_text'] ?? '') ?>" aria-label="Choose <?= e($asset['original_name']) ?>">
      <span class="ssp-admin-media-picker-thumb"><img src="/media/<?= e($asset['public_id']) ?>" alt="" loading="lazy"></span><strong><?= e($asset['original_name']) ?></strong><span class="small muted"><?= e($asset['alt_text'] ?: 'No image description') ?></span>
    </button><?php endforeach; ?>
    <?php if (!$mediaRows): ?><p class="ssp-admin-media-picker-empty" data-media-picker-empty>No public images yet. Upload an image to the media library, then return here.</p><?php endif; ?>
  </div>
  <div class="ssp-admin-media-picker-foot"><span class="small muted" data-media-picker-count><?= count($mediaRows) ?> images available</span><button class="btn btn-sm" type="button" data-media-picker-more hidden>Load more</button><label class="btn btn-primary btn-sm ssp-media-picker-upload"><span>＋ Upload image</span><input type="file" accept="image/*" data-media-picker-upload></label><a class="btn btn-sm" href="/admin/media?category=images" target="_blank" rel="noopener">Manage library ↗</a></div>
</dialog>

  <section class="ssp-admin-block-library" aria-labelledby="ssp-block-library-title">
    <div class="ssp-admin-block-library-head"><div><span class="ssp-admin-kicker">BUILD YOUR PAGE</span><h3 id="ssp-block-library-title">Add a section</h3><p>Choose a ready-made section, then edit its content on the canvas.</p></div></div>
    <?php $blockDescriptions = ['hero' => 'A strong opening with a headline, image and calls to action.', 'about' => 'A story section with key points, a button and a framed image.', 'text' => 'Editorial copy, stories and rich page content.', 'image' => 'A full-width image with accessible alt text and caption.', 'gallery' => 'A responsive collection of approved images and captions.', 'features' => 'A structured list of benefits or key points.', 'stats' => 'Show measurable outcomes and key numbers.', 'quote' => 'Highlight a testimonial or important statement.', 'formats' => 'Showcase learning formats and delivery options.', 'courses' => 'Feature published courses from your catalogue.', 'products' => 'Highlight products from your store.', 'faq' => 'Answer common questions in an expandable list.', 'testimonials' => 'Display real student feedback and quotes.', 'cta' => 'A focused action panel that moves visitors forward.', 'contact' => 'A contact section with the platform contact form.']; ?>
    <?php $blockCategories = ['hero' => 'content', 'about' => 'content', 'text' => 'content', 'image' => 'media', 'gallery' => 'media', 'features' => 'content', 'stats' => 'proof', 'quote' => 'proof', 'formats' => 'commerce', 'courses' => 'commerce', 'products' => 'commerce', 'faq' => 'content', 'testimonials' => 'proof', 'cta' => 'content', 'contact' => 'content']; ?>
    <div class="ssp-admin-block-library-tools"><label class="field"><span class="sr-only">Search sections</span><input type="search" data-block-search placeholder="Search sections…" aria-label="Search sections"></label><div class="ssp-admin-block-filters" role="group" aria-label="Filter section categories"><button type="button" class="btn btn-sm is-active" data-block-category-filter="all" aria-pressed="true">All</button><button type="button" class="btn btn-sm" data-block-category-filter="content" aria-pressed="false">Content</button><button type="button" class="btn btn-sm" data-block-category-filter="media" aria-pressed="false">Media</button><button type="button" class="btn btn-sm" data-block-category-filter="commerce" aria-pressed="false">Commerce</button><button type="button" class="btn btn-sm" data-block-category-filter="proof" aria-pressed="false">Proof</button></div></div>
    <div class="ssp-admin-block-library-grid">
    <?php foreach ($types as $k => $t): ?><form method="post" action="/admin/pages/<?= $pid ?>/blocks" class="ssp-admin-block-choice" draggable="true" data-cms-block-choice data-block-type="<?= e($k) ?>" data-block-category="<?= e($blockCategories[$k] ?? 'content') ?>" data-block-label="<?= e(strtolower($t['label'] . ' ' . ($blockDescriptions[$k] ?? ''))) ?>"><?= csrf_field() ?><input type="hidden" name="type" value="<?= e($k) ?>"><span class="ssp-admin-block-choice-preview" data-preview-type="<?= e($k) ?>" aria-hidden="true"><span></span><span></span><span></span></span><strong><?= e($t['label']) ?></strong><p><?= e($blockDescriptions[$k] ?? 'A flexible section for your page.') ?></p><button class="btn btn-sm" type="submit">Add section</button></form><?php endforeach; ?>
    </div>
</section>
  <?php if (!$blocks): ?><?php component('empty', ['title' => 'This page has no blocks yet', 'text' => 'Add a block below to start building.', 'icon' => 'file']); ?><?php endif; ?>
  <?php foreach ($blocks as $i => $b): $schema = $types[$b['block_type']] ?? null; if (!$schema) continue; ?>
    <details class="builder-block ssp-admin-builder-block" draggable="true" data-sortable-block data-block-id="<?= (int) $b['id'] ?>" data-block-type="<?= e($b['block_type']) ?>" id="block-<?= (int) $b['id'] ?>"<?= $openBlock === (int) $b['id'] ? ' open' : '' ?>>
      <summary><span class="ssp-admin-drag-handle" draggable="true" title="Drag to reorder" aria-hidden="true">⠿</span><span class="ssp-admin-block-title"><?= $i + 1 ?>. <?= e($schema['label']) ?></span><span class="tag"><?= e($b['block_type']) ?></span><?= !empty($b['reusable_block_id']) ? '<span class="tag">SHARED</span>' : '' ?></summary>
      <div class="builder-body ssp-admin-builder-body">
        <form method="post" action="/admin/pages/<?= $pid ?>/blocks/<?= (int) $b['id'] ?>" data-autosave-block novalidate><?= csrf_field() ?><p class="ssp-admin-autosave-status small muted" data-autosave-status aria-live="polite">Changes save automatically</p>
          <?php foreach ($schema['fields'] as $name => $f): ?>
            <?php if ($f['type'] === 'items'): $rows = $b['content'][$name] ?? []; $rows = array_merge($rows, array_fill(0, max(2, 3 - count($rows)), [])); ?>
              <fieldset style="border:0;padding:0;margin:0 0 1rem"><legend class="label"><?= e($f['label']) ?> <span class="small muted">(leave a row empty to skip it, up to <?= (int) $f['max_items'] ?>)</span></legend>
              <?php foreach ($rows as $ri => $row): ?><div class="item-row"><?php foreach ($f['fields'] as $sn => $sf): echo $renderField($sn, $sf, $row[$sn] ?? '', 'c[' . $name . '][' . $ri . ']', (int) $b['id']); endforeach; ?></div><?php endforeach; ?></fieldset>
            <?php else: echo $renderField($name, $f, $b['content'][$name] ?? '', 'c', (int) $b['id']); endif; ?>
          <?php endforeach; ?>
          <button class="btn btn-primary btn-sm" type="submit">Save block</button>
        </form>
        <form class="ssp-admin-reusable-save" method="post" action="/admin/pages/<?= $pid ?>/blocks/<?= (int) $b['id'] ?>/reuse"><?= csrf_field() ?>
          <div class="field"><label for="reuse-name-<?= (int) $b['id'] ?>">Reusable block name</label><input id="reuse-name-<?= (int) $b['id'] ?>" type="text" name="name" maxlength="100" required value="<?= e($b['reusable_name'] ?? '') ?>" placeholder="e.g. Site-wide contact strip"></div>
          <button class="btn btn-sm" type="submit"><?= !empty($b['reusable_block_id']) ? 'Save shared name' : 'Save as reusable' ?></button>
          <?php if (!empty($b['reusable_block_id'])): ?><p class="help">This block is shared. Content edits update every page that uses it.</p><?php endif; ?>
        </form>
        <div class="actions" style="margin-top:1rem;border-top:1px dashed var(--line-strong);padding-top:1rem">
          <form method="post" action="/admin/pages/<?= $pid ?>/blocks/<?= (int) $b['id'] ?>/duplicate"><?= csrf_field() ?><button class="btn btn-sm" type="submit" data-no-loading>Duplicate</button></form>
          <form method="post" action="/admin/pages/<?= $pid ?>/blocks/<?= (int) $b['id'] ?>/move"><?= csrf_field() ?><input type="hidden" name="dir" value="up"><button class="btn btn-sm" type="submit" data-no-loading<?= $i === 0 ? ' disabled' : '' ?>>Move up</button></form>
          <form method="post" action="/admin/pages/<?= $pid ?>/blocks/<?= (int) $b['id'] ?>/move"><?= csrf_field() ?><input type="hidden" name="dir" value="down"><button class="btn btn-sm" type="submit" data-no-loading<?= $i === count($blocks) - 1 ? ' disabled' : '' ?>>Move down</button></form>
          <form method="post" action="/admin/pages/<?= $pid ?>/blocks/<?= (int) $b['id'] ?>/delete" data-confirm="Remove this block from the draft?"><?= csrf_field() ?><button class="btn btn-sm btn-danger" type="submit" data-no-loading>Remove</button></form>
        </div>
      </div>
    </details>
  <?php endforeach; ?>
  
</div>
<aside class="stack ssp-admin-page-builder-aside">
  <section class="ssp-admin-live-preview" aria-label="Live page preview">
<div class="ssp-admin-preview-toolbar"><div><strong>Live preview</strong><span class="small muted" data-preview-status aria-live="polite">Draft · refreshes when you save or reorder</span></div><div class="actions" role="group" aria-label="Preview size">
<button class="btn btn-sm" type="button" data-cms-history-action="undo" data-cms-history-url="/admin/pages/<?= $pid ?>"<?= empty($draftHistory['can_undo']) ? ' disabled' : '' ?> title="Undo last edit">Undo</button><button class="btn btn-sm" type="button" data-cms-history-action="redo" data-cms-history-url="/admin/pages/<?= $pid ?>"<?= empty($draftHistory['can_redo']) ? ' disabled' : '' ?> title="Redo last undone edit">Redo</button><button class="btn btn-sm is-active" type="button" data-preview-width="desktop" aria-pressed="true">Desktop</button><button class="btn btn-sm" type="button" data-preview-width="tablet" aria-pressed="false">Tablet</button><button class="btn btn-sm" type="button" data-preview-width="mobile" aria-pressed="false">Mobile</button><button class="btn btn-sm" type="button" data-preview-refresh aria-label="Refresh preview">↻</button>
</div></div><div class="ssp-admin-preview-stage" data-preview-stage data-viewport="desktop"><iframe src="/admin/pages/<?= $pid ?>/preview" title="Live draft preview of <?= e($page['title']) ?>" loading="lazy"></iframe></div></section>
  <form class="card" method="post" action="/admin/pages/<?= $pid ?>" novalidate><?= csrf_field() ?><h3>Page details</h3>
    <?= form_field('title', 'Title', ['required' => true, 'value' => $page['title']]) ?>
    <?php if ($page['page_type'] !== 'home'): ?><?= form_field('slug', 'Address', ['required' => true, 'value' => $page['slug']]) ?><?php else: ?><input type="hidden" name="slug" value="<?= e($page['slug']) ?>"><?php endif; ?>
    <?= form_field('seo_title', 'Search title', ['value' => $page['seo_title'] ?? '', 'maxlength' => 70]) ?>
    <?= form_field('seo_description', 'Search description', ['type' => 'textarea', 'rows' => 3, 'maxlength' => 170, 'value' => $page['seo_description'] ?? '']) ?>
    <button class="btn btn-sm btn-primary" type="submit">Save details</button></form>
  <div class="card"><h3>Published versions</h3>
    <?php if ($revisions): ?><ul class="stack ssp-admin-revision-list"><?php foreach ($revisions as $rv): ?><li><span class="small">#<?= (int) $rv['revision_number'] ?> · <?= e(local_time($rv['created_at'], 'j M, H:i')) ?><?= (int) $page['published_revision_id'] === (int) $rv['id'] ? ' <span class="badge badge-success">Live</span>' : '' ?></span>
      <form method="post" action="/admin/pages/<?= $pid ?>/restore/<?= (int) $rv['id'] ?>" data-confirm="Replace the current draft with this version?"><?= csrf_field() ?><button class="btn btn-sm" type="submit" data-no-loading>Load into draft</button></form></li><?php endforeach; ?></ul>
    <?php else: ?><p class="muted small">Nothing published yet.</p><?php endif; ?></div>
  <div class="card ssp-admin-reusable-library"><h3>Reusable blocks</h3><p class="muted small">Shared content updates every published page that uses the block.</p>
    <?php if ($reusableBlocks): ?><ul class="stack"><?php foreach ($reusableBlocks as $shared): ?><li class="ssp-admin-reusable-item"><div><strong><?= e($shared['name']) ?></strong><p class="small muted"><?= e($types[$shared['block_type']]['label'] ?? $shared['block_type']) ?> · <?= (int) $shared['usage_count'] ?> uses</p></div>
      <div class="actions"><form method="post" action="/admin/pages/<?= $pid ?>/reusable-blocks/<?= (int) $shared['id'] ?>"><?= csrf_field() ?><button class="btn btn-sm" type="submit">Add</button></form>
      <form method="post" action="/admin/pages/<?= $pid ?>/reusable-blocks/<?= (int) $shared['id'] ?>/delete" data-confirm="Remove this shared block from the library? Existing pages will keep their latest content."><?= csrf_field() ?><button class="btn btn-sm btn-danger" type="submit" data-no-loading>Delete</button></form></div></li><?php endforeach; ?></ul><?php else: ?><p class="small muted">Save a page block to the library to reuse it elsewhere.</p><?php endif; ?>
  </div>
  <?php if ($page['page_type'] !== 'home'): ?><form method="post" action="/admin/pages/<?= $pid ?>/delete" data-confirm="Delete this page permanently?"><?= csrf_field() ?><button class="btn btn-sm btn-danger" type="submit" data-no-loading>Delete page</button></form><?php endif; ?>
</aside>
</div>
