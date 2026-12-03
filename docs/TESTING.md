# Testing

Run everything: `php tests/run.php` (filter by file name: `php tests/run.php auth`). The suite uses its own tiny runner (no Composer, no PHPUnit), boots the real application in-process with a fresh SQLite database per group, and drives real requests with sessions and CSRF.

## Result of the last run

628 checks, 0 failures (2026-12-03; CI run [47166093840](https://github.com/Enoch7768/smartstudyproclaude/actions/runs/47166093840), commit `57f32b138b208a8871d5af5f93cc908f73fab185`).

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
| Real browsers (layout at phone, tablet, desktop widths; dark mode appearance; keyboard focus order; screen readers) | Not run: no browser was available in the build environment |
| File upload and replacement through the browser form | Service validation, safe replacement and stable-reference behavior are tested; real multipart browser upload remains unverified |
| Load and concurrency | Not run beyond the single-unit contention test |
| Email delivery with `MAIL_DRIVER=mail` | Not run |
| Hosting on cPanel / Apache with `.htaccess` | Not run (tested on PHP's built-in server) |
