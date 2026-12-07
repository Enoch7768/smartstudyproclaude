<?php $editing = !empty($entry['id']); ?>
<header class="ssp-admin-index-head"><div><a class="small muted" href="/admin/collections/<?= (int) $collection['id'] ?>">← <?= e($collection['name']) ?></a><span class="ssp-admin-kicker">CONTENT / ENTRY</span><h1><?= $editing ? 'Edit entry' : 'New entry' ?></h1><p>Write and publish an item in <?= e($collection['name']) ?>.</p></div></header>
<form method="post" action="<?= $editing ? '/admin/collections/' . (int) $collection['id'] . '/entries/' . (int) $entry['id'] : '/admin/collections/' . (int) $collection['id'] . '/entries' ?>" class="card ssp-collection-entry-form">
  <?= csrf_field() ?>
  <div class="form-grid">
    <label class="field"><span>Title</span><input name="title" value="<?= e($entry['title']) ?>" required maxlength="160"></label>
    <label class="field"><span>URL slug</span><input name="slug" value="<?= e($entry['slug']) ?>" maxlength="100" placeholder="generated-from-title"></label>
    <label class="field"><span>Summary</span><textarea name="summary" rows="2" maxlength="240"><?= e($entry['summary']) ?></textarea></label>
    <label class="field"><span>Status</span><select name="status"><option value="draft"<?= $entry['status'] === 'draft' ? ' selected' : '' ?>>Draft</option><option value="published"<?= $entry['status'] === 'published' ? ' selected' : '' ?>>Published</option></select></label>
  </div>
  <?php foreach ($collection['fields'] as $field): $value = $entry['fields'][$field['id']] ?? ''; ?>
    <label class="field ssp-collection-entry-field"><span><?= e($field['label']) ?><?= !empty($field['required']) ? ' *' : '' ?></span>
      <?php if ($field['type'] === 'textarea'): ?><textarea name="fields[<?= e($field['id']) ?>]" rows="5" maxlength="4000"<?= !empty($field['required']) ? ' required' : '' ?>><?= e((string) $value) ?></textarea>
      <?php elseif ($field['type'] === 'boolean'): ?><select name="fields[<?= e($field['id']) ?>]"><option value="0"<?= !$value ? ' selected' : '' ?>>No</option><option value="1"<?= $value ? ' selected' : '' ?>>Yes</option></select>
      <?php else: ?><input type="<?= e(in_array($field['type'], ['number','url','date'], true) ? $field['type'] : 'text') ?>" name="fields[<?= e($field['id']) ?>]" value="<?= e((string) $value) ?>" maxlength="4000"<?= !empty($field['required']) ? ' required' : '' ?>><?php endif; ?>
    </label>
  <?php endforeach; ?>
  <div class="row between ssp-collection-form-actions"><a class="btn" href="/admin/collections/<?= (int) $collection['id'] ?>">Cancel</a><button class="btn btn-primary" type="submit"><?= $editing ? 'Save entry' : 'Create entry' ?></button></div>
</form>
<?php if ($editing): ?><form method="post" action="/admin/collections/<?= (int) $collection['id'] ?>/entries/<?= (int) $entry['id'] ?>/delete" data-confirm="Delete this entry permanently?"><?= csrf_field() ?><button class="btn btn-sm danger" type="submit">Delete entry</button></form><?php endif; ?>