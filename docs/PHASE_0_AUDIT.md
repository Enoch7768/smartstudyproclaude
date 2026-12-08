# SmartStudyPro — Phase 0 Repository Audit

**Audit checkpoint:** 8 December 2026
**Phase 0 status:** IN PROGRESS — the architecture and critical-path review is updated, but the full file-by-file pass and production-host verification are not complete.  
**Repository:** `Enoch7768/smartstudyproclaude`  
**Branch:** `main`  
**Source baseline:** `98c418865b020bd14ba3a46ce9d89b0634c6fac8`

This checkpoint supersedes older inventory and verification notes in this file. It records source-level findings and GitHub Actions evidence. It is not a final Phase 0 sign-off and does not claim live production or interactive-browser verification.

## 1. Repository inventory

The recursive Git tree at the source baseline contains 330 tracked files across 57 directories (387 tree entries):

| Area | Files |
|---|---:|
| Application source under `app/` | 113 |
| Database migrations | 27 |
| PHP views under `resources/views/` | 88 |
| Public JavaScript assets | 7 |
| Public CSS assets | 16 |
| Tests and harness | 23 |
| Documentation | 18 |

## 2. Architecture assessment

SmartStudyPro is a modular PHP monolith using PHP 8.2+, PDO/SQLite, a native router and middleware pipeline, controllers, application services, provider adapters, server-rendered PHP views and vanilla JavaScript/CSS.

**Recommendation: retain this architecture.** It fits the shared-hosting and no-build-step constraints. A framework or CMS rewrite is not required.

The repository includes authentication and security middleware; 27 database migrations; course, lesson, assessment, live-session and certificate services; commerce, payments, inventory and entitlements; a legacy block CMS and a visual document builder; media handling; AI conversations and consent-controlled memory; notifications; diagnostics; provisioning and backup tooling.

## 3. CMS assessment

The visual builder includes a same-origin iframe canvas, element selection, drag/reorder, direct text editing, responsive previews, resizing, a contextual content/design inspector, media selection, reusable sections, theme editing, revisions, publishing and nine SmartStudyPro starter sections, including live course/product collections, FAQ, contact and gallery sections.

It is not yet Wix/Shopify parity. Remaining gaps include:
- A preview-first migration workflow now inspects legacy sections, offers a downloadable JSON source backup, validates the reviewed source checksum at import time and preserves original page-block rows and revision history. Manual production-data rehearsal remains required.
- Product and course detail templates now support reorderable/visible sections, editable section headings and unsaved responsive previews. Full visual block-tree composition and richer dynamic data binding remain incomplete.
- Automatic three-way merging of conflicting document trees is not implemented; stale drafts are protected from overwrite and can be exported or discarded.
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
| Visual editor had no durable browser recovery after a tab close or crash | P1 reliability | Fixed: page-specific local drafts persist during edits; same-revision drafts can be restored and stale-revision drafts are locked for export/discard without overwriting the server |
| New accounts could sign in without proving control of their email address | P1 account integrity | Fixed: registration remains pending until a hashed, expiring email-verification token is confirmed; resend invalidates previous tokens and uses a non-enumerating response |
| Expired enrollments remained in AI personalization and scheduled reminder context | P1 access consistency | Fixed: AI memory context, learning reminders and live-session reminders now exclude expired enrollments |
| Repurchasing a course after its enrollment expired reused the expired enrollment row | P1 commerce integrity | Fixed: expired active/completed rows are closed before renewal; suspended enrollments remain suspended and are blocked at cart and fulfilment boundaries |
| Learning progress services did not independently recheck enrollment expiry | P1 access consistency | Fixed: lesson start, completion and bookmarking validate published content and current enrollment state at the service boundary |
| Stale-order cleanup ignored a payment currently being initialized | P2 payment reliability | Fixed: recent `initiated` and `pending` payment attempts both protect the order from stale cleanup |
| Relative builder and rich-text links could contain backslashes normalized by browsers into external URLs | P1 link safety | Fixed: schema validation and both renderers reject literal and encoded backslashes |
| Checkbox labels in the shared form helper emitted raw markup | P1 output safety | Fixed: labels are escaped by default; trusted static template markup requires an explicit opt-in |
| Failed media record persistence could leave an orphaned copied file | P2 storage hygiene | Fixed: copied files and partial records are cleaned up when persistence fails |
| Password reset token validation and consumption were split across a transaction boundary | P1 account security | Fixed: tokens are revalidated and atomically claimed inside the password update transaction |
| Failed-login logs retained raw IP addresses | P2 privacy | Fixed: failed-login log context now stores a site-specific hash rather than the raw address |
| Global system pages could be deleted or renamed through legacy page management | P1 CMS integrity | Fixed: system pages are protected and legacy edit routes return administrators to the visual site editor |
| Maintenance/key-generation scripts relied only on web-server deny rules | P2 defense in depth | Fixed: shared tool bootstrap and certificate key generation now require CLI execution |
| Migration backup failures could be silently ignored and backups had weak permission guarantees | P1 data protection | Fixed: migrations stop if a private, non-empty pre-migration backup cannot be created; backup files require mode 0600 |
| Scheduled maintenance did not prune rate-limit and expired authentication-token rows | P2 data hygiene | Fixed: the scheduled reminder task now prunes old rate-limit keys and used/expired password-reset and email-verification tokens |
| Published HTML artifacts ignored the configured private storage path | P1 deployment reliability | Fixed: artifacts now use `STORAGE_PATH`; provisioning and diagnostics check private HTML and public compiled-CSS directories |
| ZIP/Office uploads have no malware scanner or full archive validation | P1 upload safety | Open: current checks validate extension, MIME and ZIP magic only; no antivirus or archive-entry inspection is performed |
| Admin reports view expected a different data contract and linked to unsupported CSV URLs | P2 admin usability | Fixed: reports now render the AnalyticsService datasets and use the supported `?export=...` and `course` query parameters; route/content assertions added |
| Assessment grace-period checks used the system clock while attempt timing used the application clock | P2 test/time consistency | Fixed: both deadline and grace calculations now use the same UTC application clock |
| Duplicate storefront route registrations | P2 maintainability | Fixed: duplicate GET/POST registrations removed |
| Static asset helper accepted parent-directory paths and versioned resources lacked an immutable browser cache policy | P1 security/performance | Fixed: traversal is rejected, cache versions resolve only inside `public/assets`, and Apache caches versioned assets for one year when `mod_headers` is enabled |
| Configurable storage or SQLite database paths could be placed inside the public document root or an unprotected project-root folder | P0 privacy | Fixed: shared private-path validation checks lexical and resolved paths for both storage and SQLite database paths, rejects `public/` including symlink aliases, and permits only the protected `storage/` subtree within the project root; Apache independently denies direct requests to that subtree |
| Main branch protection is disabled | P2 operations | Open; repository metadata reported `protected: false` |
| Shared page head loads several stylesheets and Google Fonts globally | P2 performance | Open |

## 5. Verification baseline

Latest successful main-branch CI run:

- Run: [48099697300](https://github.com/Enoch7768/smartstudyproclaude/actions/runs/48099697300)
- Commit: `73a50ccecbd825d089d88bfe2a5c93897ef187ad`
- Result: **success**
- Automated PHP suite: **1030 passed, 0 failed**
- PHP syntax lint: passed
- JavaScript syntax checks: passed
- Fresh SQLite migrations/provisioning: passed
- PHP built-in server HTTP smoke test (`/health`, static CSS, clean-route 404): passed

Regression coverage includes published-page cache behavior, AI enrollment expiry and privacy context, expired enrollment renewal and reminder filtering, learning-service expiry enforcement, student course/assessment visibility, public video streaming, private video denial, provisioning navigation preservation, preservation of edited legacy pages, CSP-compatible AI memory confirmation, single-pass URL decoding, SQLite recovery after a failed commit, structured log redaction, JSON error response consistency, production error detail suppression, asset traversal protection, immutable static caching rules and private storage and SQLite path enforcement, including rejection of unprotected project-root directories and public symlink aliases, plus Apache deny rules for direct storage access, email-verification token lifecycle and cleanup, atomic password-reset issuance/consumption, global system page protection, safe rich-text URLs, media cleanup, rate-limit cleanup, stale-order payment initialization, mandatory migration backups and admin reports route/data rendering.

## 6. Phase 0 closure status and verification limits

The comprehensive file-by-file review is still open. This checkpoint has reviewed the core runtime, major controllers/services, integrations, middleware, support utilities, critical migrations, tests and deployment scripts. All 88 PHP views have had their output expressions and template-variable contracts scanned; a complete contextual, line-by-line review of every tracked file and the CSS assets remains open. Remaining audit work includes the remaining service/controller edge paths, complete migration-to-model reconciliation, backup/restore rehearsal and production exception-path review.

Open operational/privacy gaps include no self-service account export/deletion, no automated provider refunds, no SMTP client, no backup restore automation, and a PHP Sodium requirement for certificate signing. Main branch protection is also still disabled. ZIP/Office malware scanning remains an upload-safety gap.

## 7. Verification limits

This audit used repository source and GitHub Actions. It did not establish:
- Live PayPal or DPO transactions and callback delivery.
- Live Groq, SMTP, Zoom or Google Meet provider behavior.
- Production cPanel/shared-host deployment behavior.
- Real-device browser interactions, screen-reader output or WCAG 2.2 AA conformance.
- Backup restoration, load/concurrency behavior or production incident readiness.

Do not describe the PHP suite as browser, accessibility or production acceptance.

## 8. Phase 1 remaining work

1. Build a safe, explicit content migration tool with preview, backup and preservation of administrator edits.
2. Complete visual product and course detail templates and richer storefront composition.
3. Continue consolidating the legacy and visual editing workflows without discarding published content.
4. Review global asset/font loading and branch protection.
5. Perform scoped manual browser/device and accessibility verification without restoring the retired CMS acceptance suite.
