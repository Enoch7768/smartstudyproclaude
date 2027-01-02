(function () {
  'use strict';
  var panel = document.querySelector('[data-lesson-ai]');
  if (!panel) return;
  var openers = document.querySelectorAll('[data-lesson-ai-open]');
  var closeButton = panel.querySelector('[data-lesson-ai-close]');
  var header = panel.querySelector('.ssp-lesson-ai-panel-head');
  var form = panel.querySelector('[data-lesson-ai-form]');
  var log = panel.querySelector('[data-lesson-ai-log]');
  var input = panel.querySelector('[data-lesson-ai-input]');
  var send = panel.querySelector('[data-lesson-ai-send]');
  var conversation = '';
  var courseId = parseInt(form.getAttribute('data-course-id') || '0', 10);
  var lessonId = parseInt(form.getAttribute('data-lesson-id') || '0', 10);
  var csrf = form.getAttribute('data-csrf') || '';

  function open() {
    panel.hidden = false;
    panel.classList.add('is-open');
    input.focus();
    log.scrollTop = log.scrollHeight;
  }
  function close() {
    panel.classList.remove('is-open');
    panel.hidden = true;
  }
  openers.forEach(function (button) { button.addEventListener('click', open); });
  closeButton.addEventListener('click', close);
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && !panel.hidden) close();
  });

  function escapeHtml(value) {
    return String(value).replace(/[&<>"']/g, function (character) {
      return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[character];
    });
  }
  function inlineMarkdown(value) {
    return escapeHtml(value)
      .replace(/`([^`]+)`/g, '<code>$1</code>')
      .replace(/\\*\\*([^*]+)\\*\\*/g, '<strong>$1</strong>')
      .replace(/__([^_]+)__/g, '<strong>$1</strong>')
      .replace(/*([^*\n]+)*/g, '<em>$1</em>')
      .replace(/_([^_\n]+)_/g, '<em>$1</em>');
  }
  function renderMarkdown(value) {
    var lines = String(value || '').replace(/\r\n?/g, '\n').split('\n');
    var html = [];
    var paragraph = [];
    var list = null;
    function flushParagraph() {
      if (paragraph.length) {
        html.push('<p>' + paragraph.map(inlineMarkdown).join('<br>') + '</p>');
        paragraph = [];
      }
    }
    function closeList() {
      if (list) { html.push('</' + list + '>'); list = null; }
    }
    lines.forEach(function (line) {
      var trimmed = line.trim();
      var heading = trimmed.match(/^(#{1,3})\s+(.+)$/);
      var bullet = trimmed.match(/^[-*+]\s+(.+)$/);
      var numbered = trimmed.match(/^\d+[.)]\s+(.+)$/);
      if (!trimmed) { flushParagraph(); closeList(); return; }
      if (heading) {
        flushParagraph(); closeList();
        var level = Math.min(4, heading[1].length + 1);
        html.push('<h' + level + '>' + inlineMarkdown(heading[2]) + '</h' + level + '>');
      } else if (/^---+$/.test(trimmed)) {
        flushParagraph(); closeList(); html.push('<hr>');
      } else if (bullet || numbered) {
        flushParagraph();
        var nextList = bullet ? 'ul' : 'ol';
        if (list !== nextList) { closeList(); list = nextList; html.push('<' + list + '>'); }
        html.push('<li>' + inlineMarkdown((bullet || numbered)[1]) + '</li>');
      } else {
        closeList(); paragraph.push(trimmed);
      }
    });
    flushParagraph(); closeList();
    return html.join('');
  }
  function message(text, who, formatted) {
    var item = document.createElement('article');
    item.className = 'ssp-lesson-ai-message is-' + who;
    var label = document.createElement('span');
    label.className = 'ssp-lesson-ai-speaker';
    label.textContent = who === 'user' ? 'YOU' : 'YOUR TUTOR';
    var body = document.createElement('div');
    body.className = 'ssp-lesson-ai-body';
    if (formatted) body.innerHTML = renderMarkdown(text);
    else body.textContent = text;
    item.appendChild(label);
    item.appendChild(body);
    log.appendChild(item);
    log.scrollTop = log.scrollHeight;
    return body;
  }

  // Drag the tutor from its header; keep the whole panel inside the viewport.
  var drag = null;
  function clampPanel(left, top) {
    var margin = 8;
    var maxLeft = Math.max(margin, window.innerWidth - panel.offsetWidth - margin);
    var maxTop = Math.max(margin, window.innerHeight - panel.offsetHeight - margin);
    return { left: Math.min(maxLeft, Math.max(margin, left)), top: Math.min(maxTop, Math.max(margin, top)) };
  }
  if (header && window.PointerEvent) {
    header.classList.add('is-draggable');
    header.addEventListener('pointerdown', function (event) {
      if (event.target.closest('button')) return;
      var rect = panel.getBoundingClientRect();
      drag = { pointerId: event.pointerId, x: event.clientX - rect.left, y: event.clientY - rect.top };
      panel.style.left = rect.left + 'px';
      panel.style.top = rect.top + 'px';
      panel.style.right = 'auto';
      panel.style.bottom = 'auto';
      header.setPointerCapture(event.pointerId);
      event.preventDefault();
    });
    header.addEventListener('pointermove', function (event) {
      if (!drag || event.pointerId !== drag.pointerId) return;
      var point = clampPanel(event.clientX - drag.x, event.clientY - drag.y);
      panel.style.left = point.left + 'px';
      panel.style.top = point.top + 'px';
    });
    function stopDrag(event) {
      if (drag && event.pointerId === drag.pointerId) drag = null;
    }
    header.addEventListener('pointerup', stopDrag);
    header.addEventListener('pointercancel', stopDrag);
    window.addEventListener('resize', function () {
      if (panel.hidden || !panel.style.left) return;
      var rect = panel.getBoundingClientRect();
      var point = clampPanel(rect.left, rect.top);
      panel.style.left = point.left + 'px';
      panel.style.top = point.top + 'px';
    });
  }

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    var question = input.value.trim();
    if (!question || send.disabled) return;
    message(question, 'user', false);
    input.value = '';
    send.disabled = true;
    send.textContent = 'Thinking…';
    var pending = message('Thinking through the lesson…', 'assistant', false);
    fetch('/dashboard/ai/message', {
      method: 'POST',
      signal: (window.AbortSignal && AbortSignal.timeout) ? AbortSignal.timeout(70000) : undefined,
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf, 'Accept': 'application/json' },
      body: JSON.stringify({ message: question, conversation: conversation || null, course_id: courseId, lesson_id: lessonId })
    }).then(function (response) {
      return response.json().catch(function () { return null; }).then(function (data) {
        if (!response.ok || !data || !data.success) {
          var reason = data && data.error && data.error.message ? data.error.message : 'The tutor could not respond right now. Please try again.';
          throw new Error(reason);
        }
        return data;
      });
    }).then(function (data) {
      conversation = data.conversation || conversation;
      pending.innerHTML = renderMarkdown(data.reply || 'I could not form a response. Please try asking another way.');
    }).catch(function (error) {
      pending.textContent = (error && error.message ? error.message : 'Connection issue. Please try again.') + ' Your question is ready to resend.';
      input.value = question;
      input.focus();
    }).finally(function () {
      send.disabled = false;
      send.textContent = 'Send';
      log.scrollTop = log.scrollHeight;
    });
  });
  input.addEventListener('keydown', function (event) {
    if (event.key === 'Enter' && !event.shiftKey) { event.preventDefault(); form.requestSubmit(); }
  });
})();