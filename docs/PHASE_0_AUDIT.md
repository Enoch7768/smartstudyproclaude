# SmartStudyPro — Phase 0 Repository Audit

**Status:** COMPLETE — source baseline and improvement planning  
**Audit date:** 9 December 2026  
**Repository:** `Enoch7768/smartstudyproclaude`  
**Branch:** `main`  
**Audited commit:** `78dacf4be4d092d475fbe6e9def5de3d93902bd1`  
**CI evidence:** [Run 48147086297](https://github.com/Enoch7768/smartstudyproclaude/actions/runs/48147086297)

Phase 0 establishes what exists, what is verified, what remains unverified, and what should be improved next. It does not claim that every production integration or user journey has passed real-world acceptance. The source baseline is complete; production-host, provider, browser and recovery exercises remain release gates.

## 1. Repository baseline

The recursive Git tree at the audited commit contains 335 tracked files.

| Area | Count |
|---|---:|
| Application PHP files | 104 |
| Controllers | 29 |
| Services | 32 |
| Integration adapters/clients | 9 |
| Middleware | 7 |
| SQL migrations | 28 |
| PHP views | 88 |
| PHP test/harness files | 22 |
| Documentation files | 19 |
| Shipped JavaScript files | 7 |
| CSS files | 9 |

The 28 migrations are sequentially numbered from `001_create_users.sql` through `028_create_user_identities.sql`. The application uses a PHP 8.2+ modular monolith, PDO/SQLite, native routing, server-rendered PHP views, vanilla JavaScript/CSS and provider adapters. The repository includes no Composer or npm runtime dependency requirement.

## 2. Architecture decision

**Keep the existing architecture. Do not rewrite the application or replace the CMS.**

The modular monolith is aligned with the cPanel/shared-hosting and no-build-step constraints. Existing boundaries cover core HTTP/runtime concerns, controllers, services, integrations, middleware, private storage, SQL migrations and views.

The application already includes:
- Public pages, course/product catalogues, CMS content, cart, checkout and order history.
- Registration, login, password recovery, email verification and Google OpenID Connect sign-in.
- Student dashboard, course/lesson delivery, bookmarks, progress, assessments, certificates and live sessions.
- Digital entitlements, physical inventory, shipment records and online-activity reimbursement workflow.
- PayPal and DPO payment adapters, provider callbacks and administrator payment reconciliation.
- Visual page builder, reusable components, media library, revisions, responsive draft previews and legacy-page import preview.
- Groq AI companion, course/lesson retrieval, usage limits, consent-controlled personalization and user-managed memories.
- In-app notifications, scheduled learning reminders, SMTP transport, admin reporting and developer diagnostics.

The existing SmartStudyPro logo, navy/orange identity, single-administrator model and current CMS direction should be preserved.

## 3. Verification baseline

The latest main-branch CI run at the audited commit completed successfully:

- Commit: `78dacf4be4d092d475fbe6e9def5de3d93902bd1`
- Run: [48147086297](https://github.com/Enoch7768/smartstudyproclaude/actions/runs/48147086297)
- PHP assertions: **1,074 passed, 0 failed**
- PHP syntax lint: passed
- Shipped JavaScript syntax checks: passed
- Fresh SQLite provisioning/migrations: passed
- PHP built-in-server smoke checks: passed for `/health`, database-backed public routes, static CSS and a clean-route 404.

The CI workflow does not run a real browser, screen reader, external payment sandbox, production SMTP server, meeting provider or cPanel deployment. The test suite is a custom PHP harness, not PHPUnit. These limits are explicit and must not be obscured by the green CI status.

## 4. Product and technical findings

### P0 — No source-level release blocker identified in the audited paths

The current CI baseline is green and core workflows have substantial automated regression coverage. This is not equivalent to a security certification or production launch approval. The open operational risks below must be addressed or explicitly accepted before launch.

### P1 — Payment confirmation can be coupled to external email latency

`PaymentService::apply()` performs payment state changes and calls `FulfilmentService::fulfilPaidOrder()` inside a database transaction. Fulfillment calls `NotificationService::notify()`; when email is requested, that service calls the SMTP mailer synchronously. The native SMTP client can wait on network connection, TLS negotiation and server responses while the SQLite transaction remains open.

**Impact:** slow or unavailable SMTP can lengthen payment callback processing, hold SQLite's writer lock and increase webhook retries/contention.

**Recommended change:** persist notification/email intent in a transactional outbox within the payment transaction, then dispatch after commit through a CLI cron job. Add bounded retries, backoff, idempotency, delivery status and an admin-visible failure summary. Keep immediate in-app notification persistence transactional.

### P1 — Payment reconciliation is implemented but not scheduled

`PaymentService::reconcilePending()` checks pending non-free payments in batches of up to 50. The current admin route allows manual reconciliation; the scheduled reminder script only purges stale rate-limit/authentication records and dispatches reminders.

**Impact:** unresolved provider payments can remain pending until an administrator manually intervenes.

**Recommended change:** add a CLI-safe scheduled reconciliation command, bounded batch processing, provider rate limits, per-payment failure isolation, structured summaries and alerts for payments that remain unresolved beyond a defined threshold. Validate behavior against PayPal and DPO sandboxes before production.

### P1 — Backup coverage and restore confidence are incomplete

`tools/backup.php` creates and integrity-checks a SQLite database backup and applies restrictive file permissions. It explicitly states that uploaded files live separately in `storage/uploads`. There is no application restore command or automated restore drill.

**Impact:** a database-only backup cannot fully restore a site whose orders, media records and private uploaded files must remain consistent.

**Recommended change:** define a coordinated backup set covering the database, private uploads and required configuration metadata; produce a manifest/checksums; support retention and off-site copies; document and rehearse restoration to a separate location before replacing production data.

### P1 — ZIP/Office upload validation is not archive inspection

`MediaService` checks extension, MIME type and ZIP magic bytes for ZIP/Office files. It does not inspect archive entries, expansion ratios, nested archives or malware.

**Impact:** valid ZIP signatures do not establish that an archive is safe to extract or distribute.

**Recommended change:** do not extract untrusted archives in the application. Add bounded archive-structure validation and decompression limits where archive contents must be inspected; support an optional host-provided malware scanner. Until then, restrict archive upload exposure according to the product's actual need.

### P1 — Administrator account has no second factor

The application intentionally uses one administrator account, but no TOTP/passkey second-factor workflow was found in routes or the application inventory.

**Impact:** compromise of the single administrator credential grants broad control over students, payments, content and settings.

**Recommended change:** add administrator-only MFA with recovery codes, secure enrollment/reset, session re-authentication for sensitive actions and automated tests. Do not expand into a complex multi-role model.

### P1 — Account data export and self-service deletion are absent

Student account/profile management exists, but no account export or self-service deletion workflow was found in the routes and reviewed application surface.

**Impact:** data access/deletion requests depend on manual operator handling and documented retention policy.

**Recommended change:** define export scope and a deletion/anonymization policy first; include orders, certificates, financial audit records, learning records and legal retention exceptions. Add user-initiated export and deletion with identity re-authentication, confirmation and an auditable completion state.

### P1 — Provider integrations remain unverified against live/sandbox accounts

Automated tests cover provider normalization, request/response handling and internal state transitions. They do not prove merchant account configuration, real callback delivery, production credentials, SMTP deliverability, Google OAuth consent configuration, Groq account access or Zoom/Meet account behavior.

**Recommended change:** run recorded sandbox checklists for PayPal and DPO, real SMTP delivery and reset/verification, Google OAuth, Groq, and meeting-provider flows. Never store secrets in repository issues or documentation.

### P2 — Contact form is not a support case workflow

The public contact endpoint validates and rate-limits a message, then sends it to the configured contact email. It does not create a student-visible support case, conversation history, attachment record, status or resolution trail.

**Product opportunity:** build an Academic Support Desk for homework assistance and science-project support. Students submit structured requests and files, exchange clarifications, see progress and receive a quote or outcome. The single administrator manages the queue; approved quotes can use the existing checkout and payment system.

### P2 — AI retrieval is a useful baseline, not yet a strong tutor

The current retrieval splits the question into terms, scans up to 400 eligible published text lessons, scores substring occurrences and selects a small number of sources. It does not provide semantic retrieval, structured curriculum mastery or a measured answer-quality evaluation suite.

**Recommended change:** improve phrase-aware ranking and retrieval evaluation first; add distinct learning modes (explain, guided homework, understanding check, exam practice and science-project planning); require lesson citations when course material is used and distinguish sourced course context from general model knowledge.

### P2 — Assessment formats limit practical/project learning

The current assessment service supports objective question handling and server-side grading. A richer project workflow is not present in the current route inventory.

**Recommended change:** introduce written responses and project submissions, evidence/file attachments, milestones, rubrics, feedback and resubmissions. Keep these as explicit learning workflows rather than making the existing quiz engine unnecessarily complex.

### P2 — Analytics are operational, not yet a conversion/retention funnel

Existing analytics report users, active students, courses, products, enrollments, orders, revenue, reimbursements, stock, sessions, audit activity and errors. They do not provide a complete visitor-to-purchase or registration-to-completion event funnel.

**Recommended change:** add privacy-conscious first-party events for catalogue views, cart, checkout, payment, first lesson, return visits and completion. Use the data to establish baselines before adding discounts or growth features.

### P2 — No offline/PWA foundation is present

The current tree does not contain a service worker or web app manifest.

**Recommended change:** after core reliability work, provide installability and an explicit low-data experience: downloadable text resources, saved notes and safe reconnect synchronization. Do not start with offline video caching.

### P2 — Main branch protection is disabled

GitHub reports `main` as unprotected with required status checks disabled.

**Recommended change:** enable branch protection requiring the existing CI workflow to pass, disallow force pushes and deletion, and preserve the owner's practical main-branch workflow. Avoid imposing an unnecessary review process that blocks the project owner.

### P2 — Shared head asset loading deserves a performance pass

The audit history identifies several globally loaded stylesheets and Google Fonts. Confirm the current layout loading strategy and measure actual page impact before changing it. Prefer local/system font fallbacks and route-specific assets where they improve loading without changing approved compositions.

## 5. CMS and design disposition

The current CMS is a substantial visual builder, not a blank or obsolete editor. It includes drag/reorder, direct selection/editing, responsive draft previews, revisions, reusable components, media handling, theme editing, storefront sections and guarded legacy import.

**Do not rebuild the CMS as part of the next phase.** The outstanding CMS work is bounded:
- Complete real Chromium authoring and storefront checks.
- Validate actual desktop, tablet and phone viewport dimensions and rendered scaling.
- Check keyboard access, focus order, contrast, reduced motion and assistive technology.
- Verify course/product detail template behavior and content preservation with representative data.

The retired CMS browser-acceptance suite must remain retired as requested; targeted manual browser verification is still necessary and is not the same thing as reinstating that suite.

## 6. Documentation reconciliation required

The source audit found material documentation drift:
- `docs/DEVIATIONS.md` incorrectly lists Google sign-in and SMTP as unimplemented.
- `docs/SECURITY.md` incorrectly says email verification relies only on PHP mail/log and that no SMTP client exists.
- `docs/TESTING.md` cites an old 968-assertion run rather than the current 1,074-assertion run.
- `docs/REQUIREMENTS_TRACEABILITY.md` still uses a 3 December baseline and older commit/counts.
- `README.md` describes the `mail` driver but omits the implemented native SMTP driver.
- `docs/BUILD_PLAN.md` is a visual-only milestone plan with a legacy Smartbase title; it must not be mistaken for the current whole-product implementation plan.
- `docs/implement.md` still labels the implementation as Phase 1 foundation despite the current feature set.

The current audited commit and this Phase 0 report are the source-of-truth baseline until the traceability ledger is fully reconciled.

## 7. Prioritized implementation roadmap

1. **Production reliability:** transactional notification outbox, scheduled payment reconciliation, complete backup/restore and operational monitoring.
2. **Academic Support Desk:** structured homework/science-project requests, student status tracking, admin queue and optional paid quotes.
3. **Project-based learning:** written submissions, project milestones, rubrics, feedback and resubmissions.
4. **AI learning quality:** stronger retrieval, clear citations, learning modes and answer-quality evaluation.
5. **Student activation and retention:** next-action dashboard, optional learning goals and personalized discovery.
6. **Low-bandwidth experience:** installability, downloadable text resources and reconnect-safe progress.
7. **Business analytics:** privacy-conscious conversion and retention funnel.
8. **Security and release hardening:** administrator MFA, account export/deletion, archive safeguards, branch protection and provider/browser/accessibility verification.

The detailed acceptance criteria are in [PRODUCT_IMPROVEMENT_PLAN.md](PRODUCT_IMPROVEMENT_PLAN.md).

## 8. Phase 0 exit decision

<details>
The repository-level source baseline is established, the current application architecture and major modules are inventoried, high-impact code paths were inspected, CI evidence is recorded, known gaps are prioritized and the implementation direction is documented.
</details>

**Phase 0 is complete as a source and planning phase.** It does not certify production readiness. The following are deliberately carried forward as acceptance gates: real PayPal/DPO and SMTP/Google/Groq/meeting-provider tests; real-browser and accessibility checks; cPanel/shared-host deployment; full backup/restore rehearsal; load/concurrency tests; independent security review and legal review of privacy/terms.

No application feature code or database schema was changed to close this audit.
