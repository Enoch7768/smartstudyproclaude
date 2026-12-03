(function () {
  'use strict';
  var timer = document.getElementById('timer');
  var form = document.getElementById('attempt-form');
  if (!timer || !form) return;
  var left = parseInt(timer.getAttribute('data-seconds'), 10);
  var end = Date.now() + left * 1000;
  function render() {
    var s = Math.max(0, Math.round((end - Date.now()) / 1000));
    var m = Math.floor(s / 60);
    timer.textContent = (m < 10 ? '0' : '') + m + ':' + (s % 60 < 10 ? '0' : '') + (s % 60);
    if (s <= 60) timer.style.background = 'var(--danger-soft)';
    if (s <= 0) {
      clearInterval(tick);
      form.dataset.confirmed = '1';
      form.removeAttribute('data-confirm');
      form.submit();
    }
  }
  var tick = setInterval(render, 1000);
  render();
})();
