# SmartStudyPro — Whole-Product Smartbase Design Plan

**Status:** In progress — shared design foundations and core shells applied; full visual verification pending  
**Visual reference:** Smartbase first commit `cdc76885d515c392b3a91d91cef6d312296a4a41`

## Goal

Make every SmartStudyPro page and app surface share the original Smartbase design language while preserving the current PHP application, its page-specific layouts, routes, permissions and functionality.

## Page and journey inventory

### Public and commerce
- Homepage and CMS-driven public pages.
- Course catalogue and course detail.
- Product catalogue and product detail.
- Cart, checkout, payment/demo-payment, payment return/cancel states.
- Certificate verification and media delivery.
- Public contact and CMS-rendered content blocks.

### Authentication
- Login, registration, forgotten password and password reset.

### Student workspace
- Dashboard overview, courses, bookmarks, live sessions, assessments, attempts, results, certificates, library, reader, orders, order detail, notifications, account/preferences and AI companion/conversations.

### Learning workspace
- Course/lesson player, curriculum navigation, media, lesson completion and bookmarks.

### Administrator workspace
- Dashboard, courses, course create/edit, sections/lessons, assessments/questions, products/create/edit/files/inventory, orders/detail/shipping, payments/reconciliation, reimbursements, live sessions/attendance, students/detail/status, CMS pages/editor/preview/revisions, media, reports and settings.

### Developer and shared states
- Developer-only diagnostics, shared flash/confirmation/empty/form-error components, custom errors and not-found behavior.

## Design direction

- Use Smartbase's original navy `#0C086B`, orange `#E66A00`, Outfit headings and Plus Jakarta Sans body typography.
- Restore the recognizable SmartStudyPro logo in every shell.
- Use shared semantic tokens for backgrounds, surfaces, text, muted text, borders, actions, focus, status colors, spacing, radii, shadows and motion.
- Preserve original public compositions and image choices where applicable.
- Give auth, student, learn, admin and diagnostics purpose-specific layouts that still share the same identity.
- Keep light/dark theme behavior consistent.
- Avoid generic SaaS dashboard redesigns, arbitrary gradients, decorative glassmorphism and gratuitous animation.

## Existing architecture

- Plain PHP 8.2+, SQLite, no Composer dependencies or framework.
- Shared styles: `public/assets/css/app.css`; public-specific restoration: `public/assets/css/brand.css`.
- Shared client scripts: `public/assets/js/app.js`, `theme.js`.
- Layouts: `resources/views/layouts/{public,auth,student,learn,admin,bare}.php`.
- Route groups: `routes/{web,auth,student,admin}.php`.
- Existing tests: `php tests/run.php` (confirm runtime/commands before execution).

## Backend: NO

This milestone changes presentation and responsive behavior only. No backend, schema, controller, service, route, payment, auth, permissions or persistence changes are intended.

## Implementation phases

1. **Foundations — applied:** global Smartbase tokens, typography, shared controls, focus styling, navigation/sidebar states, logo and shared head loading are in place. Browser validation is still pending.
2. **Shared shells — applied:** public, auth, student, learning, admin and bare/error shells now use the shared visual foundation and SmartStudyPro identity. Page-specific layout and workflows remain intact.
3. **Public page headers — applied:** catalogue, course/product details and CMS page-title bands use the original Smartbase navy treatment.
4. **Remaining validation:** inspect each view family and all interactive/dark/responsive states, then fix any page-specific drift.

## Original implementation phases (remaining work)

1. **Foundations:** inspect the full shared CSS and all layout shells; establish a global Smartbase token layer; unify typography, theme, focus, buttons, fields, badges, cards, tables, alerts and navigation primitives. Remove conflicting teal/beige/serif defaults only after mapping their consumers.
2. **Shared shells:** apply the real logo, brand identity, navigation, page title, spacing and responsive behavior to public, auth, student, learn and admin layouts. Preserve the admin's information architecture and the study player's focused layout.
3. **Public and commerce:** verify all public templates, catalogue/detail, cart, checkout, payment and verification states inherit the same foundation; preserve CMS blocks and original homepage composition.
4. **Authentication:** refine login/register/forgot/reset form composition and states.
5. **Student workspace:** unify dashboard and all student subpages, including library/reader, assessments/results, certificates, orders, notifications, account and AI.
6. **Learning player:** unify course outline, lesson reading/media, progress, completion and bookmark states.
7. **Admin and CMS:** apply the Smartbase visual system to all admin CRUD/list/detail/editor screens, media, reports, settings and diagnostics without reducing information density or changing functionality.
8. **Regression and review:** re-fetch changed files, run PHP lint and the repository's local test harness if a local runtime is available, inspect route/template coverage, review dark mode and responsive CSS, and use a browser for actual visual checks if available. Record unverified checks honestly.

## Change control

- Work directly on the existing `main` branch only when editing is authorized by the user's request.
- Never replace entire templates or rewrite the CSS wholesale without understanding selectors and callers.
- Preserve all existing form names, action URLs, CSRF fields, data attributes, IDs, route parameters and server-rendered values.
- Avoid backend/controller changes unless a concrete visual issue cannot be solved safely in presentation code.
- Update `CHANGELOG.md` after each coherent implementation batch.
- Do not modify GitHub Actions/CI workflows.

## Acceptance checklist

- [ ] Shared tokens match Smartbase identity in every layout.
- [ ] No teal/beige/serif theme leaks into auth/student/learn/admin.
- [ ] Correct SmartStudyPro logo appears in all shells.
- [ ] All public, auth, student, learn, admin and diagnostics templates covered.
- [ ] Existing functionality and server-side contracts unchanged.
- [ ] Light and dark themes verified.
- [ ] Compact, tablet and desktop layouts verified.
- [ ] Keyboard focus, labels, contrast and reduced motion reviewed.
- [ ] PHP lint and local tests run where available.
- [ ] Final diff independently reviewed and changelog updated.


## Exact view-template coverage

The repository inventory contains 79 PHP view templates. Every listed template is in scope for the shared visual system; page-specific layout and functionality remain intact.

### admin

- `resources/views/admin/assessment.php`
- `resources/views/admin/course-edit.php`
- `resources/views/admin/course-new.php`
- `resources/views/admin/courses.php`
- `resources/views/admin/dashboard.php`
- `resources/views/admin/diagnostics.php`
- `resources/views/admin/lesson-form.php`
- `resources/views/admin/media.php`
- `resources/views/admin/order.php`
- `resources/views/admin/orders.php`
- `resources/views/admin/page-edit.php`
- `resources/views/admin/pages.php`
- `resources/views/admin/payments.php`
- `resources/views/admin/product-edit.php`
- `resources/views/admin/product-new.php`
- `resources/views/admin/products.php`
- `resources/views/admin/reimbursements.php`
- `resources/views/admin/reports.php`
- `resources/views/admin/session-form.php`
- `resources/views/admin/sessions.php`
- `resources/views/admin/settings.php`
- `resources/views/admin/user.php`
- `resources/views/admin/users.php`

### auth

- `resources/views/auth/forgot.php`
- `resources/views/auth/login.php`
- `resources/views/auth/register.php`
- `resources/views/auth/reset.php`

### components

- `resources/views/components/blocks/contact.php`
- `resources/views/components/blocks/courses.php`
- `resources/views/components/blocks/cta.php`
- `resources/views/components/blocks/faq.php`
- `resources/views/components/blocks/features.php`
- `resources/views/components/blocks/formats.php`
- `resources/views/components/blocks/hero.php`
- `resources/views/components/blocks/image.php`
- `resources/views/components/blocks/products.php`
- `resources/views/components/blocks/testimonials.php`
- `resources/views/components/blocks/text.php`
- `resources/views/components/confirm.php`
- `resources/views/components/course-card.php`
- `resources/views/components/empty.php`
- `resources/views/components/flash.php`
- `resources/views/components/form-errors.php`
- `resources/views/components/head.php`
- `resources/views/components/product-card.php`

### errors

- `resources/views/errors/error.php`

### layouts

- `resources/views/layouts/admin.php`
- `resources/views/layouts/auth.php`
- `resources/views/layouts/bare.php`
- `resources/views/layouts/learn.php`
- `resources/views/layouts/public.php`
- `resources/views/layouts/student.php`

### learn

- `resources/views/learn/lesson.php`

### public

- `resources/views/public/cart.php`
- `resources/views/public/checkout.php`
- `resources/views/public/course.php`
- `resources/views/public/courses.php`
- `resources/views/public/demo-payment.php`
- `resources/views/public/home-fallback.php`
- `resources/views/public/page.php`
- `resources/views/public/product.php`
- `resources/views/public/products.php`
- `resources/views/public/verify.php`

### student

- `resources/views/student/account.php`
- `resources/views/student/ai.php`
- `resources/views/student/assessments.php`
- `resources/views/student/attempt.php`
- `resources/views/student/bookmarks.php`
- `resources/views/student/certificate.php`
- `resources/views/student/certificates.php`
- `resources/views/student/courses.php`
- `resources/views/student/dashboard.php`
- `resources/views/student/library.php`
- `resources/views/student/notifications.php`
- `resources/views/student/order.php`
- `resources/views/student/orders.php`
- `resources/views/student/reader.php`
- `resources/views/student/result.php`
- `resources/views/student/sessions.php`

