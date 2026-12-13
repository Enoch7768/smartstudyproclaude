(function () {
  'use strict';
  var timer = document.getElementById('timer');
  var form = document.getElementById('attempt-form');
  if (!timer || !form) return;
  var inputs = Array.prototype.slice.call(form.querySelectorAll('input[name^="q["]'));
  var attemptId = form.getAttribute('data-attempt-id') || 'unknown';
  var storageKey = 'ssp-assessment-answers:' + attemptId;

  function restoreAnswers() {
    try {
      var saved = JSON.parse(sessionStorage.getItem(storageKey) || '{}');
      inputs.forEach(function (input) {
        var values = saved[input.name];
        input.checked = Array.isArray(values) && values.indexOf(input.value) !== -1;
      });
    } catch (e) {}
  }

  function saveAnswers() {
    var saved = {};
    inputs.forEach(function (input) {
      if (!input.checked) return;
      if (!Array.isArray(saved[input.name])) saved[input.name] = [];
      saved[input.name].push(input.value);
    });
    try {
      sessionStorage.setItem(storageKey, JSON.stringify(saved));
    } catch (e) {}
  }

  restoreAnswers();
  form.addEventListener('change', saveAnswers);
  form.addEventListener('submit', saveAnswers);

  var left = parseInt(timer.getAttribute('data-seconds'), 10);
  if (left <= 0) {
    timer.textContent = '00:00';
    timer.style.background = 'var(--danger-soft)';
    timer.setAttribute('aria-label', 'Time expired. Submit your saved answers now.');
    inputs.forEach(function (input) { input.disabled = true; });
    var submitButton = form.querySelector('button[type="submit"]');
    if (submitButton) submitButton.textContent = 'Submit saved answers';
    form.removeAttribute('data-confirm');
    form.addEventListener('submit', function () {
      inputs.forEach(function (input) { input.disabled = false; });
    }, { once: true });
    return;
  }

  var end = Date.now() + left * 1000;
  function render() {
    var s = Math.max(0, Math.round((end - Date.now()) / 1000));
    var m = Math.floor(s / 60);
    timer.textContent = (m < 10 ? '0' : '') + m + ':' + (s % 60 < 10 ? '0' : '') + (s % 60);
    if (s <= 60) timer.style.background = 'var(--danger-soft)';
    if (s <= 0) {
      clearInterval(tick);
      form.removeAttribute('data-confirm');
      form.submit();
    }
  }
  var tick = setInterval(render, 1000);
  render();
})();
