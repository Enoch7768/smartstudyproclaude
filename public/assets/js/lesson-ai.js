(function () {
  'use strict';
  var panel = document.querySelector('[data-lesson-ai]');
  if (!panel) return;
  var openers = document.querySelectorAll('[data-lesson-ai-open]');
  var closeButton = panel.querySelector('[data-lesson-ai-close]');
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
    if (event.key === 'Escape' && !panel.hidden) { close(); }
  });
  function message(text, who) {
    var item = document.createElement('article');
    item.className = 'ssp-lesson-ai-message is-' + who;
    var label = document.createElement('span');
    label.className = 'ssp-lesson-ai-speaker';
    label.textContent = who === 'user' ? 'YOU' : 'YOUR TUTOR';
    var body = document.createElement('p');
    body.textContent = text;
    item.appendChild(label);
    item.appendChild(body);
    log.appendChild(item);
    log.scrollTop = log.scrollHeight;
    return body;
  }
  form.addEventListener('submit', function (event) {
    event.preventDefault();
    var question = input.value.trim();
    if (!question || send.disabled) return;
    message(question, 'user');
    input.value = '';
    send.disabled = true;
    send.textContent = 'Thinking…';
    var pending = message('Thinking through the lesson…', 'assistant');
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
      pending.textContent = data.reply || 'I could not form a response. Please try asking another way.';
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