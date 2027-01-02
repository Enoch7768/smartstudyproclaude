<div class="page-head ssp-student-page-head"><h1>AI companion</h1></div>
<?php if (!$available): ?><div class="alert alert-info"><?= icon('info') ?><div><strong>Not switched on yet</strong>The AI companion needs to be configured by the site administrator. Your lessons are not affected.</div></div><?php endif; ?>
<div class="detail-grid ssp-ai-grid">
  <div>
    <div class="chat ssp-ai-chat">
      <div class="chat-log" id="chat-log" aria-live="polite" aria-label="Conversation">
        <?php if (!$messages): ?>
          <section class="ssp-ai-welcome" aria-labelledby="ssp-ai-welcome-title">
            <span class="ssp-ai-welcome-mark" aria-hidden="true">S</span>
            <p class="ssp-ai-kicker">YOUR LEARNING COMPANION</p>
            <h2 id="ssp-ai-welcome-title">A clearer way to learn.</h2>
            <p>Bring a question, a tricky topic or a learning goal. We’ll work through it together, one clear step at a time.</p>
            <div class="ssp-ai-prompts" aria-label="Try asking">
              <button type="button" data-prompt="Can you explain a difficult topic in simple steps?">Explain a difficult topic <span aria-hidden="true">↗</span></button>
              <button type="button" data-prompt="Help me create a study plan for my next test.">Build a study plan <span aria-hidden="true">↗</span></button>
              <button type="button" data-prompt="Help me find a course that matches my learning goal.">Explore courses <span aria-hidden="true">↗</span></button>
            </div>
          </section>
        <?php endif; ?>
        <?php foreach ($messages as $m): ?>
          <div class="msg <?= $m['role'] === 'user' ? 'user' : 'assistant' ?>" data-role="<?= e($m['role']) ?>">
            <div class="msg-meta"><?= $m['role'] === 'user' ? 'YOU' : 'SMARTSTUDYPRO AI' ?></div>
            <div class="msg-content"><?= e($m['content']) ?></div>
          </div>
        <?php endforeach; ?>
      </div>
      <form class="chat-form" id="chat-form" data-conversation="<?= e($current['public_id'] ?? '') ?>" data-csrf="<?= e(csrf_token()) ?>" data-course-id="<?= (int) $courseId ?>" data-lesson-id="<?= (int) $lessonId ?>">
        <label class="sr-only" for="chat-input">Your question</label>
        <textarea id="chat-input" rows="1" maxlength="2000" placeholder="Ask a question…"<?= $available ? '' : ' disabled' ?>><?= e(mb_substr($prompt, 0, 2000)) ?></textarea>
        <button class="btn btn-primary" type="submit" id="chat-send" data-no-loading<?= $available ? '' : ' disabled' ?>>Send</button>
      </form>
    </div>
    <p class="small muted" style="margin-top:.75rem">AI can make mistakes. Check important facts against your course material. Your message and recent conversation history, plus relevant course context, may be sent to Groq to generate a reply. Optional learning progress and saved memories are only included when you enable them.</p>
  </div>
  <aside class="stack">
    <div class="card ssp-ai-panel"><h3>Focus on a course</h3>
      <div class="field" style="margin:0"><label class="sr-only" for="chat-course">Course</label><select id="chat-course"><option value="">All my courses</option><?php foreach ($courses as $c): ?><option value="<?= (int) $c['course_id'] ?>"<?= (int) $courseId === (int) $c['course_id'] ? ' selected' : '' ?>><?= e($c['title']) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="card"><h3>Conversations</h3><p><a class="btn btn-sm" href="/dashboard/ai">New conversation</a></p>
      <p class="small muted">Your chats stay in your account until you delete them. You can remove one conversation or clear your full history.</p>
      <?php if ($conversations): ?><form method="post" action="/dashboard/ai/conversations/clear" data-confirm-submit="Permanently delete all your AI conversations and messages?"><?= csrf_field() ?><button class="btn btn-sm" type="submit">Clear conversation history</button></form><?php endif; ?>
      <?php if ($conversations): ?><ul style="list-style:none;padding:0;margin:0" class="stack"><?php foreach ($conversations as $c): ?><li class="stack" style="gap:.4rem"><a href="/dashboard/ai/<?= e($c['public_id']) ?>"<?= ($current['id'] ?? 0) == $c['id'] ? ' aria-current="page"' : '' ?>><?= e($c['title'] ?: 'Conversation') ?></a><form method="post" action="/dashboard/ai/<?= e($c['public_id']) ?>/delete" data-confirm-submit="Permanently delete this conversation and its messages?"><?= csrf_field() ?><button class="btn btn-sm" type="submit">Delete conversation</button></form></li><?php endforeach; ?></ul><?php else: ?><p class="small muted">Nothing here yet.</p><?php endif; ?>
    </div>
    <div class="card ssp-ai-panel">
      <h3>AI privacy &amp; memory</h3>
      <p class="small muted">Personalization is optional. Your AI still works when both settings are off. Your questions and recent chat turns are sent to the AI provider to generate answers. When you open AI help from a lesson, that lesson's text and title are also shared for explanation. Learning progress and saved memories are only added when their switches are on.</p>
      <form method="post" action="/dashboard/ai/privacy" class="stack"><?= csrf_field() ?>
        <input type="hidden" name="personalization_enabled" value="0">
        <label class="field"><span><input type="checkbox" name="personalization_enabled" value="1"<?= (int) $aiSettings['personalization_enabled'] === 1 ? ' checked' : '' ?>> Use my learning progress</span><small class="help">Shares your enrolled course names and completion percentages with the AI for more relevant guidance.</small></label>
        <input type="hidden" name="memory_enabled" value="0">
        <label class="field"><span><input type="checkbox" name="memory_enabled" value="1"<?= (int) $aiSettings['memory_enabled'] === 1 ? ' checked' : '' ?>> Use my saved learning memories</span><small class="help">Only memories you explicitly save below are included. Chats are never automatically turned into memories.</small></label>
        <button class="btn btn-primary btn-sm" type="submit">Save privacy settings</button>
      </form>
      <p class="small muted">We do not send passwords, payment details, private messages or unrelated account data as AI context.</p>
    </div>
    <div class="card ssp-ai-panel">
      <h3>Saved learning memories</h3>
      <p class="small muted">Keep only useful learning details, such as how you prefer explanations or what you are studying. Avoid sensitive personal information.</p>
      <form method="post" action="/dashboard/ai/memory" class="stack"><?= csrf_field() ?>
        <div class="field"><label for="ai-memory-type">Memory type</label><select id="ai-memory-type" name="memory_type"><option value="learning_preference">Learning preference</option><option value="learning_goal">Learning goal</option><option value="current_focus">Current learning focus</option></select></div>
        <div class="field"><label for="ai-memory-text">What should the AI remember?</label><textarea id="ai-memory-text" name="memory_text" rows="3" maxlength="240" required placeholder="e.g. I learn best with practical examples."></textarea></div>
        <button class="btn btn-sm" type="submit">Save memory</button>
      </form>
      <?php if ($aiMemories): ?>
        <ul class="stack" style="list-style:none;padding:0;margin:1rem 0 0">
          <?php foreach ($aiMemories as $memory): ?>
            <li class="stack" style="gap:.5rem"><form method="post" action="/dashboard/ai/memory/<?= (int) $memory['id'] ?>" class="stack"><?= csrf_field() ?><div class="field"><label for="memory-type-<?= (int) $memory['id'] ?>">Memory type</label><select id="memory-type-<?= (int) $memory['id'] ?>" name="memory_type"><option value="learning_preference"<?= $memory['memory_type'] === 'learning_preference' ? ' selected' : '' ?>>Learning preference</option><option value="learning_goal"<?= $memory['memory_type'] === 'learning_goal' ? ' selected' : '' ?>>Learning goal</option><option value="current_focus"<?= $memory['memory_type'] === 'current_focus' ? ' selected' : '' ?>>Current learning focus</option></select></div><div class="field"><label for="memory-text-<?= (int) $memory['id'] ?>">Saved detail</label><textarea id="memory-text-<?= (int) $memory['id'] ?>" name="memory_text" rows="2" maxlength="240" required><?= e($memory['memory_text']) ?></textarea></div><div class="row" style="gap:.5rem"><button class="btn btn-sm" type="submit">Update</button></form><form method="post" action="/dashboard/ai/memory/<?= (int) $memory['id'] ?>/delete"><?= csrf_field() ?><button class="btn btn-sm" type="submit">Delete</button></form></div></li>
          <?php endforeach; ?>
        </ul>
        <form method="post" action="/dashboard/ai/memory/clear" style="margin-top:1rem" data-confirm-submit="Delete all saved AI memories?"><?= csrf_field() ?><button class="btn btn-sm" type="submit">Clear all memories</button></form>
      <?php else: ?><p class="small muted">You have not saved any memories.</p><?php endif; ?>
    </div>
  </aside>
</div>
