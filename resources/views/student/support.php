<section class="ssp-support-hub" aria-labelledby="support-heading">
  <header class="ssp-support-hero">
    <div class="ssp-support-hero-copy">
      <span class="ssp-support-kicker">STUDENT SERVICES · YOUR SUPPORT SPACE</span>
      <h1 id="support-heading">Academic support</h1>
      <p>Get a real person on your side. Share what you're working on, follow updates and keep every reply in one place.</p>
      <a class="ssp-support-primary" href="/dashboard/support/new"><?= icon('plus') ?> Start a support request</a>
    </div>
    <div class="ssp-support-hero-art" aria-hidden="true"><span class="ssp-support-orbit ssp-support-orbit-one"></span><span class="ssp-support-orbit ssp-support-orbit-two"></span><span class="ssp-support-art-icon"><?= icon('messages-square') ?></span><span class="ssp-support-art-dot"></span></div>
  </header>
  <?php
    $supportTotal = count($requests);
    $supportActive = count(array_filter($requests, fn ($item) => !in_array($item['status'], ['completed', 'closed'], true)));
    $supportReplies = array_sum(array_map(fn ($item) => (int) $item['message_count'], $requests));
    $supportQuotes = array_sum(array_map(fn ($item) => (int) $item['open_quotes'], $requests));
  ?>
  <div class="ssp-support-stats" aria-label="Your support overview">
    <article class="ssp-support-stat"><span class="ssp-support-stat-icon"><?= icon('inbox') ?></span><div><strong><?= $supportTotal ?></strong><span>Total requests</span></div></article>
    <article class="ssp-support-stat"><span class="ssp-support-stat-icon"><?= icon('clock') ?></span><div><strong><?= $supportActive ?></strong><span>In progress</span></div></article>
    <article class="ssp-support-stat"><span class="ssp-support-stat-icon"><?= icon('messages-square') ?></span><div><strong><?= $supportReplies ?></strong><span>Conversation messages</span></div></article>
    <article class="ssp-support-stat"><span class="ssp-support-stat-icon"><?= icon('receipt') ?></span><div><strong><?= $supportQuotes ?></strong><span>Quotes to review</span></div></article>
  </div>
  <div class="ssp-support-section-head"><div><span class="ssp-support-kicker">YOUR ACTIVITY</span><h2>Your requests</h2><p>Every request and team response, all together.</p></div><?php if ($requests): ?><a class="ssp-support-secondary" href="/dashboard/support/new"><?= icon('plus') ?> New request</a><?php endif; ?></div>
  <?php if (!$requests): ?>
    <section class="ssp-support-empty"><span class="ssp-support-empty-icon"><?= icon('message-circle') ?></span><h3>Your support space starts here</h3><p>No requests yet. Tell us what you're working on and our team will pick it up from the admin support desk.</p><a class="ssp-support-primary" href="/dashboard/support/new">Create your first request <?= icon('arrow-right') ?></a></section>
  <?php else: ?>
    <div class="ssp-support-list">
      <?php foreach ($requests as $item): ?>
        <article class="ssp-support-request">
          <div class="ssp-support-request-mark"><?= icon($item['category'] === 'science_project' ? 'flask-conical' : ($item['category'] === 'homework_help' ? 'book-open' : 'compass')) ?></div>
          <div class="ssp-support-request-main">
            <div class="ssp-support-request-meta"><span><?= e(str_replace('_', ' ', ucfirst($item['category']))) ?></span><span class="ssp-support-meta-dot"></span><span><?= e($item['subject_area']) ?></span><span class="ssp-support-request-id">#<?= e($item['public_id']) ?></span></div>
            <h3><a href="/dashboard/support/<?= e($item['public_id']) ?>"><?= e($item['title']) ?></a></h3>
            <p class="ssp-support-request-updated">Updated <?= e(local_time($item['updated_at'], 'j M Y, H:i')) ?></p>
            <div class="ssp-support-request-foot"><span><?= icon('messages-square') ?> <?= (int) $item['message_count'] ?> messages</span><?php if ((int) $item['open_quotes']): ?><span class="ssp-support-quote-alert"><?= icon('receipt') ?> Quote awaiting your decision</span><?php endif; ?></div>
          </div>
          <div class="ssp-support-request-action"><?= status_badge($item['status']) ?><a href="/dashboard/support/<?= e($item['public_id']) ?>">View conversation <?= icon('arrow-up-right') ?></a></div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <aside class="ssp-support-help-strip"><span><?= icon('shield-check') ?></span><div><strong>Your conversations stay private</strong><p>Only you and authorised SmartStudyPro administrators can access your requests and attachments.</p></div></aside>
</section>