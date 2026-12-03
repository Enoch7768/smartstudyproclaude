# Testing

Run everything: `php tests/run.php` (filter by file name: `php tests/run.php auth`). The suite uses its own tiny runner (no Composer, no PHPUnit), boots the real application in-process with a fresh SQLite database per group, and drives real requests with sessions and CSRF.

## Result of the last run

504 checks, 0 failures (2026-12-03; CI run [47149972823](https://github.com/Enoch7768/smartstudyproclaude/actions/runs/47149972823), commit `c56afd8e12917358187a45bc9f3466efcda2d1d2`).

| Group | Checks | What it covers |
| --- | ---: | --- |
| Core | 26 | money, safe markup, validation, CMS block validation, CSRF, security headers and routing |
| Authentication | 73 | registration, duplicate email, role protection, login lockout, suspended accounts, session revocation, access matrix, password reset and single administrator |
| Commerce | 39 | free and paid courses, demo gateway, tampered amounts/currencies, duplicate provider events, replayed return URL, ownership and late-payment handling |
| DPO callbacks | 10 | successful-result parsing, token/reference extraction, idempotency, invalid results, missing references, malformed and oversized XML |
| Physical products | 24 | stock reservation, contention, cancellation, delivery and fulfilment |
| Digital products | 15 | read/download entitlements, authorized delivery and revocation |
| Media uploads | 14 | upload validation and private-file safety |
| Reimbursements | 11 | online-only eligibility, amount limits, status transitions and auditability |
| Learning and certificates | 32 | access rules, progress, resume, bookmarks, previews, completion, certificate issuance and verification |
| Assessments | 30 | server-side grading, attempts, time limits, ownership and tampering |
| Live sessions | 20 | meeting links, capacity, registration and attendance |
| CMS | 19 | drafts, publishing, preview, revisions and restore |
| CMS reusable blocks | 14 | shared library, cross-page references, live published updates, revision references, safe deletion and authorization |
| Administration | 20 | course lifecycle and administrative actions |
| AI companion | 16 | usage limits, retrieval, conversations and provider failure handling |
| Diagnostics | 9 | access restrictions, health checks, support references and log redaction |
| Smoke | 94 | page rendering for supported roles, settings, notifications, account and report export |
| AI privacy and memory | 13 | opt-in defaults, consent gating, user isolation, editing and deletion |
| Scheduled reminders | 8 | 24-hour and one-hour session reminders, weekly learning reminders, private-link protection and idempotent dispatch |
| Safe diagnostics summaries | 11 | request IDs, route-template capture, response status, duration, content type and query/body privacy |
| Safe diagnostics export | 6 | developer-only JSON export, structured summaries, redacted logs, no query/body leakage and student denial |

Also done by hand against the running server: HTML structure and accessibility scan (one h1, labels, alt text, unique ids, no inline scripts or handlers) on public, student and admin pages; probes for exposed files and path traversal; cookie flags and response headers.

## Not tested

| Item | Status |
| --- | --- |
| PayPal, DPO, Groq, Zoom, Google Meet against the real services | Blocked: needs merchant/provider sandbox credentials. DPO callback parsing is tested, but live callback delivery and provider-side verification are not |
| Real browsers (layout at phone, tablet, desktop widths; dark mode appearance; keyboard focus order; screen readers) | Not run: no browser was available in the build environment |
| File upload through the browser form | The upload validation is tested directly; the multipart form path was not exercised |
| Load and concurrency | Not run beyond the single-unit contention test |
| Email delivery with `MAIL_DRIVER=mail` | Not run |
| Hosting on cPanel / Apache with `.htaccess` | Not run (tested on PHP's built-in server) |
