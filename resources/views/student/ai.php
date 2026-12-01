<div class="page-head ssp-student-page-head"><h1>AI companion</h1><span class="small muted" id="usage" data-used="<?= (int) $used ?>" data-limit="<?= (int) $limit ?>"><?= number_format($used) ?> / <?= number_format($limit) ?> tokens used today</span></div>
<?php if (!$available): ?><div class="alert alert-info"><?= icon('info') ?><div><strong>Not switched on yet</strong>The AI companion needs to be configured by the site administrator. Your lessons are not affected.</div></div><?php endif; ?>
<div class="detail-grid ssp-ai-grid" style="grid-template-columns:minmax(0,1fr) 280px">
  <div>
    <div class="chat ssp-ai-chat">
      <div class="chat-log" id="chat-log" aria-live="polite" aria-label="Conversation">
        <?php if (!$messages): ?><div class="msg">Hi! Ask me about your lessons or any topic you are studying. I will tell you when an answer comes from your course and when it is general explanation.</div><?php endif; ?>
        <?php foreach ($messages as $m): ?><div class="msg <?= $m['role'] === 'user' ? 'user' : '' ?>"><?= e($m['content']) ?></div><?php endforeach; ?>
      </div>
      <form class="chat-form" id="chat-form" data-conversation="<?= e($current['public_id'] ?? '') ?>" data-csrf="<?= e(csrf_token()) ?>">
        <label class="sr-only" for="chat-input">Your question</label>
        <textarea id="chat-input" rows="1" maxlength="2000" placeholder="Ask a question…"<?= $available ? '' : ' disabled' ?>></textarea>
        <button class="btn btn-primary" type="submit" id="chat-send" data-no-loading<?= $available ? '' : ' disabled' ?>>Send</button>
      </form>
    </div>
    <p class="small muted" style="margin-top:.75rem">AI answers can be wrong. Check important facts against your course material.</p>
  </div>
  <aside class="stack">
    <div class="card ssp-ai-panel"><h3>Focus on a course</h3>
      <div class="field" style="margin:0"><label class="sr-only" for="chat-course">Course</label><select id="chat-course"><option value="">All my courses</option><?php foreach ($courses as $c): ?><option value="<?= (int) $c['course_id'] ?>"<?= (int) $courseId === (int) $c['course_id'] ? ' selected' : '' ?>><?= e($c['title']) ?></option><?php endforeach; ?></select></div></div>
    <div class="card"><h3>Conversations</h3><p><a class="btn btn-sm" href="/dashboard/ai">New conversation</a></p>
      <?php if ($conversations): ?><ul style="list-style:none;padding:0;margin:0" class="stack"><?php foreach ($conversations as $c): ?><li><a href="/dashboard/ai/<?= e($c['public_id']) ?>"<?= ($current['id'] ?? 0) == $c['id'] ? ' aria-current="page"' : '' ?>><?= e($c['title'] ?: 'Conversation') ?></a></li><?php endforeach; ?></ul><?php else: ?><p class="small muted">Nothing here yet.</p><?php endif; ?></div>
  </aside>
</div>
