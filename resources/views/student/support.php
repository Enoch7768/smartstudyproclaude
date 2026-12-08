<div class="page-head ssp-student-page-head"><div><p class="eyebrow">SMARTSTUDYPRO · STUDENT SERVICES</p><h1>Academic support</h1><p class="muted">Get focused help with homework, science projects and academic challenges.</p></div><a class="btn btn-primary" href="/dashboard/support/new"><?= icon('plus') ?> New request</a></div>
<?php if (!$requests): ?>
  <?php component('empty', ['title' => 'No support requests yet', 'text' => 'When you need a hand, send us the details and keep the whole conversation here.', 'icon' => 'messages-square', 'action_url' => '/dashboard/support/new', 'action_label' => 'Request support']); ?>
<?php else: ?>
  <div class="stack">
    <?php foreach ($requests as $item): ?>
      <article class="card ssp-support-card">
        <div class="row between" style="align-items:flex-start;gap:1rem">
          <div class="stack" style="gap:.35rem;min-width:0">
            <span class="small muted"><?= e(str_replace('_', ' ', ucfirst($item['category']))) ?> · <?= e($item['subject_area']) ?></span>
            <h2 style="margin:0;font-size:1.1rem"><a href="/dashboard/support/<?= e($item['public_id']) ?>"><?= e($item['title']) ?></a></h2>
            <span class="small muted">Updated <?= e(local_time($item['updated_at'], 'j M Y, H:i')) ?></span>
          </div>
          <?= status_badge($item['status']) ?>
        </div>
        <div class="row between" style="margin-top:1rem">
          <span class="small muted"><?= (int) $item['message_count'] ?> conversation message(s)<?php if ((int) $item['open_quotes']): ?> · Quote awaiting your decision<?php endif; ?></span>
          <a class="btn btn-sm" href="/dashboard/support/<?= e($item['public_id']) ?>">Open request</a>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
<?php endif; ?>
