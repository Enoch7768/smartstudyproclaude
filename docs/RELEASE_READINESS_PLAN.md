# SmartStudyPro — Release Readiness Programme

**Status:** Engineering hardening in progress; legal and production sign-off blocked on operator/provider evidence  
**Repository:** `Enoch7768/smartstudyproclaude`  
**Baseline branch:** `main`  
**Baseline commit:** `02c985eaad5c0abcd08ee9f1b931911d41df172d`  
**Working branch:** `release-readiness/phase-1-6`  
**Programme date:** 10 December 2026

## Objective

Prepare the existing SmartStudyPro application for a responsible public release without replacing its PHP architecture, visual page builder, original brand identity or single-administrator model. Keep PHP 8.2+, PDO/SQLite, vanilla JavaScript/CSS, no Composer/npm runtime dependencies and cPanel/shared-hosting compatibility.

A green CI run is evidence of automated checks, not proof of legal compliance, accessibility conformance, production performance or successful operation on the target host.

## Non-negotiable preservation constraints

- Preserve SmartStudyPro's existing product features, routes, database schema, application structure, CMS/visual builder, admin and student workflows, and original brand identity.
- This programme is a hardening and release-readiness effort, not a rewrite, redesign or feature-removal exercise.
- Keep the existing PHP/PDO/SQLite and vanilla JavaScript/CSS architecture, no Composer/npm runtime dependencies and shared-hosting compatibility.
- Additive security, accessibility, performance and compliance improvements must not silently alter existing product behavior or published CMS content.

## Phase 0 — Establish the release baseline

- [x] Confirm current main commit and repository tree.
- [x] Confirm existing public SEO routes and metadata implementation.
- [x] Inspect shared page head, public layout, navigation, footer and front-end script.
- [x] Confirm starter privacy and terms content are explicitly marked as requiring legal review.
- [x] Identify missing browser-based performance, accessibility and production-host evidence.
- [x] Inspect shared route, layout, cookie/storage and external-provider usage; remaining per-route image-alt and form checks are tracked under Phase 2.
- [x] Map the core session cookie and theme local-storage preference; no first-party analytics, advertising pixel or session-replay script was found in the reviewed application assets.
- [ ] Capture repeatable desktop/mobile performance baselines and identify slow server routes on a deployed production-like host.
- [x] Review existing CI and test coverage; new release-readiness regression coverage added.
- [x] Extend first-launch installer to accept the full supported environment configuration and write it only to the private `.env` file, with allowlisted keys, validation, protected production values, generated signing keys, HTTPS enforcement and one-time setup authorization.

### Initial verified findings

1. SEO is not starting from zero. The app has page titles, optional descriptions, canonical URLs, Open Graph/Twitter metadata, JSON-LD for CMS pages, a dynamic sitemap and a dynamic robots route.
2. The robots route currently disallows selected private paths. Google documents that robots.txt controls crawling, not reliable de-indexing; use noindex or authentication for pages that must not appear in search.
3. The public page head requests five Google font families and loads multiple CSS files. The public layout also includes the builder-render stylesheet after the shared head already included it. These are measurable optimization candidates, not yet proven causes of the reported delay.
4. The front-end public script currently implements scroll-to-top behavior, not a scroll-reveal animation system.
5. Several image components expose alt-text fields, but the CMS permits blank values. Decorative images should use empty alt text; informative images need a meaningful purpose-based description. Do not generate alt text by blindly copying filenames.
6. Starter privacy and terms pages exist in the base seed. The current security documentation describes them as placeholders and not legal advice. No cookie-preference UI or consent-management service was found in the reviewed shared public layout and scripts; complete the storage/third-party audit before deciding what consent categories are necessary.
7. The current privacy notice is AI-focused and does not yet describe the entire account, learning, academic-support, payment, upload, email, security-log and retention lifecycle.
8. The source tree has no root `llms.txt`. The app already serves `robots.txt` and `sitemap.xml` through routes.
9. Request summaries record errors and requests taking at least 750 ms, but browser-side timings and full request traces are not yet a release performance report.
10. Existing release risks documented in `docs/SECURITY.md` include no self-service export/deletion, no administrator MFA, incomplete backup/restore coverage, synchronous transactional email, manual payment reconciliation and unverified production provider integrations.

## Phase 1 — Performance and perceived speed

- Establish reproducible desktop and mobile baselines (Lighthouse/PageSpeed plus browser network and performance traces).
- Separate server time-to-first-byte from render-blocking assets, fonts, image payloads, JavaScript work and third-party requests.
- [x] Reduce the shared Google Fonts request from five families to the two used by the SmartStudyPro visual system, with system fallbacks.
- [x] Remove the duplicate public builder-render stylesheet request.
- [x] Enable Apache DEFLATE compression for supported text assets; existing filemtime asset URLs support safe long-lived static caching.
- Add responsive image dimensions, modern formats where supported, lazy loading below the fold and high priority only for the actual LCP image.
- Defer non-critical scripts; split page-specific code without introducing a build step.
- Profile slow PHP routes and SQLite queries; optimize repeated reads, N+1 CMS content lookups and expensive catalogue queries based on evidence.
- Add safe static asset caching/versioning and compression guidance for Apache/cPanel.
- Avoid caching authenticated or personalized responses.
- Re-test low-end Android/mobile and constrained network profiles.

**Exit gates:** measured improvements in LCP, INP and CLS; no regressions in public, auth, student, admin or builder workflows; no secrets or private responses cached publicly.

## Phase 2 — Accessibility and motion

Target WCAG 2.2 AA as an engineering target, with automated checks plus manual keyboard and assistive-technology review.

- Audit all routes and components for semantic landmarks, heading order, labels, descriptions, error announcements, accessible names and focus order.
- Audit all image output paths: CMS blocks, visual-builder documents, products, courses, avatars, certificates, reader/media and decorative backgrounds.
- Require useful alt text for informative content images in the CMS/editor; allow empty alt for decorative images and ensure decorative SVG/backgrounds are hidden from assistive technology.
- Fix keyboard traps, inaccessible menus/dialogs, focus visibility, touch target sizing, contrast, zoom/reflow and status announcements.
- [x] Add restrained public-page section reveals using IntersectionObserver, with no-JavaScript visibility fallback and prefers-reduced-motion support.
- Ensure all motion can be skipped or disabled and never makes essential content unavailable.

**Exit gates:** automated accessibility scan has no serious/critical issues on representative templates; keyboard-only review passes; reduced-motion review passes; manual screen-reader spot checks completed.

## Phase 3 — Privacy, legal pages and consent

First create a real data inventory and processing map. The privacy policy must describe actual behavior, not aspirational promises.

- Identify the actual legal entity/controller, contact address, privacy contact/DPO, countries served and age groups served.
- Document each category of personal data, purpose, lawful basis, collection point, recipients/processors, storage location, cross-border transfer, retention period and deletion/anonymization behavior.
- Cover registration, identity verification, learning progress, AI messages and optional memory, academic-support requests and attachments, orders/payments, certificates, contact forms, security logs, email and support.
- Identify processors and contracts/configuration for hosting, email, AI, Google sign-in, PayPal, DPO and any analytics or embedded media.
- [x] Expand the starter privacy and terms drafts to cover platform data categories, purposes, AI, service providers, international transfers, retention, children, consumer rights, academic integrity and digital access. Untouched starter pages are refreshed during `tools/provision.php`; customized CMS pages are preserved.
- [ ] Complete the operator identity, contact, retention, provider, child-safety and jurisdiction-specific details, then obtain qualified legal review before publication.
- Publish relevant terms for purchases, digital access, course delivery, cancellation/refunds/reimbursements, shipping where applicable, acceptable use, academic integrity and AI limitations.
- [ ] Implement and test a privacy/data-request workflow for access, correction, deletion, objection/withdrawal where applicable, and complaints; current requests still route through Contact and require manual handling.
- Define children's/minors' data safeguards and guardian/parent handling where required.
- [x] Keep the core application free of optional analytics/advertising/session-replay scripts; no accept/reject cookie banner is shown because the reviewed core application uses only the essential session cookie and a user-selected display preference. This must be revisited before any optional tracker is enabled.
- [x] Record versioned Terms acceptance and Privacy Notice acknowledgement, with timestamp and source, during email and Google registration. AI personalization/memory consent remains separately managed in the existing AI privacy settings.
- [x] Publish a cookie/browser-storage notice and persistent footer links; it documents session storage, theme preference and third-party sign-in/payment flows.
- [ ] Add a granular consent manager before enabling analytics, advertising, marketing pixels, session replay or any other non-essential technology.
- Check applicable controller/processor registration and breach-response obligations before launch.

**Uganda compliance gate:** The Data Protection and Privacy Act applies to relevant processing in Uganda and to processing outside Uganda involving Ugandan citizens. The Personal Data Protection Office states that data collectors, controllers and processors must register unless an applicable exemption exists. Confirm SmartStudyPro's registration category, certificate, annual renewal, processing purposes and DPO details before production launch. This programme is engineering work, not a legal opinion.

**Legal sign-off gate:** no policy should be represented as legally approved until the correct legal entity, contact details, actual data flows and qualified review are confirmed.

## Phase 4 — Search, sharing and AI discoverability

- Complete unique, accurate titles/descriptions and canonical URLs for every indexable public route.
- Ensure authenticated, personal, checkout, admin, preview, search/filter and duplicate URLs are not indexed.
- Validate sitemap entries against published public pages and live catalogue records; omit drafts, private records and invalid URLs.
- Review robots.txt against actual route inventory; never rely on robots.txt to protect private data or guarantee de-indexing.
- Add accurate Organization, WebSite, BreadcrumbList, Course and Product structured data only where the page content qualifies.
- Add real social preview images and metadata where available.
- [x] Add a curated root `llms.txt` with public catalogue, policy and sitemap links; it is a convention, not a security control or legal requirement.
- Verify with Google Search Console and other webmaster tools after deployment.

## Phase 5 — Security, reliability and operational readiness

- Address the known gaps in `docs/SECURITY.md`: administrator MFA, account export/deletion, coordinated database+upload backups, restore drills, asynchronous email outbox and scheduled payment reconciliation.
- Confirm private storage and logs cannot be fetched from the web; confirm production debug is disabled and HTTPS is enforced.
- Test CSRF, session expiry/revocation, rate limits, authorization, file upload/download, payment webhook idempotency and certificate signature verification.
- Validate email SPF, DKIM and DMARC configuration and test transactional delivery.
- Validate PayPal and DPO in their supported sandboxes, including callbacks, reconciliation and failure states.
- Test installer and upgrade/migration paths on the actual target PHP/web-server configuration.
- Define uptime/health checks, log retention, alerting, incident response, restore owner and release rollback procedure.

## Phase 6 — Release acceptance

- Run all PHP tests, PHP lint, JavaScript syntax checks and CI.
- Run browser end-to-end journeys on desktop and mobile: public discovery, registration, verification, login, course/product discovery, cart, checkout, learning, support, AI privacy controls, certificates, admin CMS publishing and media.
- Complete accessibility, performance, SEO and security checklists against production-like configuration.
- Complete backup and restore rehearsal.
- Verify all public policy pages, legal links, consent controls and contact channels.
- Confirm production secrets, payment credentials, mail delivery, domain DNS/TLS, cron jobs and monitoring.
- Publish a dated release report with evidence and explicit accepted risks.

## Decisions required before legal sign-off

- The exact registered legal name and business form operating SmartStudyPro.
- Registered/physical address and public privacy contact.
- Whether SmartStudyPro is already registered with Uganda's PDPO and the applicable registration details.
- Countries/regions in which the service will be offered and marketed.
- Whether children under 18 may create accounts or submit learning/support requests, and the intended age/guardian policy.
- Whether any analytics, advertising, session replay, marketing pixels or other optional tracking will be enabled.
- Actual production processor list and hosting/data-region details.


## Work completed in the current hardening branch

- Versioned terms and privacy-notice acceptance records are stored separately from optional AI consent. Google login for existing linked accounts remains available; creation of a new Google account is blocked until the user explicitly accepts the Terms and acknowledges the Privacy Policy.
- Existing untouched starter legal pages can be upgraded by the documented provisioning command. A page with a later revision or draft edits is left untouched to protect administrator-authored CMS content.
- Admin, student, learning and authentication layouts emit `noindex,nofollow` metadata. Public cookie notice is included in the sitemap; authentication, payment and account routes are disallowed in robots.txt as crawler guidance only.
- Public legal links remain available even when the visual builder supplies a custom footer.
- No legal claim is made that the platform is already compliant in every country. Applicable laws, registration, transfer mechanisms, consumer rules and children's protections depend on actual service markets and processing.

## Evidence still required before release

- Browser-based Lighthouse/WebPageTest traces from a real production-like deployment (desktop and low-end mobile), including LCP, INP, CLS, TTFB and image/network payloads.
- Manual WCAG 2.2 AA keyboard, zoom/reflow, contrast and screen-reader review on representative public, auth, checkout, student, lesson and admin-builder journeys.
- The legal operator's registered identity, address, privacy contact/DPO details, PDPO registration status, service regions, age policy, provider legal entities/data regions/contracts, approved retention schedule and purchase/refund terms.
- Operational privacy request handling, account export/deletion policy and evidence that deletion/retention exceptions work correctly.
- Production SMTP/provider sandbox/live verification, complete upload+database backup and restore rehearsal, scheduled jobs, monitoring and incident-response owner.
