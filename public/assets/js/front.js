(function () {
  'use strict';
  var btn = document.querySelector('[data-scroll-top]');
  var motionPreference = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
  var reduceMotion = !!(motionPreference && motionPreference.matches);
  if (!btn) return;
  function updateScrollButton() { btn.hidden = window.scrollY < 400; }
  window.addEventListener('scroll', updateScrollButton, { passive: true });
  btn.addEventListener('click', function () {
    window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
  });
  updateScrollButton();
}());
