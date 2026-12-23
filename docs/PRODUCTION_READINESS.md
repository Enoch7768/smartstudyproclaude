# Production readiness and launch checklist

This document separates controls that are already present in the codebase from controls that require deployment-provider access or real production infrastructure. A checked item must have evidence (CI run, test output, provider configuration, or restore record); code existing in the repository alone is not proof that an operational control is active.

## Repository baseline

The project is plain PHP 8.2+ with SQLite and no Composer dependencies. The existing GitHub Actions workflow already:
- lints PHP and JavaScript;
- provisions a clean SQLite test installation;
- exercises the native Windows installer;
- smoke-tests the built-in PHP server and important public routes;
- runs the PHP test harness (the repository's regression suite).

The application also contains a request summary/logger, structured error pages, a database-backed rate limiter, backup and restore CLI tools, AI provider timeout/error handling, and privacy/terms starter pages. Verify behavior and deployment configuration before treating these as production controls.

## Delivery and testing

- [x] Keep CI on pushes and pull requests; existing workflow is `.github/workflows/ci.yml`.
- [x] PHP syntax checks, existing unit/regression harness, provisioning and HTTP smoke tests run in CI.
- [ ] Add focused unit tests whenever a new service or behavior is introduced; keep tests deterministic and isolated from live providers.
- [x] Add automated browser smoke coverage in `.github/workflows/browser-smoke.yml` for Chromium, Firefox and WebKit at mobile and desktop viewport sizes. This currently targets an isolated CI deployment; repeat against staging before launch.
- [x] Add a Chromium slow-3G throttled-network smoke check in the browser workflow. Offline transitions, timeouts and retry scenarios still need dedicated tests.
- [x] Add synthetic AI prompt-injection/context-boundary and oversized-input evals in `tests/cases/35_ai_prompt_injection_eval.php`. These verify prompt policy framing and bounded input, not real-model resistance; provider-backed adversarial evals and privacy-leakage scoring remain open.
- [ ] Add a staging deployment and require CI plus staging smoke checks before production promotion.
- [ ] Keep production deploys reversible: retain the previous release, make migrations backward-compatible, snapshot the database before risky schema changes, and document the exact rollback command.

## Security and identity

- [x] Add scheduled and PR/push secret and dependency scans in `.github/workflows/security.yml`. The current PR run passed; continue reviewing scheduled findings and triage any new alerts.
- [x] Add route-inventory and role-denial regression tests, plus response-header checks for CSP, MIME sniffing, framing, referrer policy, cache controls and HTTPS-only HSTS in `tests/cases/34_production_route_security.php`. Existing feature tests cover several resource-ownership cases; continue expanding negative tests for every protected resource/action.
- [ ] Confirm `.env` and all provider credentials are excluded from Git. If a real credential was ever committed, revoke it at its provider, issue a replacement, update deployment secrets and review access logs. Deleting a value from Git history does not revoke it.
- [ ] Verify rate limits on login, password reset, email verification, AI, uploads and other expensive/mutation endpoints; use shared storage if the app is horizontally scaled.
- [ ] Test password reset and email verification end-to-end with real SMTP, including expired, reused and tampered tokens.
- [ ] Verify account deletion removes or anonymizes personal data, including related records and backups according to the retention policy.
- [ ] Test prompt-injection defenses with untrusted retrieved content, malicious instructions, tool-output spoofing and attempts to expose system prompts/secrets.
- [ ] Confirm AI provider failure, 429, timeout, malformed output and token/context-limit paths return a safe, useful fallback without leaking provider details.
- [ ] Review security headers, CSRF, session cookie flags, upload validation, SQL access, IDOR and administrator access before launch.

## SEO and AEO

- [x] Serve public `/robots.txt`, generated `/sitemap.xml`, and `/llms.txt`; add regression coverage for crawl directives, published course/product entries and private-route exclusion in `tests/cases/36_public_seo_routes.php`. Recheck sitemap output after introducing new public route types.
- [ ] Validate existing WebPage JSON-LD against rendered page content and Google Rich Results Test where eligible. Do not add fabricated ratings/reviews.
- [ ] Ensure public pages have unique titles, descriptions, canonical URLs, semantic headings and crawlable internal links.
- [ ] Add Open Graph and social metadata with an absolute HTTPS image URL; provide a valid favicon and app icons.
- [ ] Make key answers concise and attributable for answer engines, while keeping structured data accurate and visible content consistent.

## Reliability, monitoring and analytics

- [ ] Connect error tracking (for example Sentry or an equivalent) with PII/secret scrubbing and release identifiers.
- [ ] Configure uptime checks for the public site and a safe health endpoint; alert on sustained failures, latency and certificate expiry.
- [ ] Monitor request latency, error rate, throughput, database size/locks, storage capacity, mail delivery and AI provider availability.
- [ ] Configure alerts with an owner, severity, threshold, runbook and escalation path. Avoid alerting on expected health-check noise.
- [ ] Add privacy-respecting product analytics with documented events, retention limits and consent where required. Never send passwords, tokens, message contents or sensitive student data.
- [ ] Configure provider spend limits and billing alerts for AI, hosting, email, monitoring and analytics. These are provider-console settings, not repository settings.

## Database backup and recovery

- [ ] Schedule encrypted, off-host backups and define retention (daily/weekly/monthly) and recovery-point/recovery-time objectives.
- [ ] Verify backup integrity and monitor failed or stale backups.
- [x] The automated suite already creates, verifies and stages a backup restore in an isolated test directory, checks SQLite integrity and validates restored file bytes (`tests/cases/21_phase_a_reliability.php`). A scheduled off-host production backup and restore rehearsal remain open.
- [ ] Never test restore over production. Protect backup encryption keys separately from the backup destination.

## Hosting, domain and email

- [ ] Configure a staging hostname and production custom domain with HTTPS; force HTTPS and renew certificates automatically.
- [ ] Configure SPF, DKIM and DMARC for the actual sending domain; verify alignment and monitor DMARC reports before moving to a restrictive policy.
- [ ] Confirm the web root is `public/`, private storage is not web-accessible, and production has `APP_ENV=production`, `APP_DEBUG=false`, strong unique secrets and least-privilege file permissions.
- [ ] Configure provider-side billing alerts and limits before enabling paid AI or payment integrations.

## UX, accessibility and privacy

- [ ] Verify 404, 500, empty, loading, validation, timeout and offline states on desktop and mobile.
- [x] Add axe-core WCAG 2.2 AA automated checks for the public home, courses and products pages to the Chromium desktop browser smoke suite; serious/critical violations fail CI. Manual keyboard, focus, screen-reader, contrast, zoom and reduced-motion checks remain open.
- [ ] Test responsive layouts on real iOS/Android devices or a device cloud, not only browser resizing.
- [ ] Review privacy policy and terms with the actual data flows, processors, retention and jurisdiction. Add consent controls for non-essential cookies/analytics where applicable.
- [ ] Confirm users can access, export where promised, and delete their account/data; test the full workflow.

## Release evidence

Before marking launch-ready, attach:
1. successful CI run URL and test counts;
2. security scan results and remediation notes;
3. browser/device/network test report;
4. staging deployment and rollback rehearsal;
5. backup and isolated restore evidence;
6. uptime/error/analytics dashboards and alert test;
7. domain/TLS and SPF/DKIM/DMARC verification;
8. owner-approved privacy/terms and cookie-consent review.

## Important boundary

GitHub changes cannot configure a hosting provider, DNS, mail sender, monitoring vendor, analytics account, billing account or database backup destination. Those tasks remain open until credentials and access are deliberately configured in the relevant provider consoles. Never put those credentials in this repository or in issue/PR comments.
