(function () {
  'use strict';

  var btn = document.querySelector('[data-scroll-top]');
  var motionPreference = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;
  var reduceMotion = !!(motionPreference && motionPreference.matches);

  if (btn) {
    function updateScrollButton() { btn.hidden = window.scrollY < 400; }
    window.addEventListener('scroll', updateScrollButton, { passive: true });
    btn.addEventListener('click', function () {
      window.scrollTo({ top: 0, behavior: reduceMotion ? 'auto' : 'smooth' });
    });
    updateScrollButton();
  }

  if (reduceMotion) return;

  var revealTargets = document.querySelectorAll(
    '.ssp-home-page section.section, .ssp-cms-page section.section, .ssp-home-page > .ssp-builder-document > section, .ssp-cms-page > .ssp-builder-document > section, .ssp-about-page section, .ssp-about-page > .ssp-builder-document > section'
  );
  if (!revealTargets.length) return;

  if (!('IntersectionObserver' in window)) return;

  var observer = new IntersectionObserver(function (entries) {
    entries.forEach(function (entry) {
      if (!entry.isIntersecting) return;
      entry.target.classList.add('ssp-revealed');
      observer.unobserve(entry.target);
    });
  }, { threshold: 0.08, rootMargin: '0px 0px -40px 0px' });

  revealTargets.forEach(function (section) {
    section.classList.add('ssp-reveal');
    observer.observe(section);
  });
  document.documentElement.classList.add('ssp-motion-ready');
}());
