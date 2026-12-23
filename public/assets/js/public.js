(function () {
  'use strict';

  var root = document.documentElement;
  var mobile = window.matchMedia('(max-width: 960px)');
  var navButton = document.querySelector('[data-nav-toggle]');
  var navPanel = navButton && document.getElementById(navButton.getAttribute('aria-controls'));

  function setMenu(open, restoreFocus) {
    if (!navButton || !navPanel) return;
    var visible = mobile.matches && open;
    navPanel.classList.toggle('open', visible);
    navButton.setAttribute('aria-expanded', visible ? 'true' : 'false');
    navButton.setAttribute('aria-label', visible ? 'Close menu' : 'Open menu');
    navPanel.setAttribute('aria-hidden', mobile.matches && !visible ? 'true' : 'false');
    navPanel.inert = mobile.matches && !visible;
    if (restoreFocus) navButton.focus();
  }

  function focusFirst(panel) {
    var first = panel && panel.querySelector('a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])');
    if (first) first.focus();
  }

  setMenu(false, false);
  if (mobile.addEventListener) mobile.addEventListener('change', function () { setMenu(false, false); });
  else if (mobile.addListener) mobile.addListener(function () { setMenu(false, false); });

  document.addEventListener('click', function (event) {
    var target = event.target;
    var themeButton = target.closest('[data-theme-toggle]');
    if (themeButton) {
      var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      root.setAttribute('data-theme', next);
      try { localStorage.setItem('ssp-theme', next); } catch (error) {}
      return;
    }

    var toggle = target.closest('[data-nav-toggle]');
    if (toggle && toggle === navButton) {
      var open = navPanel && !navPanel.classList.contains('open');
      setMenu(open, false);
      if (open) focusFirst(navPanel);
      return;
    }

    if (mobile.matches && navPanel && navPanel.classList.contains('open')) {
      if (navPanel.contains(target) && target.closest('a')) setMenu(false, false);
      else if (!navPanel.contains(target) && !navButton.contains(target)) setMenu(false, false);
    }

    var dismiss = target.closest('[data-dismiss]');
    if (dismiss) {
      var toast = dismiss.closest('.toast');
      if (toast) toast.remove();
    }
  });

  document.addEventListener('keydown', function (event) {
    if (!mobile.matches || !navPanel || !navPanel.classList.contains('open')) return;
    if (event.key === 'Escape') {
      setMenu(false, true);
      return;
    }
    if (event.key !== 'Tab') return;
    var items = navPanel.querySelectorAll('a[href], button:not([disabled]), [tabindex]:not([tabindex="-1"])');
    if (!items.length) return;
    var first = items[0];
    var last = items[items.length - 1];
    if (event.shiftKey && (document.activeElement === first || !navPanel.contains(document.activeElement))) {
      event.preventDefault();
      last.focus();
    } else if (!event.shiftKey && document.activeElement === last) {
      event.preventDefault();
      first.focus();
    }
  });

  document.querySelectorAll('.toast').forEach(function (toast) {
    window.setTimeout(function () { toast.remove(); }, 7000);
  });

  var dialog = document.getElementById('confirm-dialog');
  var pendingForm = null;
  document.addEventListener('submit', function (event) {
    var form = event.target;
    var message = form.getAttribute('data-confirm');
    if (message && form.dataset.confirmed !== '1') {
      if (!dialog || typeof dialog.showModal !== 'function') {
        if (!window.confirm(message)) event.preventDefault();
      } else {
        event.preventDefault();
        pendingForm = form;
        var output = dialog.querySelector('[data-confirm-message]');
        if (output) output.textContent = message;
        dialog.showModal();
        return;
      }
    }
    if (form.getAttribute('data-confirm') && form.dataset.confirmed !== '1') return;
    var button = form.querySelector('button[type="submit"][data-loading], button[type="submit"].btn-primary');
    if (button && !form.hasAttribute('data-no-loading')) {
      window.setTimeout(function () { button.classList.add('is-loading'); button.setAttribute('aria-busy', 'true'); }, 0);
      window.setTimeout(function () { button.classList.remove('is-loading'); button.removeAttribute('aria-busy'); }, 12000);
    }
  });

  if (dialog) {
    dialog.addEventListener('click', function (event) {
      if (event.target.closest('[data-confirm-yes]') && pendingForm) {
        pendingForm.dataset.confirmed = '1';
        dialog.close();
        pendingForm.submit();
      } else if (event.target.closest('[data-confirm-no]')) {
        dialog.close();
        pendingForm = null;
      }
    });
  }

  var header = document.querySelector('[data-site-header]');
  if (header) {
    var updateHeader = function () { header.classList.toggle('is-scrolled', window.scrollY > 8); };
    updateHeader();
    window.addEventListener('scroll', updateHeader, { passive: true });
  }

  if ('IntersectionObserver' in window) {
    var observer = new IntersectionObserver(function (entries) {
      entries.forEach(function (entry) {
        if (entry.isIntersecting) {
          entry.target.classList.add('in');
          observer.unobserve(entry.target);
        }
      });
    }, { threshold: 0.12 });
    document.querySelectorAll('.reveal').forEach(function (element) { observer.observe(element); });
  } else {
    document.querySelectorAll('.reveal').forEach(function (element) { element.classList.add('in'); });
  }
}());
