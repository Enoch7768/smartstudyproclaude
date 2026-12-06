(function () {
  'use strict';
  var btn = document.querySelector('[data-scroll-top]');
  if (!btn) { return; }
  var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  function update() { btn.hidden = window.scrollY < 400; }
  window.addEventListener('scroll', update, { passive: true });
  btn.addEventListener('click', function () { window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' }); });
  update();
}());
