# Changelog

## 2026-12-06 — Front-facing pages rebuilt to mirror the original SmartStudyPro site

- Added `ssp-front.css` and `front.js`: navy/orange palette, Outfit and Plus Jakarta Sans, white header, navy page banners, three-column footer, scroll-to-top, light and dark themes.
- New shared `site-header` and `site-footer` components. The header has a centred menu, theme, cart and account icons and an Explore Courses button. The footer has contact details, Quick Navigation, Core Educational Offerings (`config/app.php`) and social buttons that appear only when `SOCIAL_*` values are set in `.env`.
- Sign-in, registration and password pages keep their original split-screen layout.
- New CMS **About** block (text, key points, button and image) and a hero accent. Fresh installs seed the reference home page (hero, About, Explore Popular Courses) and About/Contact pages. Existing databases keep their own content.
- Inner pages (About, Courses, Products, course and product detail, Cart, Checkout, Contact) use a centred banner with breadcrumb. The contact block shows location, phone and email cards beside the form.
- Fixed: `hero.php` no longer fails (and silently disappears) when a hero block has no layout options stored.
- Fixed: hero headline, footer headings and call-to-action headings were dark on dark navy.
- Declared the `sodium` and `simplexml` PHP extensions in the README and CI; the DPO gateway and certificate signing need them.
- Default main menu is now Home, About Us, Courses, Products, Contact.

## 2026-12-03 — Visual CMS editing and media workflow expanded

- Added a searchable image-library dialog with thumbnails, filename/description search, preview, clear-selection and upload/manage entry points.
- Added safe media replacement. The media record keeps its stable public ID, so existing page/product references remain valid; replacements must pass the original category's upload validation.
- Added drag-and-drop section insertion from the block palette onto the draft canvas, while preserving keyboard-operable add controls.
- Added rich-text formatting controls for bold, italic, links and lists; preview editing routes rich text to the toolbar to avoid flattening markup.
- Expanded the controlled section library with statistics, gallery and editorial quote blocks.
- Added configurable related-resource sections and a responsive storefront preview for catalogue/product detail.
- Added regression coverage for media replacement, section insertion, rich-text tools, expanded blocks and storefront safety.
- CI passed lint, fresh migrations and all 628 assertions (run [47166093840](https://github.com/Enoch7768/smartstudyproclaude/actions/runs/47166093840)).
- Remaining P0 acceptance: complete visual storefront composition, image crop/focal-point controls, unsaved storefront-layout preview, and real-browser/device verification.


## 2026-12-03 — Configurable commerce storefront layouts

- Added a dedicated storefront editor for catalogue and product-detail section ordering and visibility.
- Added editable catalogue and product-description copy while keeping product results, checkout/purchase actions, pricing, inventory and access rules protected.
- Wired the public catalogue and product detail pages to the saved section configuration, including responsive layout behavior.
- Added regression coverage for administrator access, public rendering, section order and required purchase controls.
- CI passed PHP lint, fresh migrations and all 620 assertions (run [47165033406](https://github.com/Enoch7768/smartstudyproclaude/actions/runs/47165033406)).


## 2026-12-03 — Persistent CMS draft history

- Added a server-side draft snapshot history with a bounded 50-step window per page.
- Added secure administrator-only undo/redo endpoints; changes remain drafts and never publish automatically.
- Wired the visual editor controls to the persistent history cursor and kept their enabled state synchronized after autosave and section reorder.
- Added migration 022 and regression coverage for saved edit, undo, redo and student authorization.
- CI passed PHP lint, fresh migrations and all 579 assertions (run [47161507716](https://github.com/Enoch7768/smartstudyproclaude/actions/runs/47161507716)).


## 2026-12-03 — Visual CMS navigation and page templates

- Added visual main/footer navigation editors with drag ordering, add/remove actions and keyboard move controls while retaining server-side URL validation.
- Added five page starter templates: blank, about/story, course landing, resource collection, FAQ and contact (six choices including blank).
- Added template selection during page creation; generated sections remain editable in the visual builder.
- Added SRS acceptance requirements for storefront template editing and draft undo/redo. These remain open where not yet implemented.
- Latest verified CI passed PHP lint, fresh migrations and 573 assertions (run [47159528063](https://github.com/Enoch7768/smartstudyproclaude/actions/runs/47159528063)).


## 2026-12-03 — CMS visual editing and media workflow expanded

- Added a visual section palette and background autosave for block content, with server-side validation and an unsaved-change guard.
- Added a searchable image library with thumbnails and editable alt text; image fields now show selected-image previews.
- Added click-to-select from the draft canvas and double-click inline editing for supported text fields; changes flow through the validated autosave path.
- Expanded regression coverage for media library, autosave and inline editing. CI passed PHP lint, fresh migrations and all 566 assertions (run [47157601723](https://github.com/Enoch7768/smartstudyproclaude/actions/runs/47157601723)).


## 2026-12-03 — CMS drag-and-drop and responsive preview verified

- Fixed route precedence for the full-order endpoint and validated exact block permutations server-side.
- Added draggable section handles, asynchronous order persistence, and embedded draft preview with desktop/tablet/mobile viewport widths.
- Kept keyboard-accessible move-up/move-down controls and restricted changes to authenticated administrators.
- CI passed PHP lint, fresh migrations and all 550 assertions; 13 new CMS builder assertions pass.


## 2026-12-03 — CMS priority raised to P0

- Product owner explicitly elevated the visual CMS/page builder to release-critical priority, overriding its former P1 schedule.
- PRD, SRS, implementation plan and traceability now require a polished visual canvas, drag-and-drop composition, responsive preview, visual media library and safe publishing workflow.
- Initial implementation adds validated server-side full-order persistence, visual drag handles, and embedded desktop/tablet/mobile draft preview. The first slice now passes 13 focused CMS builder regression assertions. Inline live editing, visual media picker, autosave/undo-redo and full browser acceptance remain open.


## 2026-12-03 — Light/dark theme contrast corrections

- Corrected admin primary-button foregrounds to use the theme-aware `--on-primary` token, preventing pale dark-theme buttons from retaining white text.
- Updated keyboard focus indicators and form-focus borders to use accessible theme focus tokens; the light focus color now meets 3:1 non-text contrast.
- Added 21 automated checks for WCAG AA text contrast, focus contrast and admin control token usage.
- Latest CI passed PHP lint, fresh migrations and all 525 automated assertions.


## 2026-12-03 — Safe diagnostics export

- Added a developer-only JSON export containing the latest redacted system log summaries and safe request summaries.
- Export omits log context, user identifiers, query strings, request headers, request bodies and response bodies; student access is denied.
- Added six regression assertions for export shape, download headers, query privacy and authorization.
- Latest CI passed PHP lint, fresh migrations and all 504 automated assertions.


## 2026-12-03 — Safe request summaries in diagnostics

- Added request IDs and bounded summaries for failed or slow requests, storing route templates, status, duration and content type only.
- Added a developer-only diagnostics table; query strings, headers, request bodies and response bodies are not stored.
- Retained only the latest 1,000 summaries and added regression tests for route normalization and query privacy.
- Latest CI passed PHP lint, fresh migrations and all 498 automated assertions.


## 2026-12-03 — Scheduled learning and live-session reminders

- Added an idempotent CLI reminder dispatcher for registered live-session attendees (24-hour and one-hour reminders) and students inactive for seven days (weekly learning reminders).
- Reminder links point to authenticated session/course pages; private meeting URLs are never copied into notification text.
- Added a dispatch ledger, CLI-only runner, 15-minute deployment cron instructions and regression coverage.
- Latest CI passed PHP lint, fresh migrations and all 487 automated assertions.


## 2026-12-03 — CMS reusable block verification

- Confirmed the reusable CMS block feature with 14 regression assertions covering cross-page references, published content propagation, revision references, deletion safety and authorization.
- Latest CI run passed PHP lint, fresh migrations and all 479 automated assertions.


## 2026-12-03 — Shared reusable CMS content blocks

- Added a reusable block library that lets administrators save existing page blocks and insert shared references on other pages.
- Shared content edits propagate across every page using the block, including already-published pages; page revision snapshots preserve the shared reference.
- Deleting a library item detaches references while retaining the latest content on each page.
- Added admin audit events and automated coverage for reuse, cross-page propagation, published updates, revision references, safe deletion and authorization.


## 2026-12-03 — Requirements traceability baseline

- Added a living PRD/TRD/SRS/application-flow/UI/UX/build-plan traceability ledger that distinguishes implemented behavior, partial work and environment-blocked verification.
- Updated the testing record to the latest verified CI result: 465 assertions, zero failures, including DPO callback and AI privacy/memory coverage.
- Corrected deviation notes where optional or unrequested enhancements had been described as though they were mandatory specification requirements.


## 2026-12-03 — DPO push-payment callback verification

- Implemented DPO `pushPayments` XML callback parsing with strict size, successful-result, transaction-token and company-reference validation; optional callback metadata does not block mobile-money notifications.
- Matched the callback company reference to the stored payment and re-verified the transaction directly with DPO before applying payment state or fulfilling an order.
- Added DPO's required XML acknowledgement response and retryable server-error handling when verification is temporarily unavailable.
- Added automated callback parsing, malformed-payload, unpaid-result, fraud-code, missing-reference and payload-size tests.
- DPO's merchant portal must be configured with `/payments/webhook/dpo`; live callback delivery still requires merchant credentials and sandbox verification.


- Updated the course catalogue's filtered empty state to clearly tell learners when no courses match their search.

- Fixed malformed fully qualified service namespaces in the public course detail view so PHP lint can proceed.

## 1.0.0 (initial build)

- Core framework, 16 migrations, authentication and access control.
- Courses, curriculum, lessons, assessments, certificates, live sessions.
- Products (digital and physical), inventory, cart, checkout, payments, shipments, reimbursements.
- CMS with page builder, media library, settings, reports, diagnostics.
- AI companion with usage limits.
- 434 automated checks.

## 2026-12-01 — Restore the original SmartStudyPro public brand

- Used the first-commit Smartbase visual baseline as the reference: navy/orange identity, Outfit headings, Plus Jakarta Sans body text, photographic navy-overlay hero, split About section, original logo and dark footer.
- Copied the original SmartStudyPro logo and homepage hero photograph into the current app's public assets; no runtime dependency on the Smartbase repository.
- Updated only the public layout and homepage hero block, with a public-only stylesheet so the working admin workspace and its styling remain untouched.
- Preserved existing CMS blocks, routes, authentication, catalogue, commerce, and all server-side functionality.
- Added responsive navigation and layout styling plus reduced-motion support.
- Browser rendering and local PHP/test verification are still required before visual acceptance.


## 2026-12-01 — Product-wide Smartbase design foundations

- Added a product-wide project brief, skill-fit review and implementation plan.
- Restored the Smartbase navy/orange semantic tokens and Outfit / Plus Jakarta Sans typography in the shared stylesheet so non-public application areas no longer inherit the unrelated teal/beige/serif theme.
- Loaded the shared brand typography and public brand layer from the common document head, not only the public layout.
- Applied a consistent SmartStudyPro logo treatment to authentication, student and admin shells.
- Unified shared controls, cards, tables, focus treatment, sidebar states and dark-surface foundations while preserving page-specific shells and workflows.
- No backend, routes, data, permissions or business logic changed.

- Follow-up consistency pass: corrected the duplicated auth wordmark, branded the focused lesson shell and added a branded minimal header for bare/error surfaces; constrained the full logo to fit the admin rail.

- Restored the original Smartbase navy page-title band across the course/product catalogues, course/product detail pages and CMS public pages; content and commerce forms remain unchanged.
- Accessibility polish: darkened orange primary-action surfaces for stronger white-text contrast, corrected dark-theme button text, and aligned certificate, chat and lesson surfaces with the shared brand system.
- Scope documentation now enumerates all 79 PHP view templates across public, auth, student, learning, admin, components, layouts and error surfaces; shared-shell coverage is intended to cascade across the full inventory.


## 2026-12-01 — Mentor-inspired SmartStudyPro redesign

- Applied a new Mentor-inspired visual layer to the existing SmartStudyPro PHP product, using BootstrapMade Mentor as a layout and experience reference rather than copying its source or adding Bootstrap dependencies.
- Refined the public header, photographic hero, page-title bands, section rhythm, catalogue cards, product/course details, filters, curriculum, calls to action and footer.
- Extended the same SmartStudyPro visual language to student and admin application shells, side navigation, dashboard welcome and metric cards, authentication and the focused lesson workspace.
- Preserved existing PHP templates, CMS content, route contracts, form actions, CSRF fields, business logic, payments, roles and persistence; this batch changes CSS only.
- Added responsive refinements, visible focus treatment and reduced-motion behavior.
- Source-level CSS brace check: 254 opening and 254 closing braces. This is not a substitute for browser rendering or PHP/application tests.
- Browser screenshots, interactive flow checks and local PHP test execution remain outstanding.


## 2026-12-01 — Homepage redesign, first page-level pass

- Reworked the CMS hero block with a stronger Mentor-inspired composition, more deliberate visual hierarchy, a branded Discover / Learn / Become signature and a working in-page discovery link.
- Refined the homepage learning-format section into four responsive editorial cards and the feature section into a consistent two-row benefit grid.
- Added a homepage-only wrapper so homepage art direction can evolve without unintentionally changing CMS pages.
- Improved the no-CMS homepage fallback so first-run installations still receive a branded, useful landing page with course and resource entry points.
- Preserved the existing CMS block fields, editor workflows, published page content, course/product queries, URLs and all backend behavior.
- Added responsive and dark-theme styles plus reduced-motion-compatible behavior; CSS source brace check: 319 opening and 319 closing braces.
- Browser visual review and PHP test execution remain pending; no screenshot-based acceptance is claimed.


## 2026-12-01 — Course catalogue and course detail redesign

- Reworked the course catalogue heading and breadcrumb treatment with a clearer learning-oriented introduction.
- Reorganised search, delivery format, category, level, price and sorting controls into a dedicated course finder panel; added a conditional clear-filters link without changing query names or GET behavior.
- Improved result-count context and course-card presentation, retaining existing catalogue results, pagination and empty-state behavior.
- Refined course detail page structure with branded metadata header, improved content hierarchy, course-cover treatment and a more prominent enrolment summary panel.
- Preserved all existing course fields, price logic, enrollment conditions, CSRF protection, cart actions, curriculum, sessions, URLs and controller behavior.
- Added responsive layouts for filter fields, course cards and enrolment panel; CSS source brace check: 390 opening and 390 closing braces.
- Browser review and runtime tests remain outstanding.


## 2026-12-01 — Study resource catalogue and product detail redesign

- Reworked the product catalogue into a resource-finder experience with search, digital/physical type, category and sort controls, clear-filter behavior, result context and refined product cards.
- Refined product detail presentation with branded metadata, image treatment and a clear purchase panel for digital read/download options and physical stock, quantity and delivery information.
- Preserved product type logic, read/download pricing, ownership checks, inventory limits, delivery fees, cart form fields, CSRF protection, routes, pagination and existing controller behavior.
- Added responsive and dark-theme styles; stylesheet source brace check: 427 opening and 427 closing braces.
- Browser validation and checkout tests remain outstanding.


## 2026-12-01 — Authentication experience redesign

- Refined the shared authentication shell into a branded split-screen experience on larger screens, with a compact focused form surface on smaller devices.
- Applied consistent typography, form-field sizing, validation spacing, action buttons, logo treatment and focus styling across login, registration, forgotten-password and reset-password screens.
- Added light/dark theme treatments and responsive behavior.
- Preserved form actions, input names, autocomplete values, required fields, terms/privacy links, CSRF fields, validation components and authentication behavior.
- Stylesheet source brace check: 462 opening and 462 closing braces. Browser review and auth-flow tests remain outstanding.


## 2026-12-01 — Student dashboard redesign

- Refined the student workspace navigation, top bar, active states and responsive shell.
- Improved the dashboard welcome area, learning progress presentation, weekly goal, streak, course/certificate metrics, course list, upcoming sessions, recent activity and achievement cards.
- Added page-scoped dashboard structure and light/dark responsive styling without changing dashboard data or introducing fabricated metrics.
- Preserved user greeting, course continuation links, progress calculations, order notices, session data, history, achievements and all existing navigation/actions.
- Stylesheet source brace check: 525 opening and 525 closing braces. Browser and student workflow tests remain outstanding.


## 2026-12-01 — Administrator and learning workspace redesign

- Refined the admin shell, navigation rail, active states, top bar, dashboard metrics and operational panels while retaining the existing information architecture and data density.
- Refined the focused lesson workspace with clearer course navigation, active/completed lesson states, readable content width, media presentation and lesson navigation controls.
- Preserved all dashboard figures, alerts, diagnostics links, order/session/audit data, permissions, lesson media routes, assessment actions, bookmarks, completion forms, CSRF fields and learning progress behavior.
- Added responsive and dark-theme styling; stylesheet source brace check: 603 opening and 603 closing braces.
- Browser rendering and admin/student learning flow tests remain outstanding.



## 2026-12-01 — Cart and checkout experience redesign

- Added a clearer cart heading and review context, improved item-card hierarchy and a more prominent order summary.
- Refined checkout into distinct billing, delivery and payment panels with a persistent order summary on wider screens and a stacked layout on smaller screens.
- Added light/dark theme treatments, responsive spacing, payment-method selection states and reduced-motion behavior.
- Preserved cart update/remove forms, item identifiers, physical-product quantity controls, shipping address fields, billing fields, payment provider values, free-enrolment behavior, CSRF fields and server-confirmed totals.
- No controller, service, route, database or payment logic was changed.
- Source structure checks only; browser checkout, payment-provider and physical-delivery regression testing remain outstanding.


## 2026-12-01 — Student workspace subpage redesign

- Extended the student visual system across My Courses, Bookmarks, Assessments, assessment attempts, Certificates, Orders, Order Details, Account, Notifications and the AI companion.
- Improved course cards, saved-lesson rows, data tables, certificate panels, account forms, order summaries, assessment question choices, notification rows and the chat/conversation workspace.
- Added responsive layouts and dark-theme treatments while preserving the existing page data, routes, actions, CSRF fields, assessment timing/submission, order/payment controls, profile and preference forms, notification behavior and AI usage limits.
- No student controllers, services, routes, database structures or business rules were changed.
- Browser and interactive regression checks remain outstanding.


## 2026-12-01 — Administrator management page consistency pass

- Extended the SmartStudyPro admin visual system across course and product lists/editors, orders and order detail, payments, reimbursements, student lists/profiles, live-session management and settings.
- Added consistent page headings, filter surfaces, table treatments, editor panels, section tabs and responsive form layouts.
- Preserved operational data, filters, editor fields, upload forms, publish/unpublish actions, payment reconciliation, shipment and reimbursement controls, student status actions, session scheduling/cancellation, settings forms and CSRF protection.
- Kept the existing single-administrator permission model and all backend/controller behavior unchanged.
- Browser review and admin workflow regression checks remain outstanding.


## 2026-12-01 — SmartStudyPro art-direction reset

- Rejected the generic, card-heavy Mentor-style treatment as the final visual direction and established a distinctive product-art-direction standard informed by (but not copying) Apple, Spotify, Samsung and Vercel.
- Rebuilt the homepage hero as a typographic, asymmetric image composition; changed learning formats to an editorial index and features to a structured list.
- Reworked public navigation with restrained type, fine active-state indicators and a precise square action.
- Removed the prior homepage/header selector rules from the stylesheet before defining the new composition; retained the remaining page-family styling while those areas await redesign.
- Kept the existing CMS content fields, image lookup, routes, CTAs, theme behavior and backend contracts intact.
- Browser review and real responsive validation remain pending; no visual acceptance is claimed yet.


## 2026-12-01 — Personal learning home redesign

- Rebuilt the student overview around a personal greeting, focused next-step area, progress-led metrics strip, editorial course rows, session schedule, recent activity and milestone list.
- Removed the previous four-card statistic grid and repeated course/session cards from the dashboard composition.
- Preserved all server-rendered values and actions: current course and progress, course/session destinations, streak activity, weekly goal, course count, certificates, pending order links, recent lesson history, achievements and empty states.
- Replaced the old dashboard-specific CSS rules instead of layering the previous card grid beneath the new composition.
- No student controller, service, route, data or persistence logic changed. Browser interaction and responsive checks remain pending.



## 2026-12-01 — Course discovery and detail art direction

- Replaced the course catalogue's repeated three-column card grid with a numbered editorial course index, image-led entries, clear delivery/category/level metadata and direct course exploration links.
- Reworked the course finder as a restrained, two-part search and filter area with compact controls and clearer result context.
- Re-composed course detail as a long-form learning story with an asymmetric cover, numbered content chapters, outcomes, requirements, curriculum and session index; separated the enrolment decision into a quiet sticky purchase rail.
- Preserved all GET filter names, sorting, pagination, course prices, delivery labels, course/lesson/session values, enrollment conditions, cart form action, hidden fields and CSRF protection. No controller, service, route or data changes.
- Added responsive layouts and reduced-motion handling. Browser screenshots, actual PHP lint and live enrolment flow verification remain outstanding.



## 2026-12-01 — Study resource shop art direction

- Replaced the product catalogue card grid with a numbered resource index that distinguishes digital editions from physical items and surfaces category, access type, stock state and starting price.
- Re-composed product detail around a clear resource story and a separate purchase rail. Digital read/download choices remain visibly distinct; physical stock, quantity and delivery information remain grouped at the point of purchase.
- Preserved product search/type/category/sort query names, pagination, read/download prices, ownership checks, inventory rules, quantity limits, delivery fees, cart fields and CSRF protection. No backend behavior changed.
- Added responsive and reduced-motion styles. Browser and checkout validation remain outstanding.



## 2026-12-01 — Focused lesson player art direction

- Reworked the lesson page into a focused study sequence: compact course/section context, strong lesson title, dedicated media stage, readable lesson body and clearly separated lesson actions.
- Gave audio, downloadable resources and assessments purpose-specific presentation while retaining the existing video, audio, image, PDF, download and assessment delivery paths.
- Preserved preview messaging, media URLs, assessment start action, bookmark and completion/undo forms, CSRF fields, previous/next lesson links and automatic next-lesson behavior.
- Refined the course contents rail and top bar to keep navigation distinct from the study surface. Responsive and dark-theme source styles are included; browser/media playback and lesson-tracking validation remain outstanding.



## 2026-12-01 — Administrator command desk redesign

- Re-composed the admin overview as an operational command desk: live business figures in a compact ledger, a conditional attention queue, direct task links, recent orders, upcoming sessions, low-stock items and audit activity.
- Removed the repeated four-stat-card and two-column generic panel composition from the dashboard.
- Preserved all database-backed metrics, recent-order/session/stock/audit records, status links, developer-only diagnostics visibility and existing admin destinations. No permissions, routes, controller data or business rules changed.
- Added responsive and dark-theme styles. Operational browser and admin workflow validation remain outstanding.


## 2026-12-01 — Admin catalogue and CMS index redesign

- Replaced course and product management tables with compact operational indexes that distinguish course delivery, student/lesson counts, digital access, physical stock, publication state and price.
- Reworked the CMS page index to foreground public address, block count, publication state and last update, and separated page creation into a focused draft-creation area.
- Preserved search/status query parameters, all edit destinations, product/course values, status badges, page type labels, CSRF protection, form field names and the existing draft-first CMS publishing workflow.
- Added responsive layouts, focus-friendly link affordances and dark-theme styles. Actual browser and editor workflow checks remain outstanding.


## 2026-12-01 — Admin editor workspaces

- Refined course and product editor headers and section tabs to make context, publication state and editor destinations easier to scan.
- Re-composed the CMS page builder with clearer block accordions, field spacing and a distinct page-settings/revision rail. Responsive layouts keep page controls accessible on smaller screens.
- Preserved every existing editor field, option source, form action, multipart upload, CSRF token, section/lesson reorder/delete action, publication action, revision restore, block schema and page preview route. No editor business logic changed.
- Browser interaction, media upload and publish/restore checks remain outstanding.


## 2026-12-01 — Principal design pass: administration system

- Rebuilt the admin shell around warm paper, ink and hairline structure; removed the heavy purple sidebar treatment and rounded navigation surfaces.
- Tightened operational typography, numeric alignment, status/action contrast, responsive spacing and keyboard focus states. Dark mode uses the same restrained palette logic.
- Reworked dashboard ledger, attention queue, workbench and operations lists with tabular figures, quieter dividers and purposeful hover states.
- Replaced generic management copy with concrete descriptions of the actual course, product and CMS work. No application data, routes, permissions or workflow logic changed.


## 2026-12-01 — Student learning workspace design pass

- Replaced the large navy dashboard slab with a neutral progress-led focus area; reserved navy for the primary continuation action and orange for progress/action signals.
- Rebalanced the student shell, course list, session dates, activity and achievement rows around warm paper, ink and hairline dividers.
- Removed decorative monogram treatment and replaced motivational filler with clear, task-specific learning language. Preserved all live user values, progress calculations, destinations, order notices and empty states.
- Added responsive and dark-theme treatment with reduced-motion support. Runtime validation remains outstanding.


## 2026-12-01 — Public course and resource discovery pass

- Removed oversized dark catalogue headers in favor of warm editorial paper surfaces, ink display type and restrained brand signals.
- Unified course and resource indexes around image-led entries, precise metadata, readable descriptions, visible pricing and compact filters; preserved each catalogue's distinct purchase/learning model.
- Replaced broad motivational copy with explicit course delivery and product access language. Search names, filter options, sort values, pagination and route destinations are unchanged.
- Refined course/product detail hierarchy and responsive/dark treatments. Browser verification remains outstanding.


## 2026-12-01 — Brand-system cleanup

- Normalized the public design tokens to the warm-paper/ink palette and removed decorative shadow tokens.
- Removed gradient treatments from shared title bands, calls to action, hero overlays, footer accents and authentication surfaces; replaced them with deliberate solid brand or neutral fields.
- Removed soft floating-card treatment from shared public card components in favor of square geometry, hairline borders and direct interaction states.


## 2026-12-01 — Shared interface restraint pass

- Removed remaining ornamental ring motifs and heavy card hover elevation from shared public/authentication/student components.
- Reduced corner radii and eliminated decorative shadows in catalogue, commerce, account, notification, AI chat and authentication surfaces; action and focus feedback remains visible through color, border and outline changes.
- Kept the lesson/media stage dark where contrast serves playback, while the surrounding application remains neutral.


## 2026-12-01 — Authentication and lesson-player finish

- Replaced the sign-in/register split-panel slogan with a clear statement of the actual learning formats. Authentication now uses solid ink, neutral paper and square controls instead of decorative rings and soft elevation.
- Refined lesson typography and converted the audio lesson stage from a large navy panel to a neutral listening surface. Media playback remains on a dark stage for contrast; assessment and download materials use the shared neutral system.
- Preserved authentication routes, field names, validation, CSRF, session-expiry messaging, lesson media URLs, assessment start, bookmark, completion, undo and lesson navigation actions.


## 2026-12-01 — Dark-mode contrast correction

- Corrected dark-mode-only border scoping in course detail sections and added explicit dark surfaces/text for course and resource indexes, filter controls, pricing rails and purchase details.
- Kept light-mode hairlines and warm neutral fields independent from dark-mode tokens.


## 2026-12-01 — CMS and admin editor workspace refinement

- Added a dedicated admin-only stylesheet so editor presentation can evolve without expanding the shared public/student design layer.
- Refined course and product editor headers, tabs, forms, labels, controls, focus states and dark-mode surfaces with warm neutrals, precise hairlines and square geometry.
- Reworked the CMS page builder into a clearer content-block workspace with explicit composition context, collapsible block controls, a responsive settings/revision rail and a more usable add-block row.
- Removed the fixed inline two-column grid constraint so the CMS editor can collapse cleanly on tablet and mobile widths.
- Preserved all editor field names, schema-driven fields, form actions, CSRF tokens, media selection, page/block save and reorder actions, publishing, revision restore and deletion behavior.
- Source changes were committed directly to main. PHP lint, browser rendering, responsive screenshots, keyboard interaction and live CMS publish/restore checks remain outstanding.


## 2026-12-01 — Admin operations and reporting surfaces

- Added a dedicated admin operations layer for management tables, filters, detail panels, status/action rows, key-value summaries and responsive order detail layouts.
- Refined payments and reimbursement tables, order item and shipment panels, student management lists, session indexes and media library surfaces through shared admin-scoped styles.
- Reworked the media upload area into a structured responsive form and clarified the library's public-image/private-learning-file distinction.
- Reworked report section headings and export actions into a consistent reporting hierarchy; clarified the purpose of the report date/course filters.
- Refined the settings workspace while keeping integration secrets server-side and preserving the existing settings fields.
- Added explicit dark-mode surfaces and mobile/tablet adaptations. Existing routes, query parameters, exports, form names, CSRF tokens, upload handling, reimbursement eligibility and order/shipment/payment actions are unchanged.
- Static source review only; PHP lint, browser screenshots, upload, export, payment reconciliation, shipment and reimbursement workflows remain to be run locally.


- Follow-up within this pass: aligned student detail, session scheduling, lesson editing and assessment management screens with the same admin editor system. Upload controls, assessment question forms, attendance actions, student status changes and certificate revocation remain wired to their original endpoints.


## 2026-12-01 — Public CMS content and shared interface states

- Added a dedicated shared interface-state stylesheet for public CMS pages, error states, empty states, notifications and form-validation summaries.
- Improved generic CMS page structure and title hierarchy without changing CMS block rendering, content fields or page routing.
- Re-composed application errors with clearer status, explanation, support reference and next-step actions; retained 401/403/404 destinations, noindex behavior and developer-only diagnostic detail.
- Refined reusable empty states, flash notifications and form-error summaries with clearer hierarchy and accessible live/alert semantics.
- Loaded shared state styling through the common head component and kept error styling compatible with both the public layout and the bare 500-response layout.
- Preserved flash message types, dismissal hooks, validation summary conditions, CSRF and form behavior. No controllers, routes, services or database logic changed.
- Source-level review only; PHP lint, keyboard/screen-reader review, browser screenshots and live CMS/error-state workflows remain outstanding.

 
## 2026-12-01 — Responsive navigation and accessibility pass

- Improved mobile navigation disclosure state across public, student, admin and lesson layouts: synchronized expanded/hidden state, native inert behavior and responsive breakpoint changes.
- Added keyboard focus entry, Escape-to-close with focus restoration, outside-click dismissal and Tab focus containment for open mobile navigation panels.
- Added explicit navigation landmark names to public, student and administration navigation.
- Standardized minimum touch targets and visible keyboard focus treatments; refined mobile drawer depth and touch-device link spacing.
- Preserved navigation destinations, active-route logic, sidebar controls, theme behavior and existing application actions.
- Source-level review only. Runtime JavaScript validation, real-device testing, screen-reader checks and visual breakpoint QA remain outstanding.


## 2026-12-01 — CI PHP syntax repair

- Corrected an over-escaped fully qualified `App\\Support\\Str` namespace in the public product catalogue view that caused PHP 8.2 lint to fail.
- No routes, data, pricing, filtering, pagination or product behavior changed.
- GitHub Actions is being rerun against the updated main branch; migration and test results must be checked separately after lint passes.


## 2026-12-01 — Follow-up PHP syntax repair

- Corrected over-escaped `App\\Services\\CourseService` and `App\\Support\\Str` namespaces in the public course catalogue view after the next CI lint run exposed the same escaping defect.
- Course filters, delivery/level labels, descriptions, prices, pagination and routes are unchanged.
- Rechecking the full PHP lint, fresh database migration and test suite on GitHub Actions.
