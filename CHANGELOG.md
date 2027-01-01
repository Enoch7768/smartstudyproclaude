# Changelog

## Unreleased

### Unified application interface — 31 December 2026
- Added one shared design-system layer loaded by the global head across public, authentication, student, learning and administrator layouts.
- Standardized shared typography, control sizing, focus treatment, content surfaces, borders, radii and responsive workspace navigation while preserving each area’s distinct information architecture and workflows.
- Aligned student, admin and lesson navigation around the same high-contrast navy rail, readable labels, active states and keyboard focus treatment.
- Added regression assertions to ensure every layout receives the shared stylesheet and mobile navigation continues to use the existing accessible disclosure contract.
- Browser-wide visual verification and complete route-by-route screenshots remain a release gate; source-level checks alone do not prove pixel-perfect rendering.

## Unreleased

### Central media library ingestion — 12 December 2026
- Made the Media Manager the only administrator-facing upload destination for reusable application media. Course covers, lesson assets and product files now select validated existing library records instead of uploading separate copies.
- Removed the visual builder's direct upload endpoint and file-drop/paste upload paths; its picker now only selects public library images and videos.
- Restricted new resumable upload sessions and the background worker to the Media Manager endpoint while retaining the shared secure media validation/storage service for private support attachments.
- Kept detached product files in the Media Manager instead of silently deleting unreferenced library assets.
- Added regression coverage for media-library-only selection, upload routing and asset retention.


### Phase 5 storefront course availability — 11 December 2026
- Show remaining places on course detail pages using active/completed enrollments and unexpired checkout seat reservations; full courses no longer present an enrol/add-to-cart action.
- Kept transactional checkout and database capacity checks as the final authority for concurrent requests.
- Added regression coverage. CI passed **1,577 assertions, 0 failures**, including PHP/JavaScript lint, fresh provisioning and built-in-server smoke tests.


### Phase 5 commerce currency integrity — 11 December 2026
- Enforced a single currency across a digital product's active read/download prices; conflicting updates are rejected atomically without replacing the current price.
- Prevented guest carts with incompatible or mixed currencies from merging into an account cart; both carts and their contents remain intact for the user to resolve.
- Added regression coverage. CI passed **1,575 assertions, 0 failures**.


### Phase 5 builder renderer cleanup — 11 December 2026
- Fixed default section rendering when optional `props.tag` is absent; the renderer now uses the validated fallback consistently and no longer emits undefined-array-key warnings.
- Regression coverage captures renderer warnings; CI passed **1,570 assertions, 0 failures**.


### Phase 5 cart mutation integrity — 11 December 2026
- Serialized cart quantity updates and removals inside the active-cart transaction; revalidated physical stock before changing quantities and refreshed cart activity timestamps.
- CI passed **1,568 assertions, 0 failures**.


### Phase 5 product deletion integrity — 11 December 2026
- Made product deletion atomic with order checks and cart-line cleanup; products with existing orders remain protected, and stale cart entries are removed when an unpurchased product is deleted.
- Added regression coverage for purchased-product protection and cart cleanup.
- CI passed **1,566 assertions, 0 failures**.


### Phase 5 product publication integrity — 11 December 2026
- Moved product status transitions and publish-readiness checks into one SQLite immediate transaction; invalid digital products remain drafts until required files exist.
- Normalized generated P-256 test coordinates to the fixed-width COSE representation so the WebAuthn regression fixture is deterministic.
- CI passed **1,561 assertions, 0 failures** across PHP/JavaScript lint, fresh provisioning, built-in-server smoke test and the complete regression suite.


### Phase 5 digital delivery continuity — 11 December 2026
- Protected the last digital file required by published read/download options, active entitlements and non-cancelled orders; file removal now checks and mutates inside one transaction.
- Verified safe replacement workflows and continued access for existing readers and download purchasers after removing a redundant combined file.
- CI passed **1,556 assertions, 0 failures**.


### Phase 5 digital delivery continuity — 11 December 2026
- Protected the last digital file required by published read/download options, active entitlements and non-cancelled orders; file removal now checks and mutates inside one transaction.
- Allowed safe replacement workflows when alternate files cover the same access type; verified existing read and download entitlements continue to work after removing a redundant combined file.
- CI passed **1,556 assertions, 0 failures**.


### Phase 5 cart concurrency hardening — 11 December 2026
- Serialized active-cart creation and cart-item add/update decisions inside SQLite immediate transactions to prevent duplicate active carts and duplicate course lines under concurrent requests.
- Revalidated item availability and currency inside the cart mutation transaction; preserved physical quantity aggregation and the single-quantity course/digital rules.
- CI passed **1,551 assertions, 0 failures** with provisioning, PHP/JavaScript lint and built-in-server smoke tests.


### Phase 5 visual editor interaction reliability — 11 December 2026
- Added pointer capture to builder resize handles, canvas drag/reorder and slide-grid gestures so interactions complete when the pointer leaves the original element or iframe.
- Regression checks added; CI passed **1,545 assertions, 0 failures**.


### Phase 5 CMS publishing and cart merge — 11 December 2026
- Moved publish snapshot reads and validation into the same SQLite immediate transaction as published revision creation; verify document page identity before rendering artifacts.
- Made guest-cart merging transactional and preserve duplicate physical-item quantities rather than silently ignoring them; course and digital access remain single-quantity.
- CI passed **1,545 assertions, 0 failures**, including fresh provisioning, PHP/JavaScript lint and built-in-server smoke checks.


### Phase 5 checkout integrity — 11 December 2026
- Revalidated cart ownership, active state, item availability and server-side prices inside the checkout transaction before creating order snapshots or reserving stock/course seats.
- Made cart conversion conditional on the same authenticated owner and active state; added a checkout replay regression assertion.


### Phase 4 AI companion reliability closeout — 11 December 2026
- Closed implementation after the latest main-branch CI run passed 1,538 assertions with zero failures; live Groq credentials and real-browser assistive-technology checks remain explicit release gates.
- Documented user-controlled conversation deletion, retained aggregate usage accounting, bounded history, request-rate-only student limits and provider verification requirements.

### Phase 5 CMS and commerce — started 11 December 2026
- Began a focused audit of the existing visual builder, publishing pipeline, storefront controls, cart/order creation and inventory reservations. The existing CMS and payment architecture will be extended, not replaced.


### Native Windows batch installer
- Replaced the Python/Tkinter desktop wizard with a single native `setup.bat` first-run installer; removed the Python installer entirely.
- Added PHP runtime/extension checks, safe `.env` creation/preservation, existing-database and port-conflict protection, automatic Ed25519 certificate-key generation/verification, database migrations and base provisioning.
- Added masked, confirmed administrator password entry via built-in Windows PowerShell and PHP standard input; the registration remains pending until email verification.
- Added optional demo seeding and automatic local PHP server launch/browser opening.

### Repository hardening and builder integration — 7 December 2026
- Unified visual page editing, publication and revision restoration while preserving an import path for unconverted legacy pages.
- Connected global theme controls to the public site and added live navigation, CSRF-protected contact forms, data-driven course/product repeaters and product-grid layout controls.
- Protected assessment history and attempt limits; restricted live-session links to registered students with current enrollment; changed notification reads to CSRF-protected POST.
- Added Sodium-aware certificate verification, expanded diagnostics, stricter money parsing, historical media-reference checks and course/product sitemap entries.
- Hardened the PHP built-in-server router and added atomic AI daily-token reservations.
- Added dedicated visual editing for the global site header and footer, with published documents rendered across public pages and the legacy templates retained as fallback.
- Retired the legacy CMS browser smoke script; CI now syntax-checks every shipped JavaScript asset.

### Wix-style visual editor expansion
- Added free-position canvas dragging with responsive relative offsets while retaining sibling reordering and nesting.
- Added direct rich-text formatting for bold, italic, underline and safe links, with server-side allowlist sanitization before publishing.
- Added a site-wide theme panel for SmartStudyPro colours and typography tokens, applied by the renderer.
- Added an in-editor public image library picker with direct, rate-limited image uploads, plus upload and management links to the existing media manager.
- Exposed the existing CMS block schemas in the visual editor so imported SmartStudyPro sections can be edited in place, including repeatable content rows and media fields.
- Added element duplication and keyboard shortcuts for duplicate and delete.
- Added native spacer, divider and decorative shape elements to the visual palette.
- Added image focal-point presets alongside crop-fit controls for more precise image composition.
- Added in-editor gallery image management, including media-library insertion, per-image descriptions and captions.
- Extended the media picker to public video assets, with direct video uploads and poster-image selection for video elements.
- Added ready-to-use Hero, Features, Testimonials and Call-to-action section templates built from editable SmartStudyPro-native elements.
- Added an explicit Save action and made Publish wait for any outstanding draft save.
- Added a revision-history panel and server-side restore action; restoring an older version creates a new revision rather than erasing later history.
- Added floating selection actions for duplicate/delete, plus visual alignment, spacing distribution, line-height, visibility and layer-order controls.
- Reworked the workspace into a Wix-style three-part layout: tool rail, left insert/site panels, live canvas and a dedicated right-side contextual design inspector (which moves below the canvas on mobile).
- Added an in-editor site page navigator and quick page creation that opens the new page directly in the visual editor.
- Added page title, URL and SEO metadata editing directly inside the visual editor.
- Added a reusable section library: administrators can save complete visual sections, insert them on other pages with fresh node identities, and manage saved sections without changing existing page copies.
- Protected media assets referenced by visual documents, historical revisions and saved reusable sections from accidental deletion.
- Extended focused tests for free positioning, rich-text sanitization, shared theme output and media picker access; no browser acceptance tests added.

### Visual-first page editing
- Replaced the raw CSS-property inspector with administrator-facing visual design controls for colour, typography, alignment, spacing, corners and element width.
- Added direct double-click editing for heading and paragraph content on the page canvas, with plain-text paste handling and autosaved document history.
- Renamed the inspector to Design and updated canvas guidance around dragging, placing and editing page content.
- Kept responsive breakpoint selection, drag-to-reorder, drag-to-insert, resize handles, snapping, undo/redo and revision-aware autosave connected to the same document model.


### Visual builder canvas rendering fix
- Replaced the imported-CMS text placeholders with server-rendered SmartStudyPro sections inside the same-origin editor canvas.
- Reused the existing CMS block renderer for hero, features, testimonials, formats, courses, products, CTA and other imported section types instead of duplicating their templates in JavaScript.
- Added stable node identifiers to rendered markup so imported sections remain selectable, reorderable and resizable.
- Loaded the site's actual frontend stylesheets into the iframe canvas so imported sections use their real typography, layout and responsive presentation.
- Added an authenticated, CSRF-protected canvas render endpoint and regression coverage for real imported section markup.
- Kept the original CMS block rows and public rendering path unchanged.


### Visual site builder — Phase 4
- Added pointer-based element reordering and drag insertion from the Add panel, with insertion targets and alignment guides.
- Added eight-direction resize handles with 8-pixel snapping and breakpoint-specific dimensions.
- Wrapped image and video previews in editable containers so media elements also expose resize handles.
- Added a contextual property inspector for supported node content and appearance settings, including responsive overrides and element deletion.
- Kept edits in the existing immutable command history and revision-aware autosave pipeline; server-side document validation remains authoritative.
- Added focused responsive geometry schema tests; no browser acceptance tests were added.


### Visual site builder — Phase 3
- Added a branded visual editor workspace inside the existing administrator shell, with Add, Layers and Pages panels and a same-origin iframe canvas.
- Added an immutable document editing store with command snapshots, undo/redo history, keyboard shortcuts and short-window command merging.
- Added canvas selection, synchronized nested layer selection, desktop/tablet/mobile viewport controls and draft autosave with optimistic revision conflict handling.
- Added an explicit legacy-content import entry point that preserves existing CMS block records and revisions.
- Kept drag-and-drop, resizing and the full property inspector scoped to Phase 4.
- Added focused route/access and editor-shell tests; no browser acceptance tests were added.


### Visual site builder — Phase 2
- Added a server-side renderer for visual documents, including semantic elements, safe text and links, responsive breakpoint overrides, theme variables, media, forms and product catalogue output.
- Added a compatibility node that preserves existing CMS block types and content through the established block renderer.
- Added an explicit, admin-only legacy import endpoint. Imports create a visual document revision without deleting or rewriting existing CMS block rows.
- Integrated visual documents with the existing draft preview, page revision snapshots and publish workflow. Public routes continue to serve legacy snapshots when no visual document has been published.
- Added focused tests for import safety, compatibility rendering, responsive styles, escaping and public publishing.
- Publishing now writes versioned static HTML outside the web root and a separate compiled CSS asset under the public assets directory, using atomic file replacement and checksum verification.
- Public pages serve verified artifacts while retaining live rendering for reusable content and catalogue-bound sections.
- Added canonical, Open Graph, Twitter and JSON-LD WebPage metadata, plus dynamic sitemap.xml and robots.txt endpoints.
- Fixed responsive breakpoint declarations so tablet and mobile rules override desktop inline styles.
- Page revision restore now restores visual document snapshots as a new document revision without deleting the original legacy CMS records.
- Expanded Phase 2 coverage for artifact integrity, published asset links, SEO output, sitemap/robots responses and visual revision restore.


### Visual site builder — Phase 1
- Added versioned JSON documents for visual page layouts, with per-page revision history and a shared theme-token record.
- Added a strict document schema for the initial node vocabulary, responsive style overrides, bounded document size/depth and safe URLs/CSS values.
- Added admin-only document read/save/history endpoints using the existing session, administrator and CSRF middleware.
- Added optimistic revision checks to prevent stale editors from overwriting newer work.
- Preserved existing block-based CMS pages until a deliberate legacy-to-builder import is implemented in a later phase.
- Added focused schema, persistence, conflict and access-control tests.



## 31 December 2026 — Workspace design consistency follow-up

- Unified student, administrator and lesson navigation surfaces, link colours, active states and hover states through the shared design-system stylesheet, including selector specificity needed to override legacy workspace rules.
- Aligned navigation links with the shared 44px control height and control radius.
- Replaced the missing About-image fallback with the existing SmartStudyPro hero image asset in the block renderer and checked-in published home/About snapshots.
- Added regression checks for the image fallback, shared navigation cascade, and control geometry.

- Tightened the administrator console header at phone widths by hiding secondary environment and account metadata while preserving the primary controls, preventing the measured narrow-screen header from pushing the workspace beyond the viewport.


## 1 January 2027 — Distinct page-family experiences

- Differentiated course discovery, product browsing, course details, product details, cart and checkout while retaining SmartStudyPro's shared brand tokens.
- Strengthened the personal learning-led student overview and the precise, information-dense admin console/index compositions.
- Documented a page-family composition contract to prevent future generic one-template redesigns.
- Added regression checks for page-family styling and responsive composition. Real-browser review remains required before visual acceptance.
