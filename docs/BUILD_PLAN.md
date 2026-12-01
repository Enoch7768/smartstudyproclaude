# SmartStudyPro — Whole-Product Smartbase Design Plan

**Status:** Baseline inspected; implementation pending  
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
