(function () {
  'use strict';
  var form = document.getElementById('chat-form');
  if (!form) return;
  document.querySelectorAll('form[data-confirm-submit]').forEach(function (confirmForm) {
    confirmForm.addEventListener('submit', function (event) {
      if (!window.confirm(confirmForm.getAttribute('data-confirm-submit') || 'Are you sure?')) event.preventDefault();
    });
  });
  var log = document.getElementById('chat-log');
  var input = document.getElementById('chat-input');
  var send = document.getElementById('chat-send');
  var course = document.getElementById('chat-course');
  var conversation = form.getAttribute('data-conversation') || '';
  var csrf = form.getAttribute('data-csrf');
  var lessonId = parseInt(form.getAttribute('data-lesson-id') || '0', 10) || null;
  var courseId = parseInt(form.getAttribute('data-course-id') || '0', 10) || null;

  function renderMarkdown(parent, value) {
    parent.innerHTML = window.SSPMarkdown.render(value);
  }

  function renderAssistantMessage(message, value) {
    var meta = message.querySelector('.msg-meta');
    var content = document.createElement('div');
    content.className = 'msg-content';
    renderMarkdown(content, value);
    message.replaceChildren();
    if (meta) message.appendChild(meta);
    message.appendChild(content);
  }

  function add(value, cls, role) {
    var div = document.createElement('div');
    div.className = 'msg' + (cls ? ' ' + cls : '');
    if (role) div.setAttribute('data-role', role);
    if (role) {
      var meta = document.createElement('div');
      meta.className = 'msg-meta';
      meta.textContent = role === 'user' ? 'YOU' : 'SMARTSTUDYPRO AI';
      div.appendChild(meta);
    }
    var content = document.createElement('div');
    content.className = 'msg-content';
    content.textContent = value;
    div.appendChild(content);
    log.appendChild(div);
    log.scrollTop = log.scrollHeight;
    return div;
  }

  log.querySelectorAll('.msg[data-role="assistant"]').forEach(function (message) {
    var content = message.querySelector('.msg-content');
    if (content) renderAssistantMessage(message, content.textContent);
  });
  log.scrollTop = log.scrollHeight;

  log.addEventListener('click', function (event) {
    var prompt = event.target.closest('[data-prompt]');
    if (!prompt || !log.contains(prompt)) return;
    input.value = prompt.getAttribute('data-prompt') || '';
    input.focus();
    input.dispatchEvent(new Event('input', { bubbles: true }));
  });

  input.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); form.requestSubmit(); }
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var messageText = input.value.trim();
    if (!messageText || send.disabled) return;
    var welcome = log.querySelector('.ssp-ai-welcome');
    if (welcome) welcome.remove();
    add(messageText, 'user', 'user');
    input.value = '';
    send.disabled = true;
    form.setAttribute('aria-busy', 'true');
    var pending = add('Thinking', 'typing', 'assistant');
    pending.setAttribute('role', 'status');
    pending.setAttribute('aria-live', 'polite');
    fetch('/dashboard/ai/message', {
      method: 'POST',
      signal: (window.AbortSignal && AbortSignal.timeout) ? AbortSignal.timeout(70000) : undefined,
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf, 'Accept': 'application/json' },
      body: JSON.stringify({ message: messageText, conversation: conversation, course_id: course ? (course.value ? parseInt(course.value, 10) : null) : courseId, lesson_id: lessonId })
    }).then(function (res) { return res.json().catch(function () { return { success: false, error: { message: 'The server returned an unreadable response. Your question is still available to retry.' } }; }).then(function (data) { if (!res.ok && data.success) return { success: false, error: { message: 'The AI request failed (' + res.status + '). Please try again.' } }; return data; }); })
      .then(function (data) {
        pending.classList.remove('typing');
        if (!data.success) {
          var errorContent = pending.querySelector('.msg-content');
          if (errorContent) errorContent.textContent = ((data.error && data.error.message) || 'Something went wrong. Please try again.') + ' Your question was kept in the input so you can retry.';
          input.value = messageText;
          pending.classList.add('msg-error');
          pending.setAttribute('role', 'alert');
          pending.setAttribute('aria-live', 'assertive');
          return;
        }
        renderAssistantMessage(pending, data.reply);
        pending.removeAttribute('role');
        pending.removeAttribute('aria-live');
        conversation = data.conversation;
        form.setAttribute('data-conversation', conversation);
        if (data.sources && data.sources.length) {
          var src = document.createElement('div');
          src.className = 'sources';
          src.appendChild(document.createTextNode('From your courses: '));
          data.sources.forEach(function (source, index) {
            if (index) src.appendChild(document.createTextNode(', '));
            var a = document.createElement('a');
            a.href = source.url;
            a.textContent = source.title;
            src.appendChild(a);
          });
          pending.appendChild(src);
        }
        if (window.history && window.history.replaceState) {
          var activeCourseId = course ? (course.value ? parseInt(course.value, 10) : null) : courseId;
          var query = [];
          if (activeCourseId) query.push('course=' + activeCourseId);
          if (lessonId) query.push('lesson=' + lessonId);
          window.history.replaceState(null, '', '/dashboard/ai/' + conversation + (query.length ? '?' + query.join('&') : ''));
        }
      })
      .catch(function () {
        pending.classList.remove('typing');
        var errorContent = pending.querySelector('.msg-content');
        if (errorContent) errorContent.textContent = 'Could not reach the server or the AI took too long to respond. Check your connection and try again. Your question was kept in the input.';
        input.value = messageText;
        pending.classList.add('msg-error');
        pending.setAttribute('role', 'alert');
        pending.setAttribute('aria-live', 'assertive');
      })
      .finally(function () { form.setAttribute('aria-busy', 'false'); send.disabled = false; input.focus(); log.scrollTop = log.scrollHeight; });
  });
})();
