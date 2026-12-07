<section class="section tight page-banner ssp-page-title"><div class="container">
  <nav class="breadcrumbs" aria-label="Breadcrumb"><ol><li><a href="/">Home</a></li><li><?= e($entry['collection_name']) ?></li><li aria-current="page"><?= e($entry['title']) ?></li></ol></nav>
  <p class="eyebrow"><?= e($entry['collection_name']) ?></p>
  <h1><?= e($entry['title']) ?></h1>
  <?php if ($entry['summary'] !== ''): ?><p class="lead muted read"><?= e($entry['summary']) ?></p><?php endif; ?>
</div></section>
<section class="section"><div class="container read ssp-collection-entry-content">
  <?php foreach ($entry['field_schema'] as $field): $value = $entry['fields'][$field['id']] ?? ''; if ($value === '' || $value === false || $value === null) continue; ?>
    <section class="ssp-collection-field"><h2><?= e($field['label']) ?></h2>
      <?php if ($field['type'] === 'url'): ?><p><a href="<?= e($value) ?>" target="_blank" rel="noopener noreferrer"><?= e($value) ?></a></p>
      <?php elseif ($field['type'] === 'boolean'): ?><p><?= $value ? 'Yes' : 'No' ?></p>
      <?php else: ?><p><?= nl2br(e((string) $value)) ?></p><?php endif; ?>
    </section>
  <?php endforeach; ?>
  <p class="muted small">Part of <a href="/collections/<?= e($entry['collection_slug']) ?>"><?= e($entry['collection_name']) ?></a>.</p>
</div></section>