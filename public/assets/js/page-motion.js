(function () {
  'use strict';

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
    '/admin/reports': ['admin-reports', 'ssp-enter-analytics']
  };

  var route = routes[path];
  if (!route && path.indexOf('/courses/') === 0) route = ['course-detail', 'ssp-enter-detail'];
  if (!route && path.indexOf('/products/') === 0) route = ['product-detail', 'ssp-enter-product-detail'];
  if (!route && path.indexOf('/learn/') === 0) route = ['lesson', 'ssp-enter-lesson'];
  if (!route && path.indexOf('/dashboard/') === 0) route = ['student-page', 'ssp-enter-dashboard'];
  if (!route && path.indexOf('/admin/') === 0) route = ['admin-page', 'ssp-enter-console'];
  if (!route) route = ['public-page', 'ssp-enter-editorial'];

  var main = document.querySelector('main#main');
  if (!main || !window.matchMedia || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

  main.setAttribute('data-motion-page', route[0]);
  main.style.setProperty('--ssp-page-enter', route[1]);
  document.documentElement.classList.add('ssp-motion-ready');

  var targets = Array.prototype.slice.call(main.children).filter(function (node) {
    return !node.matches('script, style, template, [hidden], [aria-hidden="true"]');
  });
  if (!targets.length) {
    targets = Array.prototype.slice.call(main.querySelectorAll(':scope > section, :scope > .card, :scope > .grid, :scope > .welcome'));
  }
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
