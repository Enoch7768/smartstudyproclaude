# SmartStudyPro — Whole-Product Design Brief

**Status:** Approved direction for implementation  
**Product repository:** `Enoch7768/smartstudyproclaude` (`main`)  
**Visual source of truth:** `Enoch7768/smartbase`, first commit `cdc76885d515c392b3a91d91cef6d312296a4a41`  
**Product:** SmartStudyPro

## Product and audience

SmartStudyPro is a PHP 8.2+ learning and commerce platform. Visitors discover courses and learning resources; students learn in-app or through live/in-person formats, complete assessments, track progress, receive certificates, use a learning library and AI companion, and manage orders. A single administrator operates course content, products, commerce, sessions, students, CMS pages, media, reports and settings. Developer diagnostics are separately restricted.

The design must support prospective learners, signed-in students, administrators and the developer without making the product feel like unrelated applications.

## Evidence inspected

- Current repository default branch: `main`; latest inspected commit: `2d4f851c09c3233c82010660d8d2512b1dc44e0c`.
- Repository inventory: 294 paths; plain PHP 8.2+ with SQLite, no Composer packages or framework.
- Current routes are grouped in `routes/web.php`, `routes/auth.php`, `routes/student.php` and `routes/admin.php`.
- Current view families: public, auth, student, learn, admin, shared components, layouts and errors.
- Current shared stylesheet: `public/assets/css/app.css`; public-only brand overrides: `public/assets/css/brand.css`.
- Current public layout uses `brand.css`, but auth/student/learn/admin layouts do not. The base CSS currently declares a teal primary palette, warm beige surfaces and serif display typography. This conflicts with the Smartbase identity and causes visual divergence between product areas.
- Existing app behavior and architecture are valuable and must be retained: routing, sessions, CSRF, authentication, admin/developer authorization, commerce, payments, learning progress, assessments, certificates, live sessions, media, CMS/page builder, reports and integrations.
- Smartbase's `docs/DESIGN_DIRECTION.md` explicitly identifies its first commit as the authoritative visual baseline and says to improve execution incrementally, not replace the original design.

## Authoritative Smartbase visual direction

Preserve and consistently apply the first-commit SmartStudyPro identity:

- Brand colors: deep navy `#0C086B` and orange `#E66A00`, with their established structural/action roles.
- Typography: Outfit for headings and Plus Jakarta Sans for body copy.
- White/light surfaces, quiet neutral section backgrounds, navy page-title/hero bands and a coherent high-contrast dark theme.
- Recognizable SmartStudyPro logo and original imagery wherever appropriate.
- Familiar button, badge, form, card and navigation language; original rounded-card character (approximately 16px for content cards) where the content calls for a card.
- Welcoming, energetic, clear educational tone. Use orange for meaningful action and emphasis, not as decoration on every element.
- Retain the original public header/footer and page compositions as the visual reference.

The first commit is a **visual reference only**, not a code rollback. Do not reintroduce its legacy CMS, old database/authentication, insecure secrets, obsolete payment paths, external dependency stack or unrelated behavior.

## Product-wide design principle

**One design system; purpose-specific workspaces.** Public marketing, commerce, authentication, student learning, lesson study, administration, page editing and diagnostics must look and feel like SmartStudyPro. They must not all use the same page template:

- Public pages: original Smartbase marketing composition, shared header/footer, branded page-title bands and image-led catalogue/detail layouts.
- Authentication: compact, trustworthy branded forms using the same typography, surfaces, colors, logo and controls.
- Student area: consistent branded navigation and shell, clear course/progress hierarchy, recognizable cards, tables, forms and states.
- Learning player: quiet focused study workspace with branded course navigation and progress; minimize distractions.
- Admin: retain the existing admin information architecture and operational density; apply Smartbase tokens, logo, controls, active states, tables and responsive shell without turning it into a marketing page.
- CMS/page builder: preserve editor workflows and controls; use the same brand foundations while respecting the editor's specialized canvas/inspector composition.
- Diagnostics: keep developer-only access and technical density; apply the shared visual foundation without exposing it to ordinary admins/students.

## Preserve / improve / replace

### Preserve
- All routes, controllers, services, persistence, migrations, authorization, CSRF, validation, payment processing, course progression, CMS editing/publishing/revisions and integrations.
- Existing page-specific information architecture and user journeys.
- Current admin capabilities and developer-only diagnostics.
- Smartbase original brand assets and the first-commit visual direction.

### Improve
- Global design tokens and theme consistency across every layout.
- Typography, visual hierarchy, navigation, buttons, fields, cards, tables, page headers, spacing, focus and interaction states.
- Responsive behavior across phone, tablet, laptop, desktop and wide layouts.
- Empty, loading, validation, success, error, disabled and permission states.
- Contrast, keyboard access, semantic structure, reduced motion and image performance.
- Shared component styling so individual templates stop drifting.

### Replace
- The conflicting teal/beige/serif global theme.
- Inconsistent old logo/wordmark treatments in auth, student, admin and lesson shells.
- Per-layout visual inconsistencies that cause the same control to look unrelated.

### Unknown / must verify
- Actual rendered output at real browser widths; no live browser session has yet been used in this inspection.
- Any template-specific styles or dynamically rendered CMS blocks that may override shared tokens.
- Theme persistence and dark-mode behavior across all layouts.

## Backend verdict

**Backend: NO for this design-unification milestone.** The requested work is visual and interaction consistency. Existing backend behavior remains untouched unless a concrete UI defect proves a safe, necessary correction. No new data model, service, API, dependency, analytics or external integration is required.

## Acceptance criteria

1. Every route/template family uses the same SmartStudyPro brand palette, Outfit/Plus Jakarta Sans typography, logo treatment and component semantics.
2. All current pages and app surfaces are included: public, catalogue/detail, cart/checkout, auth, student dashboard and subpages, learning player, admin and its subpages, page builder/CMS, diagnostics and error states.
3. Page-specific compositions remain appropriate; no forced one-template redesign.
4. Existing routes, actions, permissions, data and workflows remain unchanged.
5. Light/dark themes remain readable and consistent.
6. Responsive layouts have no horizontal overflow or clipped controls at supported widths.
7. Keyboard focus, labels, contrast and reduced-motion behavior remain usable.
8. Changes are recorded in `CHANGELOG.md`.
9. Visual parity is not claimed until real browser inspection is completed.


## 2026-12-01 — Updated visual reference: Mentor-inspired SmartStudyPro

The current redesign direction uses BootstrapMade's Mentor education template as a visual/layout reference, not as a codebase to copy. The target experience combines Mentor's clean education-site composition, image-led hero, strong page hierarchy, course discovery patterns, responsive navigation and restrained motion with SmartStudyPro's own navy/orange identity, original logo, Outfit headings and Plus Jakarta Sans body typography.

This supersedes any interpretation that the current product-wide work should be limited to public-only styling. The shared visual layer is intentionally used by public, authentication, student, learning and admin shells, while each retains its purpose-specific layout. No Bootstrap dependency, template source, route, backend behavior or business workflow is added or replaced.

The current CSS-only pass is a foundation, not proof of complete visual acceptance. Every page family still requires real browser review at desktop, tablet and mobile sizes, including light/dark themes and interactive states.


## Visual direction reset — 2026-12-01

This section supersedes earlier generic card-first styling guidance in this brief.

SmartStudyPro must feel art-directed by a strong human product/design team. References such as Apple, Spotify, Samsung and Vercel are quality benchmarks for craft, not templates to imitate:

- **Apple:** disciplined typography, spacing, composition and detail.
- **Spotify:** distinct personality, discovery and editorial content presentation.
- **Samsung:** confident visual presentation and precise interaction feedback.
- **Vercel:** clarity, technical precision, hierarchy and restraint.

### SmartStudyPro's own signature

- Keep the original navy `#0C086B` and orange `#E66A00`, Outfit display typography, Plus Jakarta Sans body typography and original brand assets.
- Use navy as a confident structural canvas, orange as a deliberate signal, and warm paper/white surfaces to create contrast and rhythm.
- Prefer strong editorial typography, asymmetry, image-led compositions, precise rules, open layouts and meaningful negative space.
- Do not turn every section into a card. Cards are reserved for content that is genuinely an object or needs grouping; lists, indexes, comparisons and narratives should use typography and dividers.
- Avoid default SaaS dashboard patterns, repeated rounded rectangles, decorative gradients, glassmorphism, random icon grids, fake metrics, invented testimonials and ornamental copy.
- Each workspace must have its own composition: discovery should feel editorial, the student area personal and focused, the lesson player immersive, commerce reassuring and admin precise and information-dense.
- Motion must clarify state or add a considered sense of responsiveness. No animation for decoration alone.
- Design decisions must be evaluated in real browser layouts at phone, tablet, laptop and wide desktop sizes.

### Acceptance standard

A screen is not accepted because it is tidy or consistent. It must have a clear hierarchy, a memorable composition, purposeful use of brand color, excellent typography, credible content density, responsive behavior and polished interaction/focus states. It should feel like a coherent SmartStudyPro product rather than a purchased theme or generated template.


## Page-family composition contract — 1 January 2027

A shared design system must not flatten the product into one template. Preserve distinct compositions for the image-led public home; editorial course discovery; immersive course details; shop-like product discovery; object-first product details; quiet cart review; linear checkout; compact authentication; personal student overview; purpose-built student subpages; distraction-reduced learning player; operational admin overview; dense admin indexes and task-specific editors; and specialized CMS/diagnostics. Share brand palette, typography, accessible controls and interaction quality—not identical section order, background rhythm, grid geometry, density or hero treatment. Never add a hero, card grid or metric strip to a page simply because another page has one.
