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

  function add(text, cls) {
    var div = document.createElement('div');
    div.className = 'msg' + (cls ? ' ' + cls : '');
    div.textContent = text;
    log.appendChild(div);
    log.scrollTop = log.scrollHeight;
    return div;
  }
  log.scrollTop = log.scrollHeight;

  input.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && !e.shiftKey) { e.preventDefault(); form.requestSubmit(); }
  });

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var text = input.value.trim();
    if (!text || send.disabled) return;
    add(text, 'user');
    input.value = '';
    send.disabled = true;
    var pending = add('Thinking', 'typing');
    fetch('/dashboard/ai/message', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf, 'Accept': 'application/json' },
      body: JSON.stringify({ message: text, conversation: conversation, course_id: course && course.value ? parseInt(course.value, 10) : null })
    }).then(function (res) { return res.json().catch(function () { return { success: false, error: { message: 'Unexpected response from the server.' } }; }); })
      .then(function (data) {
        pending.classList.remove('typing');
        if (!data.success) {
          pending.textContent = (data.error && data.error.message) || 'Something went wrong. Please try again.';
          pending.style.borderColor = 'var(--danger)';
          return;
        }
        pending.textContent = data.reply;
        conversation = data.conversation;
        form.setAttribute('data-conversation', conversation);
        if (data.sources && data.sources.length) {
          var src = document.createElement('div');
          src.className = 'sources';
          src.appendChild(document.createTextNode('From your courses: '));
          data.sources.forEach(function (s, i) {
            if (i) src.appendChild(document.createTextNode(', '));
            var a = document.createElement('a');
            a.href = s.url;
            a.textContent = s.title;
            src.appendChild(a);
          });
          pending.appendChild(src);
        }
        var usage = document.getElementById('usage');
        if (usage) usage.textContent = Number(data.used).toLocaleString() + ' / ' + Number(data.limit).toLocaleString() + ' tokens used today';
        if (window.history && window.history.replaceState) window.history.replaceState(null, '', '/dashboard/ai/' + conversation);
      })
      .catch(function () {
        pending.classList.remove('typing');
        pending.textContent = 'Could not reach the server. Check your connection and try again.';
      })
      .finally(function () { send.disabled = false; input.focus(); log.scrollTop = log.scrollHeight; });
  });
})();
