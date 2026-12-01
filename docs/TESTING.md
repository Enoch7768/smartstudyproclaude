# Testing

Run everything: `php tests/run.php` (filter by file name: `php tests/run.php auth`). The suite uses its own tiny runner (no Composer, no PHPUnit), boots the real application in-process with a fresh SQLite database per group, and drives real requests with sessions and CSRF.

## Result of the last run

434 checks, 0 failures.

| Group | Checks | What it covers |
| --- | ---: | --- |
| 01 core | 26 | money, safe markup, validation, CMS block validation, CSRF, security headers, routing |
| 02 auth | 73 | registration, duplicate email, no role escalation, login lockout, suspended accounts, session revocation, access matrix (guest/student/admin/developer), password reset, single administrator |
| 03 commerce | 31 | free and paid courses, demo gateway, tampered amount and currency, duplicate provider events, replayed return URL, ownership of orders and payments |
| 04 products | 64 | stock reservation, last-unit contention, cancellation and expiry, delivery and fulfilment, read vs download entitlements, range streaming, upload safety, reimbursement rules |
| 05 learning | 62 | access rules, progress, resume, bookmarks, previews, certificate issuance and verification, assessment grading, attempts, time limits, tampering |
| 06 platform | 84 | live sessions (links, capacity, attendance), CMS draft/publish/revert, admin course lifecycle, catalogue search and filters, AI limits and retrieval, diagnostics and log redaction |
| 07 smoke | 94 | about 100 pages render without PHP warnings for each role; settings, notifications, account and report export |

Also done by hand against the running server: HTML structure and accessibility scan (one h1, labels, alt text, unique ids, no inline scripts or handlers) on public, student and admin pages; probes for exposed files and path traversal; cookie flags and response headers.

## Not tested

| Item | Status |
| --- | --- |
| PayPal, DPO, Groq, Zoom, Google Meet against the real services | Blocked: needs your sandbox credentials. Code paths for failure and timeouts are written but only the gateway-independent logic is tested |
| Real browsers (layout at phone, tablet, desktop widths; dark mode appearance; keyboard focus order; screen readers) | Not run: no browser was available in the build environment |
| File upload through the browser form | The upload validation is tested directly; the multipart form path was not exercised |
| Load and concurrency | Not run beyond the single-unit contention test |
| Email delivery with `MAIL_DRIVER=mail` | Not run |
| Hosting on cPanel / Apache with `.htaccess` | Not run (tested on PHP's built-in server) |
