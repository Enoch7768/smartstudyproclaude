(function () {
  'use strict';

  // Paint the base layout first, then apply secondary CSS and web fonts.
  function promoteDeferredResources() {
    var apply = function () {
      var webFonts = document.getElementById('ssp-web-fonts');
      if (webFonts) webFonts.media = 'all';
      document.querySelectorAll('link[data-deferred-stylesheet]').forEach(function (stylesheet) {
        stylesheet.media = 'all';
      });
    };
    if (window.requestAnimationFrame) {
      window.requestAnimationFrame(function () { window.requestAnimationFrame(apply); });
    } else {
      window.setTimeout(apply, 0);
    }
  }
  document.addEventListener('DOMContentLoaded', promoteDeferredResources, { once: true });

  var pathParts = window.location.pathname.split('/').filter(Boolean);
  var path = pathParts.length ? '/' + pathParts.join('/') : '/';
  var routes = {
    '/': ['home', 'ssp-enter-home'],
    '/about': ['about', 'ssp-enter-editorial'],
    '/courses': ['courses', 'ssp-enter-catalogue'],
    '/products': ['products', 'ssp-enter-products'],
    '/login': ['login', 'ssp-enter-auth'],
    '/register': ['register', 'ssp-enter-register'],
    '/forgot-password': ['recovery', 'ssp-enter-recovery'],
    '/reset-password': ['recovery', 'ssp-enter-recovery'],
    '/verify-email': ['recovery', 'ssp-enter-recovery'],
    '/dashboard': ['dashboard', 'ssp-enter-dashboard'],
    '/dashboard/courses': ['my-courses', 'ssp-enter-library'],
    '/dashboard/sessions': ['sessions', 'ssp-enter-schedule'],
    '/dashboard/assessments': ['assessments', 'ssp-enter-assessment'],
    '/dashboard/certificates': ['certificates', 'ssp-enter-certificate'],
    '/dashboard/ai': ['ai-companion', 'ssp-enter-ai'],
    '/dashboard/library': ['library', 'ssp-enter-library'],
    '/dashboard/orders': ['orders', 'ssp-enter-commerce'],
    '/dashboard/support': ['support', 'ssp-enter-support'],
    '/dashboard/account': ['account', 'ssp-enter-account'],
    '/admin': ['admin', 'ssp-enter-console'],
    '/admin/courses': ['admin-courses', 'ssp-enter-console'],
    '/admin/products': ['admin-products', 'ssp-enter-commerce'],
    '/admin/media': ['admin-media', 'ssp-enter-media'],
    '/admin/pages': ['admin-pages', 'ssp-enter-editor'],
    '/admin/settings': ['admin-settings', 'ssp-enter-settings'],
    '/admin/orders': ['admin-orders', 'ssp-enter-commerce'],
    '/admin/users': ['admin-users', 'ssp-enter-people'],
    '/admin/reports': ['admin-reports', 'ssp-enter-analytics'],
    '/admin/sessions': ['admin-sessions', 'ssp-enter-schedule'],
    '/admin/support': ['admin-support', 'ssp-enter-support'],
    '/admin/payments': ['admin-payments', 'ssp-enter-commerce'],
    '/admin/reimbursements': ['admin-reimbursements', 'ssp-enter-commerce'],
    '/admin/storefront': ['admin-storefront', 'ssp-enter-editorial'],
    '/admin/assessments': ['admin-assessments', 'ssp-enter-assessment'],
    '/admin/diagnostics': ['admin-diagnostics', 'ssp-enter-analytics'],
    '/cart': ['cart', 'ssp-enter-commerce'],
    '/checkout': ['checkout', 'ssp-enter-commerce'],
    '/verify': ['credential-verification', 'ssp-enter-certificate'],
    '/cookies': ['cookies', 'ssp-enter-editorial'],
    '/contact': ['contact', 'ssp-enter-support'],
    '/mfa/challenge': ['mfa-challenge', 'ssp-enter-auth'],
    '/account/security': ['account-security', 'ssp-enter-settings'],
    '/dashboard/bookmarks': ['bookmarks', 'ssp-enter-library'],
    '/dashboard/notifications': ['notifications', 'ssp-enter-support']
  };

  var route = routes[path];
  if (!route && path.indexOf('/reset-password/') === 0) route = ['password-reset', 'ssp-enter-recovery'];
  if (!route && path.indexOf('/verify-email/') === 0) route = ['email-verification', 'ssp-enter-certificate'];
  if (!route && path.indexOf('/verify/') === 0) route = ['credential-verification', 'ssp-enter-certificate'];
  if (!route && path.indexOf('/courses/') === 0) route = ['course-detail', 'ssp-enter-detail'];
  if (!route && path.indexOf('/products/') === 0) route = ['product-detail', 'ssp-enter-product-detail'];
  if (!route && path.indexOf('/learn/') === 0) route = ['lesson', 'ssp-enter-lesson'];
  if (!route && path.indexOf('/dashboard/') === 0) {
    var studentSection = path.split('/')[2] || 'workspace';
    var studentMotion = { attempts: 'ssp-enter-assessment', certificates: 'ssp-enter-certificate', ai: 'ssp-enter-ai', support: 'ssp-enter-support', library: 'ssp-enter-library', orders: 'ssp-enter-commerce', sessions: 'ssp-enter-schedule', account: 'ssp-enter-account', notifications: 'ssp-enter-support', bookmarks: 'ssp-enter-library' };
    route = ['student-' + path.split('/').slice(2).join('-'), studentMotion[studentSection] || 'ssp-enter-dashboard'];
  }
  if (!route && path.indexOf('/admin/') === 0) {
    var adminSection = path.split('/')[2] || 'workspace';
    var adminMotion = { courses: 'ssp-enter-console', products: 'ssp-enter-commerce', orders: 'ssp-enter-commerce', payments: 'ssp-enter-commerce', reimbursements: 'ssp-enter-commerce', media: 'ssp-enter-media', pages: 'ssp-enter-editor', builder: 'ssp-enter-editor', storefront: 'ssp-enter-editorial', settings: 'ssp-enter-settings', users: 'ssp-enter-people', sessions: 'ssp-enter-schedule', support: 'ssp-enter-support', reports: 'ssp-enter-analytics', diagnostics: 'ssp-enter-analytics', assessments: 'ssp-enter-assessment' };
    route = ['admin-' + path.split('/').slice(2).join('-'), adminMotion[adminSection] || 'ssp-enter-console'];
  }
  if (!route) route = ['public-' + pathParts.join('-'), 'ssp-enter-editorial'];

  var main = document.querySelector('main#main');
  if (!main || !window.matchMedia || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  main.setAttribute('data-motion-page', route[0]);
  main.style.setProperty('--ssp-page-enter', route[1]);
  document.documentElement.classList.add('ssp-motion-ready');

  var targets = Array.prototype.slice.call(main.children).filter(function (node) {
    return !node.matches('script, style, template, [hidden], [aria-hidden="true"]');
  });
  Array.prototype.forEach.call(main.querySelectorAll(
    '.grid > .card, .stat-grid > .stat, .ssp-dashboard-grid > *, .ssp-card-grid > *,' +
    '.ssp-home-page > section, .ssp-about-page > section, .ssp-cms-page > section,' +
    '.ssp-contact-grid > *, .ssp-contact-form > h2, .ssp-contact-form > p,' +
    '.hero-m-inner, .ssp-page-title .container, .section-head, .ssp-section-head,' +
    '.ssp-about-grid, .ssp-feature-grid, .ssp-course-grid, .ssp-product-grid,' +
    '.ssp-admin-content > *, .ssp-student-content > *, .ssp-admin-content .card, .ssp-student-content .card,' +
    '.page-head, .ssp-admin-page-head, .stat-grid > *, .table-wrap,' +
    '.ssp-auth-card > *, .ssp-auth-form .field, .ssp-auth-form > button, .ssp-info-card'
  ), function (node) {
    if (targets.indexOf(node) < 0) targets.push(node);
  });
  if (!targets.length) return;

  if (!('IntersectionObserver' in window)) return;
  var observer = new IntersectionObserver(function (entries) {
    entries.forEach(function (entry) {
      if (!entry.isIntersecting) return;
      entry.target.classList.add('ssp-motion-visible');
      observer.unobserve(entry.target);
    });
  }, { threshold: 0.06, rootMargin: '0px 0px -28px 0px' });

  targets.forEach(function (node, index) {
    node.classList.add('ssp-motion-item');
    node.style.setProperty('--ssp-motion-order', String(Math.min(index, 5)));
    observer.observe(node);
  });
}());
