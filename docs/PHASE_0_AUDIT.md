# SmartStudyPro — Phase 0 Repository Audit

**Audit completed:** 8 December 2026  
**Repository:** `Enoch7768/smartstudyproclaude`  
**Branch:** `main`  
**Source baseline:** `b29783e74b9cd074f98485e12cb8db0a1829e62e`

This report supersedes older audit and verification notes in this file. It records source-level findings and GitHub Actions evidence. It does not claim live production or interactive-browser verification.

## 1. Repository inventory

The recursive Git tree at the source baseline contains 325 tracked files:

| Area | Files |
|---|---:|
| Application source under `app/` | 100 |
| Database migrations | 26 |
| PHP views under `resources/views/` | 87 |
| Public JavaScript assets | 7 |
| Public CSS assets | 9 |
| Tests and harness | 21 |
| Documentation | 18 |

## 2. Architecture assessment

SmartStudyPro is a modular PHP monolith using PHP 8.2+, PDO/SQLite, a native router and middleware pipeline, controllers, application services, provider adapters, server-rendered PHP views and vanilla JavaScript/CSS.

**Recommendation: retain this architecture.** It fits the shared-hosting and no-build-step constraints. A framework or CMS rewrite is not required.

The repository includes authentication and security middleware; 26 database migrations; course, lesson, assessment, live-session and certificate services; commerce, payments, inventory and entitlements; a legacy block CMS and a visual document builder; media handling; AI conversations and consent-controlled memory; notifications; diagnostics; provisioning and backup tooling.

## 3. CMS assessment

The visual builder includes a same-origin iframe canvas, element selection, drag/reorder, direct text editing, responsive previews, resizing, a contextual content/design inspector, media selection, reusable sections, theme editing, revisions, publishing and nine SmartStudyPro starter sections, including live course/product collections, FAQ, contact and gallery sections.

It is not yet Wix/Shopify parity. Remaining gaps include:
- A deliberate, explicit migration workflow from legacy blocks to visual documents.
- Richer composition for product and course detail templates.
- Robust local recovery and resolution of stale-revision conflicts.
- Real browser/device and assistive-technology verification.
- A complete visual workflow for the whole site, not only CMS pages and predefined storefront sections.

The old CMS browser-acceptance workflow remains retired. PHP-level checks are not browser acceptance.

## 4. Findings and Phase 1 status

| Finding | Severity at discovery | Current status |
|---|---|---|
| Visitor-dependent `site-actions` HTML could be cached and reused across visitors | P0 security/privacy | Fixed: visitor-dependent site actions, footer settings and copyright nodes bypass shared static artifacts |
| Public media route served images only, preventing builder videos from loading | P0 functional | Fixed: public videos stream with MIME type and byte-range support; private videos remain blocked |
| AI lesson retrieval ignored enrollment expiry | P0 access control | Fixed: AI retrieval and selected-course checks enforce expiry |
| Expired enrollments appeared in student course and assessment listings | P1 consistency | Fixed: expired enrollments are filtered from those listings |
| Provisioning could replace the whole main navigation based on one legacy label | P1 data preservation | Fixed: broad replacement removed; targeted About label normalization retained |
| Provisioning could overwrite legacy About/home content and delete a Learning formats page based on headings alone | P1 data preservation | Fixed: automatic existing-page refresh/deletion helpers removed. Existing content is preserved; a deliberate migration workflow remains to be built |
| AI memory confirmation used inline JavaScript blocked by CSP | P1 reliability | Fixed: confirmation now uses the external AI script |
| Obsolete QA utility created an admin with a known password | P1 operational security | Fixed: `tools/seed-browser-admin.php` removed |
| Visual editor had no unsaved-change navigation warning | P1 reliability | Fixed: browser warning added while changes remain unsaved |
| Duplicate storefront route registrations | P2 maintainability | Fixed: duplicate GET/POST registrations removed |
| Static asset helper accepted parent-directory paths and versioned resources lacked an immutable browser cache policy | P1 security/performance | Fixed: traversal is rejected, cache versions resolve only inside `public/assets`, and Apache caches versioned assets for one year when `mod_headers` is enabled |
| Configurable storage or SQLite database paths could be placed inside the public document root or an unprotected project-root folder | P0 privacy | Fixed: shared private-path validation checks lexical and resolved paths for both storage and SQLite database paths, rejects `public/` including symlink aliases, and permits only the protected `storage/` subtree within the project root; Apache independently denies direct requests to that subtree |
| Main branch protection is disabled | P2 operations | Open; repository metadata reported `protected: false` |
| Shared page head loads several stylesheets and Google Fonts globally | P2 performance | Open |

## 5. Verification baseline

Latest successful main-branch CI run:

- Run: [48086269532](https://github.com/Enoch7768/smartstudyproclaude/actions/runs/48086269532)
- Commit: `888aade1a1a1af689eec4fded8ca34bf36b23309`
- Result: **success**
- Automated PHP suite: **968 passed, 0 failed**
- PHP syntax lint: passed
- JavaScript syntax checks: passed
- Fresh SQLite migrations/provisioning: passed
- PHP built-in server HTTP smoke test (`/health`, static CSS, clean-route 404): passed

Regression coverage includes published-page cache behavior, AI enrollment expiry, student course/assessment visibility, public video streaming, private video denial, provisioning navigation preservation, preservation of edited legacy pages, CSP-compatible AI memory confirmation, single-pass URL decoding, SQLite recovery after a failed commit, structured log redaction, JSON error response consistency, production error detail suppression, asset traversal protection, immutable static caching rules and private storage and SQLite path enforcement, including rejection of unprotected project-root directories and public symlink aliases, plus Apache deny rules for direct storage access.

## 6. Verification limits

This audit used repository source and GitHub Actions. It did not establish:
- Live PayPal or DPO transactions and callback delivery.
- Live Groq, SMTP, Zoom or Google Meet provider behavior.
- Production cPanel/shared-host deployment behavior.
- Real-device browser interactions, screen-reader output or WCAG 2.2 AA conformance.
- Backup restoration, load/concurrency behavior or production incident readiness.

Do not describe the PHP suite as browser, accessibility or production acceptance.

## 7. Phase 1 remaining work

1. Build a safe, explicit content migration tool with preview, backup and preservation of administrator edits.
2. Improve builder save recovery and conflict resolution beyond the unsaved-change warning.
3. Complete visual product and course detail templates and richer storefront composition.
4. Continue consolidating the legacy and visual editing workflows without discarding published content.
5. Review global asset/font loading and branch protection.
6. Perform scoped manual browser/device and accessibility verification without restoring the retired CMS acceptance suite.
