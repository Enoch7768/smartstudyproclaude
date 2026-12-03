<div class="page-head"><h1>Live sessions</h1></div>
<?php if (!$sessions): ?><?php component('empty', ['title' => 'No sessions scheduled', 'text' => 'Sessions for your live online, in-person and hybrid courses appear here.', 'icon' => 'calendar']); ?>
<?php else: ?><div class="stack"><?php foreach ($sessions as $s): $past = $s['ends_at'] < \App\Support\Clock::nowUtc(); $mine = in_array($s['my_status'], ['registered', 'attended'], true); $full = $s['capacity'] !== null && (int) $s['taken'] >= (int) $s['capacity']; ?>
  <div class="card">
    <div class="row between" style="align-items:flex-start">
      <div>
        <span class="tag"><?= e(\App\Services\LiveSessionService::PLATFORMS[$s['platform']]) ?></span> <?= $past ? status_badge('completed') : status_badge($s['status']) ?>
        <h3 style="margin:.5rem 0 .25rem"><?= e($s['title']) ?></h3>
        <p class="small muted" style="margin:0"><?= e($s['course_title']) ?></p>
        <p style="margin:.5rem 0 0"><?= icon('calendar') ?> <?= e(local_time($s['starts_at'], 'D j M Y, H:i')) ?> – <?= e(local_time($s['ends_at'], 'H:i')) ?> <span class="muted small">(<?= e($s['timezone']) ?>)</span></p>
        <?php if ($s['platform'] === 'physical'): ?><p style="margin:.25rem 0 0"><?= icon('pin') ?> <?= e($s['venue_name']) ?><?= $s['venue_address'] ? ', ' . e($s['venue_address']) : '' ?></p><?php endif; ?>
        <?php if ($s['description']): ?><p class="small muted" style="margin:.5rem 0 0"><?= e($s['description']) ?></p><?php endif; ?>
      </div>
      <div class="actions">
        <?php if (!$past && $s['can_see_link']): ?><a class="btn btn-primary" href="<?= e($s['meeting_url']) ?>" target="_blank" rel="noopener noreferrer">Join session</a><?php endif; ?>
        <?php if (!$past && $mine): ?><form method="post" action="/dashboard/sessions/<?= (int) $s['id'] ?>/cancel"><?= csrf_field() ?><button class="btn btn-sm" type="submit">Cancel registration</button></form>
        <?php elseif (!$past && $s['status'] === 'scheduled'): ?><form method="post" action="/dashboard/sessions/<?= (int) $s['id'] ?>/register"><?= csrf_field() ?><button class="btn" type="submit"<?= $full ? ' disabled' : '' ?>><?= $full ? 'Session full' : 'Register' ?></button></form><?php endif; ?>
        <?php if ($mine): ?><?= status_badge($s['my_status']) ?><?php endif; ?>
      </div>
    </div>
  </div>
<?php endforeach; ?></div><?php endif; ?>
