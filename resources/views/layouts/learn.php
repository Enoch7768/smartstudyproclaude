<?php \App\Core\View::set('noindex', true); ?>
<!doctype html>
<html lang="en" data-theme="light">
<head>
<?php component('head'); ?>
<link rel="stylesheet" href="<?= e(asset('css/media-viewer.css')) ?>">
</head>
<body>
<a class="skip-link" href="#main">Skip to main content</a>
<div class="learn-shell ssp-learn-shell">
  <aside class="learn-side ssp-learn-side" id="learn-side" aria-label="Course contents">
    <header>
      <a class="brand learn-brand" href="/" aria-label="SmartStudyPro home"><img src="<?= e(asset('images/smartstudypro-logo.png')) ?>" alt="SmartStudyPro" width="176" height="52"></a>
      <a class="small" href="/dashboard/courses"><?= icon('back') ?> My courses</a>
      <h2 style="font-size:1.15rem;margin:.5rem 0"><?= e($course['title']) ?></h2>
      <?php if (!empty($enrollment)): ?>
        <?= progress_bar((int) $percent, 'Course progress') ?>
        <p class="small muted" style="margin:.4rem 0 0"><?= (int) $percent ?>% complete</p>
      <?php else: ?><p class="small muted" style="margin:.4rem 0 0">Preview mode</p><?php endif; ?>
    </header>
    <nav aria-label="Lessons">
      <?php foreach ($curriculum as $section): ?>
        <div class="sec"><?= e($section['title']) ?></div>
        <ol>
          <?php foreach ($section['lessons'] as $l): $done = ($progress[(int) $l['id']] ?? '') === 'completed'; $locked = empty($enrollment) && !(int) $l['is_preview'] && (current_user()['role'] ?? '') !== 'admin'; ?>
            <li><a href="/learn/<?= e($course['slug']) ?>/<?= e($l['slug']) ?>"<?= (int) $l['id'] === (int) ($lesson['id'] ?? 0) ? ' class="is-current" aria-current="page"' : '' ?>>
              <span class="step-dot<?= $done ? ' done' : '' ?>"><?= $done ? icon('check') : '' ?></span>
              <span><?= e($l['title']) ?><?= $locked ? ' ' . icon('lock') : '' ?><br><small class="muted"><?= e(ucfirst($l['content_type'])) ?><?= $l['duration_minutes'] ? ' · ' . (int) $l['duration_minutes'] . ' min' : '' ?></small></span>
            </a></li>
          <?php endforeach; ?>
        </ol>
      <?php endforeach; ?>
    </nav>
  </aside>
  <div class="learn-main">
    <div class="learn-bar ssp-learn-bar">
      <button type="button" class="icon-btn sidebar-toggle" data-sidebar-toggle aria-controls="learn-side" aria-expanded="false" aria-label="Course contents"><?= icon('menu') ?></button>
      <span class="grow small muted"><?= e($course['title']) ?></span>
      <button type="button" class="icon-btn" data-theme-toggle aria-label="Switch colour theme"><span class="theme-moon"><?= icon('moon') ?></span><span class="theme-sun"><?= icon('sun') ?></span></button>
      <?php if (!empty($enrollment)): ?><button class="btn btn-sm" type="button" data-lesson-ai-open aria-controls="lesson-ai-panel" aria-haspopup="dialog"><?= icon('message') ?> Ask AI</button><?php endif; ?>
    </div>
    <main id="main" class="learn-content ssp-learn-content"><?= $content ?></main>
  </div>
</div>
<?php component('flash'); component('confirm'); ?>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<script src="<?= e(asset('js/markdown-renderer.js')) ?>" defer></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js" defer></script>
<script src="<?= e(asset('js/media-viewer.js')) ?>" defer></script>
<?php foreach ((array) \App\Core\View::get('scripts', []) as $s): ?><script src="<?= e(asset($s)) ?>" defer></script><?php endforeach; ?>
</body>
</html>
