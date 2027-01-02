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

  function appendInline(parent, value) {
    var pattern = /(\*\*[^*]+\*\*|\x60[^\x60]+\x60|\*[^*]+\*|\[[^\]]+\]\((?:https?:\/\/[^\s)]+|\/(?!\/)[^\s)]*)\))/g;
    var last = 0;
    var match;
    while ((match = pattern.exec(value))) {
      if (match.index > last) parent.appendChild(document.createTextNode(value.slice(last, match.index)));
      var token = match[0];
      var node;
      if (token.slice(0, 2) === '**') {
        node = document.createElement('strong');
        node.textContent = token.slice(2, -2);
      } else if (token.charAt(0) === '`') {
        node = document.createElement('code');
        node.textContent = token.slice(1, -1);
      } else if (token.charAt(0) === '*') {
        node = document.createElement('em');
        node.textContent = token.slice(1, -1);
      } else {
        var link = /^\[([^\]]+)\]\((https?:\/\/[^\s)]+|\/(?!\/)[^\s)]*)\)$/.exec(token);
        if (link) {
          node = document.createElement('a');
          node.href = link[2];
          node.textContent = link[1];
          if (/^https?:\/\//i.test(link[2])) {
            node.target = '_blank';
            node.rel = 'noopener noreferrer';
          }
        } else {
          node = document.createTextNode(token);
        }
      }
      parent.appendChild(node);
      last = pattern.lastIndex;
    }
    if (last < value.length) parent.appendChild(document.createTextNode(value.slice(last)));
  }

  function renderMarkdown(parent, value) {
    var lines = String(value || '').replace(/\r\n?/g, '\n').split('\n');
    var paragraph = [];
    var list = null;
    var listType = '';
    var codeLines = [];
    var inCode = false;

    function flushParagraph() {
      if (!paragraph.length) return;
      var p = document.createElement('p');
      appendInline(p, paragraph.join(' '));
      parent.appendChild(p);
      paragraph = [];
    }
    function flushList() {
      if (!list) return;
      parent.appendChild(list);
      list = null;
      listType = '';
    }
    function flushCode() {
      if (!codeLines.length) return;
      var pre = document.createElement('pre');
      var code = document.createElement('code');
      code.textContent = codeLines.join('\n');
      pre.appendChild(code);
      parent.appendChild(pre);
      codeLines = [];
    }

    lines.forEach(function (line) {
      if (/^\s*```/.test(line)) {
        flushParagraph();
        flushList();
        if (inCode) flushCode();
        inCode = !inCode;
        return;
      }
      if (inCode) {
        codeLines.push(line);
        return;
      }
      if (!line.trim()) {
        flushParagraph();
        flushList();
        return;
      }
      var heading = /^(#{1,3})\s+(.+)$/.exec(line);
      if (heading) {
        flushParagraph();
        flushList();
        var h = document.createElement(heading[1].length === 1 ? 'h2' : 'h3');
        appendInline(h, heading[2]);
        parent.appendChild(h);
        return;
      }
      var unordered = /^\s*[-*]\s+(.+)$/.exec(line);
      var ordered = /^\s*\d+[.)]\s+(.+)$/.exec(line);
      if (unordered || ordered) {
        flushParagraph();
        var type = ordered ? 'ol' : 'ul';
        if (!list || listType !== type) {
          flushList();
          list = document.createElement(type);
          listType = type;
        }
        var li = document.createElement('li');
        appendInline(li, (unordered || ordered)[1]);
        list.appendChild(li);
        return;
      }
      flushList();
      var quote = /^>\s?(.*)$/.exec(line);
      if (quote) {
        flushParagraph();
        var blockquote = document.createElement('blockquote');
        appendInline(blockquote, quote[1]);
        parent.appendChild(blockquote);
        return;
      }
      paragraph.push(line.trim());
    });
    flushParagraph();
    flushList();
    if (inCode) flushCode();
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
