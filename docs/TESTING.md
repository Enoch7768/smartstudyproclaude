# Testing

Run everything: `php tests/run.php` (filter by file name: `php tests/run.php auth`). The suite uses its own tiny runner (no Composer, no PHPUnit), boots the real application in-process with a fresh SQLite database per group, and drives real requests with sessions and CSRF.

## Result of the last run

692 checks, 0 failures (2026-12-03; CI run [47189121588](https://github.com/Enoch7768/smartstudyproclaude/actions/runs/47189121588), commit `4218f8fcb238ed31dce36396be869b09ddbfddb2`).

| Group | Checks | What it covers |
| --- | ---: | --- |
| Core | 26 | money, safe markup, validation, CMS block validation, CSRF, security headers and routing |
| Authentication | 73 | registration, duplicate email, role protection, login lockout, suspended accounts, session revocation, access matrix, password reset and single administrator |
| Commerce | 39 | free and paid courses, demo gateway, tampered amounts/currencies, duplicate provider events, replayed return URL, ownership and late-payment handling |
| DPO callbacks | 10 | successful-result parsing, token/reference extraction, idempotency, invalid results, missing references, malformed and oversized XML |
| Physical products | 24 | stock reservation, contention, cancellation, delivery and fulfilment |
| Digital products | 15 | read/download entitlements, authorized delivery and revocation |
| Media uploads | 26 | upload validation, private-file safety, visual thumbnail library, search, alt-text updates and safe replacement preserving stable references |
| Reimbursements | 11 | online-only eligibility, amount limits, status transitions and auditability |
| Learning and certificates | 32 | access rules, progress, resume, bookmarks, previews, completion, certificate issuance and verification |
| Assessments | 30 | server-side grading, attempts, time limits, ownership and tampering |
| Live sessions | 20 | meeting links, capacity, registration and attendance |
| CMS | 19 | drafts, publishing, preview, revisions and restore |
| CMS reusable blocks | 13 | shared library, cross-page references, live published updates, revision references, safe deletion and authorization |
| CMS page templates | 3 | selected starter template creation and editable generated sections |
| Storefront layout editor | 11 | catalogue/product section order, related-resource section, required commerce sections, visibility, editable storefront copy and responsive preview controls |
| Administration | 20 | course lifecycle and administrative actions |
| AI companion | 16 | usage limits, retrieval, conversations and provider failure handling |
| Diagnostics | 9 | access restrictions, health checks, support references and log redaction |
| Smoke | 96 | page rendering for supported roles, settings, visual navigation editors, notifications, account and report export |
| AI privacy and memory | 13 | opt-in defaults, consent gating, user isolation, editing and deletion |
| Scheduled reminders | 8 | 24-hour and one-hour session reminders, weekly learning reminders, private-link protection and idempotent dispatch |
| Safe diagnostics summaries | 11 | request IDs, route-template capture, response status, duration, content type and query/body privacy |
| Safe diagnostics export | 6 | developer-only JSON export, structured summaries, redacted logs, no query/body leakage and student denial |
| Theme contrast | 21 | light/dark text and control contrast, focus indicators, theme-aware admin button text and accessible focus states |
| CMS visual builder | 32 | secure pointer/drag ordering and insertion, admin-only access, responsive draft canvas, visual section palette, searchable image picker, rich-text tools, autosave, durable draft undo/redo and inline-edit targets |
| CMS expanded sections | 9 | validated statistics, gallery and editorial quote blocks with safe rendering and editable fields |

Also done by hand against the running server: HTML structure and accessibility scan (one h1, labels, alt text, unique ids, no inline scripts or handlers) on public, student and admin pages; probes for exposed files and path traversal; cookie flags and response headers.

## Not tested

| Item | Status |
| --- | --- |
| PayPal, DPO, Groq, Zoom, Google Meet against the real services | Blocked: needs merchant/provider sandbox credentials. DPO callback parsing is tested, but live callback delivery and provider-side verification are not |
| Full visual accessibility review (dark mode appearance, screen-reader output, keyboard-only authoring, real-device behavior and all templates) | Partial: Chromium CMS acceptance covers the core page-builder flow, responsive editor layout, canvas text/image editing, media upload/search, autosave, undo/redo and publishing [run 47179269993](https://github.com/Enoch7768/smartstudyproclaude/actions/runs/47179269993); full manual and assistive-technology review remains |
| File upload and replacement through the browser form | Chromium acceptance now verifies multipart bulk upload and replacement while preserving stable media references; broader file-type, large-file and private-download device checks remain |
| Load and concurrency | Not run beyond the single-unit contention test |
| Email delivery with `MAIL_DRIVER=mail` | Not run |
| Hosting on cPanel / Apache with `.htaccess` | Not run (tested on PHP's built-in server) |


## Browser acceptance

The active Chromium Playwright workflow (`.github/workflows/cms-browser-acceptance.yml`) runs against the PHP application and a provisioned database. The latest passing browser run currently recorded in this ledger is [47179269993](https://github.com/Enoch7768/smartstudyproclaude/actions/runs/47179269993); it verifies bulk image upload and stable-reference replacement, page creation from a starter template, desktop/mobile editor layout, tablet/mobile preview sizing, inline canvas text editing, visible canvas image replacement through the searchable media picker, autosave, section insertion, undo/redo, drag reorder, publication and public rendering. Since that run, browser coverage has been expanded for gallery-item media targeting, focal point/zoom, shared section design settings and unsaved storefront preview; those newer assertions still need a passing browser run. This is a targeted acceptance path, not a substitute for manual review of every template, browser engine, screen reader or production hosting environment.
