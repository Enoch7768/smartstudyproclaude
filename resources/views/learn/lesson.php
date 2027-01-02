<div class="ssp-lesson-page">
<?php $base = '/learn/' . e($course['slug']) . '/' . e($lesson['slug']); ?>
<header class="ssp-lesson-heading">
  <div class="ssp-lesson-context"><span><?= e($lesson['section_title']) ?></span><span aria-hidden="true">/</span><a href="/courses/<?= e($course['slug']) ?>"><?= e($course['title']) ?></a></div>
  <span class="ssp-lesson-type"><?= e(ucfirst($lesson['content_type'])) ?><?= !empty($lesson['duration_minutes']) ? ' · ' . (int) $lesson['duration_minutes'] . ' min' : '' ?></span>
  <h1><?= e($lesson['title']) ?></h1>
  <?php if (!$canTrack): ?><div class="alert alert-info"><?= icon('info') ?><div>You are viewing this lesson as a preview. <a href="/courses/<?= e($course['slug']) ?>">Enrol</a> to track progress.</div></div><?php endif; ?>
</header>
<section class="ssp-lesson-stage" aria-label="Lesson material">
<?php switch ($lesson['content_type']):
  case 'video': if ($media): ?><div class="ssp-media-viewer" data-ssp-viewer data-viewer="video"><div class="ssp-viewer-screen ssp-viewer-screen-video"><video controls preload="none" playsinline tabindex="0" controlsList="nodownload noremoteplayback" disablepictureinpicture disableRemotePlayback oncontextmenu="return false" src="<?= $base ?>/media" aria-label="<?= e($lesson['title']) ?>"></video></div><div class="ssp-viewer-toolbar" data-viewer-controls></div><p class="ssp-viewer-status" data-viewer-status role="status"></p></div><?php endif; break;
  case 'audio': if ($media): ?><div class="ssp-media-viewer" data-ssp-viewer data-viewer="audio"><div class="ssp-viewer-screen"><div class="ssp-audio-stage"><span class="ssp-audio-mark"><?= icon('audio-lines') ?></span><div><p><?= e($lesson['title']) ?></p></div><audio controls preload="none" tabindex="0" controlsList="nodownload noremoteplayback" disableRemotePlayback src="<?= $base ?>/media" oncontextmenu="return false"></audio></div></div><div class="ssp-viewer-toolbar" data-viewer-controls></div><p class="ssp-viewer-status" data-viewer-status role="status"></p></div><?php endif; break;
  case 'image': if ($media): ?><div class="ssp-media-viewer" data-ssp-viewer data-viewer="image"><div class="ssp-image-screen"><img src="<?= $base ?>/media" alt="<?= e($media['alt_text'] ?: $lesson['title']) ?>" draggable="false" oncontextmenu="return false"></div><div class="ssp-viewer-toolbar ssp-image-tools"><button class="ssp-viewer-btn" type="button" data-zoom-out>−</button><span class="ssp-viewer-time" data-zoom-label>100%</span><button class="ssp-viewer-btn" type="button" data-zoom-in>+</button><button class="ssp-viewer-btn" type="button" data-zoom-fit>Reset</button></div><p class="ssp-viewer-status" data-viewer-status role="status"></p></div><?php endif; break;
  case 'document':
  case 'resource': if ($media): ?>
    <?php if ($media['extension'] === 'pdf'): ?><div class="ssp-media-viewer" data-ssp-viewer data-viewer="pdf" data-src="<?= $base ?>/media"><div class="ssp-pdf-screen"><canvas aria-label="<?= e($lesson['title']) ?>"></canvas></div><div class="ssp-viewer-toolbar ssp-pdf-tools"><button class="ssp-viewer-btn" type="button" data-page-prev>Previous</button><label class="ssp-viewer-time">Page <input data-page-input type="number" min="1" value="1" aria-label="PDF page number"></label><span class="ssp-viewer-time" data-page-label>of …</span><button class="ssp-viewer-btn" type="button" data-page-next>Next</button><button class="ssp-viewer-btn" type="button" data-zoom-out>−</button><span class="ssp-viewer-time" data-zoom-label>115%</span><button class="ssp-viewer-btn" type="button" data-zoom-in>+</button><button class="ssp-viewer-btn" type="button" data-zoom-fit>Fit width</button><button class="ssp-viewer-btn" type="button" data-pdf-fullscreen>Full screen</button></div><p class="ssp-viewer-status" data-viewer-status role="status">Opening protected document…</p></div>
    <?php elseif (in_array($media['extension'], ['png', 'jpg', 'jpeg', 'webp', 'gif', 'bmp', 'avif', 'tif', 'tiff', 'heic', 'heif'], true)): ?><div class="ssp-media-viewer" data-ssp-viewer data-viewer="image"><div class="ssp-image-screen"><img src="<?= $base ?>/media" alt="<?= e($media['alt_text'] ?: $lesson['title']) ?>"></div><div class="ssp-viewer-toolbar ssp-image-tools"><button class="ssp-viewer-btn" type="button" data-zoom-out>−</button><span class="ssp-viewer-time" data-zoom-label>100%</span><button class="ssp-viewer-btn" type="button" data-zoom-in>+</button><button class="ssp-viewer-btn" type="button" data-zoom-fit>Reset</button></div><p class="ssp-viewer-status" data-viewer-status role="status"></p></div>
    <?php elseif (in_array($media['extension'], ['txt', 'md', 'csv'], true)): ?><div class="ssp-media-viewer" data-ssp-viewer data-viewer="text" data-src="<?= $base ?>/media"><div class="ssp-text-screen"><pre data-text-content></pre></div><p class="ssp-viewer-status" data-viewer-status role="status">Opening protected document…</p></div>
    <?php else: ?><div class="alert alert-info">This file format is securely stored but does not yet have a safe online preview in this viewer.</div><?php endif; ?>
  <?php endif; break;
  case 'assessment': if ($assessment): ?>
    <div class="ssp-assessment-stage"><h2><?= e($assessment['title']) ?></h2><p>Pass mark <?= (int) $assessment['passing_score'] ?>%<?= $assessment['time_limit_minutes'] ? ' · ' . (int) $assessment['time_limit_minutes'] . ' minute limit' : '' ?><?= $assessment['max_attempts'] ? ' · ' . (int) $assessment['max_attempts'] . ' attempts' : '' ?></p>
    <?php if ($canTrack): ?><form method="post" action="/dashboard/assessments/<?= (int) $assessment['id'] ?>/start"><?= csrf_field() ?><button class="btn btn-primary" type="submit">Start assessment <?= icon('arrow') ?></button></form><?php endif; ?></div>
  <?php endif; break;
endswitch; ?>
</section>
<?php if (!empty($lesson['content'])): ?><article class="ssp-lesson-reading"><div class="prose"><?= markup($lesson['content']) ?></div></article><?php endif; ?>
<?php if ($canTrack): ?>
  <aside class="ssp-lesson-ai-help" aria-label="AI lesson help">
    <div class="ssp-lesson-ai-mark" aria-hidden="true">AI</div>
    <div><p class="ssp-lesson-ai-kicker">YOUR LESSON COMPANION</p><h2>Need a hand with this lesson?</h2><p>Ask a question, get a simpler explanation, or work through an example — without leaving this page.</p></div>
    <button class="btn btn-primary" type="button" data-lesson-ai-open aria-haspopup="dialog" aria-controls="lesson-ai-panel">Ask AI about this lesson <?= icon('arrow') ?></button>
  </aside>
  <button class="ssp-lesson-ai-launcher" type="button" data-lesson-ai-launcher data-lesson-ai-open aria-label="Open your lesson AI tutor"><span class="ssp-lesson-ai-launcher-mark" aria-hidden="true">✦</span><span>Ask AI</span><span class="ssp-lesson-ai-launcher-dot" aria-hidden="true"></span></button>
  <section class="ssp-lesson-ai-panel" id="lesson-ai-panel" data-lesson-ai hidden role="dialog" aria-modal="false" aria-labelledby="lesson-ai-title">
    <header class="ssp-lesson-ai-panel-head">
      <div class="ssp-lesson-ai-avatar" aria-hidden="true">✦</div>
      <div><p class="ssp-lesson-ai-kicker">SMARTSTUDYPRO · LESSON TUTOR</p><h2 id="lesson-ai-title">Your learning companion</h2><p>Grounded in “<?= e($lesson['title']) ?>”</p></div>
      <div class="ssp-lesson-ai-head-actions"><button type="button" class="ssp-lesson-ai-new" data-lesson-ai-new title="Start a new conversation">New chat</button><button type="button" class="ssp-lesson-ai-close" data-lesson-ai-close aria-label="Close lesson tutor">×</button></div>
    </header>
    <div class="ssp-lesson-ai-log" data-lesson-ai-log aria-live="polite" aria-relevant="additions">
      <div class="ssp-lesson-ai-welcome"><div class="ssp-lesson-ai-welcome-icon" aria-hidden="true">✦</div><p class="ssp-lesson-ai-kicker">YOUR PERSONAL LESSON TUTOR</p><h3>Let’s make this click.</h3><p>Ask about anything in this lesson. I can explain it simply, walk through an example, or help you practise.</p></div>
    </div>
    <div class="ssp-lesson-ai-prompts" aria-label="Suggested questions">
      <button type="button" data-lesson-ai-prompt="Explain the main idea of this lesson in simple terms.">Explain simply</button>
      <button type="button" data-lesson-ai-prompt="Give me a practical example of the main concept in this lesson.">Give me an example</button>
      <button type="button" data-lesson-ai-prompt="Quiz me on this lesson one question at a time.">Quiz me</button>
    </div>
    <form class="ssp-lesson-ai-form" data-lesson-ai-form data-course-id="<?= (int) $course['id'] ?>" data-lesson-id="<?= (int) $lesson['id'] ?>" data-csrf="<?= e(csrf_token()) ?>">
      <label class="sr-only" for="lesson-ai-input">Ask a question about this lesson</label>
      <textarea id="lesson-ai-input" data-lesson-ai-input rows="1" maxlength="4000" placeholder="Message your lesson tutor…" required></textarea>
      <button class="btn btn-primary" type="submit" data-lesson-ai-send aria-label="Send message">Send</button>
    </form>
    <p class="ssp-lesson-ai-footnote" data-lesson-ai-status>Answers use this lesson's available text and notes. AI can make mistakes, so check important details against your course material.</p>
  </section>
<?php endif; ?>
<footer class="lesson-nav no-print">
  <div class="ssp-lesson-prev"><?php if ($prev): ?><a class="btn" href="/learn/<?= e($course['slug']) ?>/<?= e($prev['slug']) ?>"><?= icon('back') ?> Previous lesson</a><?php endif; ?></div>
  <div class="ssp-lesson-actions">
    <?php if ($canTrack): ?>
      <form method="post" action="<?= $base ?>/bookmark"><?= csrf_field() ?><button class="btn" type="submit" data-no-loading aria-pressed="<?= $bookmarked ? 'true' : 'false' ?>"><?= icon('bookmark') ?> <?= $bookmarked ? 'Saved' : 'Save lesson' ?></button></form>
      <?php if ($lesson['content_type'] !== 'assessment'): ?>
        <?php if ($done): ?><span class="badge badge-success">Completed</span><form method="post" action="<?= $base ?>/complete"><?= csrf_field() ?><input type="hidden" name="undo" value="1"><button class="btn btn-ghost btn-sm" type="submit" data-no-loading>Undo</button></form>
        <?php else: ?><form method="post" action="<?= $base ?>/complete"><?= csrf_field() ?><input type="hidden" name="go_next" value="<?= $next ? '1' : '0' ?>"><button class="btn btn-primary" type="submit"><?= $next ? 'Complete & continue' : 'Complete lesson' ?></button></form><?php endif; ?>
      <?php endif; ?>
    <?php endif; ?>
    <?php if ($next): ?><a class="btn ssp-lesson-next" href="/learn/<?= e($course['slug']) ?>/<?= e($next['slug']) ?>">Next lesson <?= icon('arrow') ?></a><?php endif; ?>
  </div>
</footer>
</div>