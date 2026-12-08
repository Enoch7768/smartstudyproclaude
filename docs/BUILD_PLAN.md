# SmartStudyPro — Visual Design and Responsive Validation Plan

**Status:** Historical visual-only work plan — shared design foundations and core shells applied; manual visual verification remains a release gate.
**Current product roadmap:** `docs/PRODUCT_IMPROVEMENT_PLAN.md`.
**Phase 0 source baseline:** `docs/PHASE_0_AUDIT.md`.  
**Visual reference:** SmartStudyPro's preserved visual direction, informed by the Smartbase reference repository's first commit `cdc76885d515c392b3a91d91cef6d312296a4a41`

## Goal

Make every SmartStudyPro page and app surface share the approved SmartStudyPro design language while preserving the current PHP application, its page-specific layouts, routes, permissions and functionality.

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

## Remaining work

- Admin operational tables, order detail, payment/reimbursement screens, media library, reports and settings have received a dedicated responsive/light-dark presentation pass. Static source checks are complete for the touched files; local PHP/browser verification remains pending.

1. Review all 79 view templates for page-specific overrides, inline styling and component consistency.
2. Validate all public and commerce flows, authentication states, student routes, lesson states, admin CRUD/editor screens and developer diagnostics.
3. Verify light/dark themes, compact/tablet/desktop widths, keyboard navigation, focus visibility, labels, contrast and reduced-motion behavior.
4. Run PHP lint and the local test harness if a local checkout/runtime is available; do not use GitHub Actions as a substitute.
5. Perform an independent source review, update the changelog and record any browser/runtime checks that could not be performed.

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



## 2026-12-01 — Mentor-inspired redesign pass

The visual direction is now explicitly Mentor-inspired: clean education-template composition, image-led hero, clear navigation, confident page headers, structured catalogue/detail pages and deliberate calls to action. SmartStudyPro retains its own navy/orange brand, logo, Outfit / Plus Jakarta Sans typography and existing PHP implementation. No Bootstrap dependency or copied template source was introduced.

A product-wide CSS refinement layer is now applied through the shared head to public, auth, student, learning and admin layouts. It refines public course/product cards and details, filters, app navigation, student welcome/stat surfaces, admin navigation, auth surfaces and lesson workspace. Existing view markup and server-side contracts were left unchanged in this pass.

**Current validation status:** CSS brace counts are balanced (254/254). Browser rendering at desktop/tablet/mobile, interactive state review, PHP lint and local tests have not yet been performed in this environment. Do not treat the redesign as visually accepted until those checks are completed.

### Next implementation/QA steps
- Inspect real homepage output with populated CMS blocks and compare section composition against the intended Mentor-inspired direction.
- Review all public pages, including cart and checkout, at mobile/tablet/desktop widths.
- Review student dashboard, AI companion, lesson player and all student subpages.
- Review admin dashboard, CMS/page builder and CRUD screens without reducing operational density.
- Correct any selector conflicts or inaccessible contrast discovered in browser inspection.
- Run PHP lint across PHP files and the local test harness; record exact results.


## Homepage page-level pass — applied

The homepage hero, learning-format section, feature grid and no-CMS fallback now have a dedicated Mentor-inspired composition while retaining SmartStudyPro branding. The page wrapper scopes homepage-specific art direction; CMS block data shape and editor workflows remain unchanged. The hero's discovery link targets the About introduction section. Responsive and dark-theme styling is included. Browser verification and full interaction QA remain outstanding.


## Course discovery and detail pass — applied

The course catalogue now has a dedicated discovery/filter panel, clearer result context and refined cards. Course details now use a stronger branded heading, clearer metadata, a structured curriculum/content column and an enrolment summary panel. Search/filter query keys, pagination, course pricing, enrollment logic, cart forms, CSRF fields, curriculum and session data remain unchanged. Responsive styling is included. Browser verification and real purchase/enrolment flow checks remain outstanding.


## Product discovery and detail pass — applied

The product catalogue now has a resource-finder layout and the product detail page has a purchase panel that distinguishes digital read/download access from physical stock, quantity and delivery. Existing pricing and ownership rules, inventory behavior, form contracts, cart actions, CSRF and pagination are preserved. Responsive styling is included. Browser and checkout QA remain outstanding.


## Authentication page pass — applied

Login, registration, forgot-password and reset-password now share a polished Mentor-inspired branded shell with responsive split-screen/compact behavior and consistent field/action styling. Form names, action URLs, autocomplete, validation, CSRF, terms/privacy links and authentication behavior are unchanged. Browser testing of validation, password reset and mobile layouts remains outstanding.


## Student workspace and dashboard pass — applied

The student shell and dashboard now use a clearer branded workspace: white navigation rail, visible active states, refined welcome panel, progress/goal/streak metrics and improved course/session/activity/achievement surfaces. Existing data, calculations, routes, links, notifications, orders and learning actions are preserved. Responsive and dark-theme styles are included. Browser verification across student routes remains outstanding.


## Administrator and learning workspace pass — applied

Admin navigation and dashboard operational panels now share the refined SmartStudyPro workspace system. The learning player has a calmer lesson-reading surface, clearer curriculum navigation, stronger current/completed states and responsive media/lesson controls. Existing data, roles, diagnostics access, forms, routes, CSRF and lesson tracking remain unchanged. Responsive and dark-theme styles are included. Browser validation remains outstanding.



## Cart and checkout page pass — applied

The cart now has a clearer item-review layout and order summary. Checkout uses separated billing, conditional shipping and payment panels with a responsive order summary. Existing cart operations, physical quantity and delivery behavior, billing/shipping field names, payment provider selection, free enrolment, CSRF and server-side pricing remain unchanged. No backend changes were made. Browser and payment regression checks remain outstanding.


## Student workspace subpage pass — applied

Page-level presentation refinements now cover My Courses, Bookmarks, Assessments and attempts, Certificates, Orders and order detail, Account, Notifications and AI companion. The pass improves cards, tables, forms, question choices, order summaries and conversation surfaces with responsive and dark-theme styles. Existing routes, actions, data, CSRF, assessment submission/timing, order/payment controls, account preferences and AI usage handling remain unchanged. Browser and workflow validation remain outstanding.


## Administrator management page pass — applied

The admin consistency pass now covers course/product management and editors, order lists/detail, payments, reimbursements, student lists/profiles, live-session management and settings. It standardizes page headings, filters, tables, editor panels, tabs and responsive forms. Existing filters, CRUD actions, uploads, publishing, reconciliation, shipments, online-only reimbursement eligibility, student status, session operations, settings and CSRF remain intact. No backend changes were made. Browser and admin workflow verification remain outstanding.


## Art-direction reset — started 2026-12-01

The user rejected the template-like, card-heavy direction and approved a more distinctive product experience. This direction supersedes the earlier Mentor-inspired treatment and generic rounded-card conventions.

### New visual standard

- Quality benchmarks: Apple (typographic discipline), Spotify (personality and discovery), Samsung (presentation craft), Vercel (precision and restraint). Do not copy their interfaces.
- Preserve SmartStudyPro's navy/orange identity, Outfit + Plus Jakarta Sans typography and existing brand assets.
- Use editorial composition, strong type, asymmetric image placement, negative space, fine rules and controlled orange accents.
- Stop cardifying every content group. Use cards only when the content itself is a distinct object or requires grouping.
- No fake social proof, fake statistics, generic feature-card grids, gratuitous gradients, glassmorphism or decorative motion.
- Give public discovery, student learning, lesson study, commerce and administration their own art direction while sharing a coherent brand foundation.

### First implementation slice — applied

- Recomposed the homepage hero around a large typographic statement and a real image panel with a sharp, asymmetric frame.
- Replaced the learning-format card grid with a numbered editorial index and horizontal rules.
- Replaced the feature-card grid with a two-column editorial introduction and a structured feature list.
- Reworked the public navigation into a restrained, precise header with a minimal active indicator and square primary action.
- Removed the previous homepage/header selector blocks from the brand stylesheet before adding the new composition, rather than layering a second generic theme over them.
- No PHP backend, CMS fields, routes, controllers, data or commerce behavior changed.
- Browser screenshot review and responsive/accessibility validation are still outstanding.

### Next slices

1. Re-art-direct the student dashboard as a personal learning home, not a grid of generic stat cards.
2. Recompose the course and product discovery experiences around editorial content hierarchy.
3. Rework the learning player for focused, immersive study.
4. Give admin a precise, dense professional interface with task-oriented navigation and fewer decorative panels.
5. Consolidate remaining legacy style rules as each page family is redesigned; validate real browser behavior before acceptance.


### Student dashboard art direction — applied

The student overview now reads as a personal learning home: focused next step, progress-led metric strip, editorial course list, upcoming sessions, activity timeline and milestone list. The repeated stat/card grid has been removed from this page. Existing progress values, routes, course/session links, pending orders, history, achievements and empty states remain intact. Browser validation remains outstanding.



## Course discovery and detail art direction — applied

The generic course-card grid has been replaced with a numbered editorial catalogue, compact finder controls and image-led course entries. Course detail now reads as a structured learning story, with a separate enrolment rail and clear curriculum/session chapters. Existing query parameters, pagination, prices, enrolment and CSRF contracts are unchanged. Responsive source styling is in place; browser and runtime validation remain pending.



## Study resource shop art direction — applied

The product catalogue now uses an editorial resource index instead of repeated product cards. Product details distinguish digital read/download access from physical stock and delivery, with a dedicated purchase rail. Search, sorting, pagination, ownership, pricing, inventory, cart and CSRF contracts remain unchanged. Browser and checkout validation remain pending.



## Focused lesson player art direction — applied

The learning player now prioritizes the lesson itself: course/section context, lesson title, a dedicated media stage, a readable content column and distinct bookmark/completion/navigation controls. Video, audio, image, PDF, downloadable resource and assessment branches remain intact, as do preview, CSRF, progress and next/previous behavior. Browser and media playback validation remain pending.



## Administrator command desk — applied

The admin dashboard now presents operational priorities, database-backed figures, direct task destinations, recent orders, upcoming sessions, stock warnings and audit activity without generic metric cards. Existing metrics and links are preserved, including developer-only diagnostics. Browser and admin workflow validation remain pending.


## Admin catalogues and CMS index — applied

Course and product management now use distinct editorial indexes rather than generic data tables; the CMS page list foregrounds route, block count, status and last update with page creation separated from the index. Existing query parameters, data fields, routes, form names, CSRF and draft-first publishing behavior remain unchanged. Browser validation is pending.


## Admin editors — visual refinement applied

Course/product editing now has clearer editor headers, tabs and form hierarchy. The CMS page builder has a more structured block editing surface and a separate page settings/revision rail. Existing fields, schema-driven block rendering, actions, upload flows, publication, revisions, CSRF and reorder behavior are preserved. Browser interaction validation remains pending.


## Principal admin design pass — applied

Administration now uses a warm neutral system with ink typography, hairline dividers and the existing navy/orange identity used sparingly. Dashboard and index/editor workspaces were refined for hierarchy, tabular figures, keyboard focus, responsive behavior and restrained interaction states. No business logic or route contracts changed. Runtime/browser verification is still required.


## Student learning workspace — applied

Dashboard hierarchy now prioritizes resume-learning, progress, active enrolments and scheduled sessions on a neutral surface. Accent usage is restrained; decorative filler was removed. Existing user-specific values, routes, actions and progress behavior remain intact. Browser validation remains pending.


## Public discovery pages — applied

Course and resource catalogues now share a neutral editorial visual system while keeping their distinct metadata and access/delivery distinctions. Existing filters, sorting, pagination, prices and destinations are preserved. Responsive and dark styles are included; browser validation remains pending.


## Shared brand-system cleanup — applied

Public design tokens now use the committed warm neutral palette. Shared components no longer rely on decorative gradient fills, glow-like shadows or large rounded card surfaces. Brand navy and orange remain semantic anchors. Visual QA across all routes is still required.


## Shared interface restraint — applied

Remaining shared components have been aligned with the no-gradient, low-shadow, hairline-first direction. Authentication, commerce and student subpages now use quieter geometry and clear focus/hover feedback. Media stages retain dark contrast for content visibility. Cross-route visual QA remains pending.


## Authentication and lesson player — applied

Authentication and learning-player surfaces have been aligned to the no-gradient, neutral-first system. Sign-in/register contracts and all lesson media/progress actions remain unchanged. Browser playback, responsive and keyboard verification remain pending.


## Dark-mode contrast correction — applied

Public catalogue, course detail and product purchase surfaces now have explicit dark-mode text, control and divider values. Light-mode colors remain scoped to the light presentation. Visual testing in browser is pending.


## Public content and shared state pass — 2026-12-01

- [x] Add a dedicated stylesheet for shared interface states and public CMS content.
- [x] Refine generic CMS page structure and editorial title hierarchy without changing block schemas or rendering.
- [x] Redesign application error presentation while preserving status-specific destinations, support references, noindex behavior and developer diagnostics.
- [x] Standardize empty states, flash notifications and form-validation summaries.
- [ ] Run PHP lint across changed templates and verify all layouts load the new stylesheet.
- [ ] Validate keyboard focus, screen-reader announcements, reduced motion, dark mode and narrow-screen layouts.
- [ ] Exercise CMS pages, 401/403/404/500 responses, flash dismissal and form validation in the local PHP runtime.

 
## Responsive navigation and accessibility pass — 2026-12-01

- [x] Synchronize responsive navigation disclosure state and assistive-technology visibility.
- [x] Add keyboard entry, Escape handling, focus restoration, outside-click dismissal and focus containment.
- [x] Name public, student and administration navigation landmarks.
- [x] Standardize key navigation touch targets and visible focus indicators.
- [ ] Validate JavaScript syntax and interactions in the local browser at desktop, tablet and mobile breakpoints.
- [ ] Test keyboard-only navigation and screen-reader announcements with real assistive technology.
- [ ] Verify behavior on touch devices and at 200% zoom.
