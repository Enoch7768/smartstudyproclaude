(function () {
  'use strict';
  var root = document.documentElement;

  document.addEventListener('click', function (e) {
    var t = e.target.closest('[data-theme-toggle]');
    if (t) {
      var next = root.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      root.setAttribute('data-theme', next);
      try { localStorage.setItem('ssp-theme', next); } catch (err) {}
      return;
    }
    var nav = e.target.closest('[data-nav-toggle]');
    if (nav) {
      var target = document.getElementById(nav.getAttribute('aria-controls'));
      if (target) {
        var open = target.classList.toggle('open');
        nav.setAttribute('aria-expanded', open ? 'true' : 'false');
      }
      return;
    }
    var side = e.target.closest('[data-sidebar-toggle]');
    if (side) {
      var panel = document.getElementById(side.getAttribute('aria-controls'));
      if (panel) {
        var isOpen = panel.classList.toggle('open');
        side.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
      }
      return;
    }
    var pw = e.target.closest('[data-toggle-password]');
    if (pw) {
      var input = document.getElementById(pw.getAttribute('data-toggle-password'));
      if (input) {
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        pw.textContent = show ? 'Hide' : 'Show';
        pw.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
      }
      return;
    }
    var dismiss = e.target.closest('[data-dismiss]');
    if (dismiss) {
      var el = dismiss.closest('.toast');
      if (el) el.remove();
    }
  });

  document.querySelectorAll('.toast').forEach(function (el) {
    setTimeout(function () { el.remove(); }, 7000);
  });

  var dialog = document.getElementById('confirm-dialog');
  var pendingForm = null;
  if (dialog && typeof dialog.showModal === 'function') {
    document.addEventListener('submit', function (e) {
      var form = e.target;
      var message = form.getAttribute('data-confirm');
      if (!message || form.dataset.confirmed === '1') return;
      e.preventDefault();
      pendingForm = form;
      dialog.querySelector('[data-confirm-message]').textContent = message;
      dialog.showModal();
    });
    dialog.addEventListener('click', function (e) {
      if (e.target.closest('[data-confirm-yes]') && pendingForm) {
        pendingForm.dataset.confirmed = '1';
        dialog.close();
        pendingForm.submit();
      } else if (e.target.closest('[data-confirm-no]')) {
        dialog.close();
        pendingForm = null;
      }
    });
  } else {
    document.addEventListener('submit', function (e) {
      var message = e.target.getAttribute('data-confirm');
      if (message && !window.confirm(message)) e.preventDefault();
    });
  }

  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (form.getAttribute('data-confirm') && form.dataset.confirmed !== '1') return;
    var btn = form.querySelector('button[type="submit"][data-loading], button[type="submit"].btn-primary');
    if (btn && !form.hasAttribute('data-no-loading')) {
      setTimeout(function () { btn.classList.add('is-loading'); btn.setAttribute('aria-busy', 'true'); }, 0);
      setTimeout(function () { btn.classList.remove('is-loading'); btn.removeAttribute('aria-busy'); }, 12000);
    }
  });

  if ('IntersectionObserver' in window) {
    var io = new IntersectionObserver(function (entries) {
      entries.forEach(function (en) {
        if (en.isIntersecting) { en.target.classList.add('in'); io.unobserve(en.target); }
      });
    }, { threshold: 0.12 });
    document.querySelectorAll('.reveal').forEach(function (el) { io.observe(el); });
  } else {
    document.querySelectorAll('.reveal').forEach(function (el) { el.classList.add('in'); });
  }

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      document.querySelectorAll('.sidebar.open, .learn-side.open, .nav-links.open').forEach(function (el) { el.classList.remove('open'); });
    }
  });

  var ready = document.querySelector('[data-focus-first-error]');
  if (ready) {
    var err = document.querySelector('.field.has-error input, .field.has-error select, .field.has-error textarea');
    if (err) err.focus();
  }
})();
