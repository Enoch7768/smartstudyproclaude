# SmartStudyPro — Phase 0 Repository Audit

**Status:** Complete — source baseline and prioritized implementation register  
**Audit date:** 13 December 2026  
**Repository:** Enoch7768/smartstudyproclaude  
**Source baseline inspected:** 4fd056d91e814ef2c8407fe2aeaa9e2760026c82  
**Installer/deployment follow-up:** e6803068ee3168aa4a18b32d37dc9a99b544f966  
**Architecture:** PHP 8.2+, PDO/SQLite, native PHP routing, vanilla JavaScript/CSS, no Composer/npm runtime dependencies.

Phase 0 establishes the current application shape, verified safeguards, source-level defects and external acceptance gaps. It is not a security certification, browser acceptance sign-off or production launch approval.

## 1. Repository inventory

The recursive Git tree at the inspected baseline contains **414 tracked files**.

| Area | Count |
|---|---:|
| PHP files | 276 |
| Controllers | 33 |
| Services | 43 |
| SQL migrations | 40 |
| PHP views | 96 |
| Test and harness files | 33 |
| Test cases | 31 |
| Documentation files | 39 |
| JavaScript files | 11 |
| CSS files | 26 |

The application remains a modular monolith. Keep the existing architecture; do not introduce a framework, Composer/npm dependencies, a build step or a CMS replacement. Preserve the SmartStudyPro identity, original logo, navy/orange palette, single-administrator model and the existing student, commerce, learning and builder capabilities.

## 2. Confirmed implementation

- Authentication includes email verification before account creation, password reset, Google OpenID Connect, session controls, TOTP, recovery codes and passkeys. The database enforces a single administrator.
- CSRF protection, role middleware, request throttling, security headers, session expiry and private file delivery are implemented.
- Courses, lessons, preview access, enrollments, progress, assessments, certificates, live sessions and attendance are implemented.
- Course capacity is enforced by database-level reservation/enrollment safeguards. Physical-product stock uses transactional reservation and sale movements.
- DPO Pay uses server-side transaction verification, amount/currency checks, event idempotency, reconciliation leases and manual-review handling for late or inconsistent payment outcomes.
- Reimbursements are restricted to eligible online learning activity. A reimbursement cannot be marked paid without payout method, reference and explicit confirmation.
- Digital products support separate read/download entitlements and protected delivery.
- The media manager is the central source of admin uploads. Resumable chunk uploads, IndexedDB persistence, background handoff and a shared upload interface are implemented.
- The visual builder supports structured page documents, drag/drop, responsive styles, inline editing, revision history, reusable sections, media selection and server-side schema/render validation.
- Notification email uses a database-backed outbox with deduplication, leases, retry/backoff and manual retry. Verification and password-reset emails remain synchronous.
- Backup sets include the database, private media/uploads, published-page artifacts and public assets, with manifests and checksums. Restore is staged outside the live installation. Environment files, signing keys, provider credentials and the storage MFA key require a separate encrypted secrets backup.
- The Academic Support Desk includes student-visible requests, messages, internal notes, attachments, quotes and payment-aware status updates.

## 3. Prioritized source findings

### High priority — fix before production launch

1. **Assessment enrollment expiry.** The attempt ownership lookup checks assessment/course/lesson publication but does not consistently enforce the enrollment's expiry. Course-level assessment grading can trigger progress recalculation and certificate eligibility without independently rechecking expiry. Enforce valid enrollment state at every start, resume, submit, grade, recalculate and issue boundary.
2. **Assessment grace-period consistency.** Submission allows a 60-second grace period, but reopening an attempt treats zero seconds remaining as immediately expired. Align the attempt, resume and submit rules and test refresh/reconnect behavior at the boundary.
3. **Paid shipment cancellation and inventory.** A shipment can be cancelled before dispatch, but cancellation does not restore sold stock or reconcile the paid order into a clear cancelled/returned/refunded/manual-review state. Add an auditable restock/return movement and a consistent order/payment state policy. Do not silently refund or erase a paid transaction.
4. **DPO payment-session timeout.** The gateway sends PTL=30 without an explicit PTLtype unit. DPO's documented default unit is hours, not minutes. Define the intended timeout explicitly, align reservation lifetime and reconciliation, and verify the behavior in the DPO sandbox.
5. **Course delivery pricing.** Course cart resolution currently sets delivery to zero. The product model supports physical-product delivery fees, but the course checkout calculation does not represent the required in-person course delivery price. Define the course delivery policy and include it in immutable order snapshots and totals.
6. **Remote meeting lifecycle.** Editing or cancelling a Zoom/Google Meet session updates the local record but does not update or cancel the external meeting. Add provider update/cancel operations where supported, or make the UI explicitly preserve and disclose the external meeting lifecycle.
7. **Support status graph.** Support status changes validate the target status but do not enforce a complete transition graph. Define legal transitions, explicit reopen behavior, and audit history rules.

### Medium priority — complete during hardening

- ZIP/Office validation checks extension, MIME and ZIP signature; it does not inspect archive entries, expansion ratios, nested archives or malware. Do not extract untrusted archives in the application.
- Account export and self-service deletion are not implemented. Define retention, financial-record and certificate exceptions before implementing.
- Certificate key rotation must preserve historical public keys. The manual key-configuration tool can replace the configured public-key registry when repairing an incomplete pair; document and test safe rotation before using it on a live installation.
- Some time-dependent SQL uses SQLite datetime('now') instead of the application Clock. Standardize clock usage where deterministic tests or business deadlines depend on it.
- Preview-lesson bookmarks can be created without enrollment, but the bookmark listing joins enrollments and can hide those saved previews until enrollment exists.
- Digital read/download access controls delivery mode; it is not DRM or copy protection.
- About-page hero blocks are filtered from the page output, but residual first-section styling should be checked against the intended ordinary About-page design.

## 4. Installer and CI remediation

The original installer contained a malformed PowerShell email-validation expression and unreachable duplicate text after its failure handler. setup.bat now has corrected validation, removes the unreachable duplicate tail, discovers PHP from PATH or PHP_BIN, and checks common XAMPP locations without introducing Python or a second installer file. tools/provision.php now creates and verifies required private storage directories, and tools/check-host.php prints the correct certificate-key command.

CI was extended to:
- Parse the embedded PowerShell command on a Windows runner.
- Syntax-check public/upload-worker.js as well as the public/assets/js directory.
- Retain PHP lint, fresh provisioning, certificate-key validation, HTTP smoke tests and the custom PHP test suite.

The verified run for the installer/CI baseline is [GitHub Actions run 49114019925](https://github.com/Enoch7768/smartstudyproclaude/actions/runs/49114019925), commit e6803068ee3168aa4a18b32d37dc9a99b544f966: **1,656 passed, 0 failed**. The Ubuntu test job and Windows PowerShell syntax job both passed.

The Windows job parses the embedded PowerShell command; it does not yet execute the complete interactive setup.bat workflow on a clean Windows host.

## 5. Verification boundaries

A green CI run proves only the checks actually executed. These remain separate release gates:

- Full interactive Windows installer execution with real PHP 8.2+, required extensions, a fresh database, admin verification email and server startup.
- cPanel/Apache deployment, private storage permissions, cron scheduling, encrypted off-site backups and a restore rehearsal.
- DPO Pay sandbox payments, callbacks, retries, timeout and late-payment reconciliation.
- Real SMTP delivery, mailbox rendering, SPF/DKIM/DMARC and retry operations.
- Groq requests, provider failures, privacy controls and course-context correctness.
- Zoom and Google Meet create/update/cancel behavior.
- Browser authoring of builder pages: pointer drag/drop, resize, inline text editing, autosave recovery, publishing and revision restore.
- Responsive review across phone, tablet, desktop and foldable widths; keyboard-only, screen-reader and WCAG 2.2 AA review.
- Legal review of operator identity, Uganda PDPO obligations, minors, cross-border processors, retention and consumer terms.

The retired CMS browser-acceptance workflow must not be reintroduced. Focused PHP builder schema/service/API tests remain in use; real-browser verification is a separate release activity.

## 6. Implementation order

1. Complete Phase 1 installer/deployment hardening and verify a clean Windows setup.
2. Fix assessment expiry and timer/grace integrity.
3. Repair paid shipment cancellation, inventory restoration and order-state integrity.
4. Correct DPO timeout units and late-payment recovery.
5. Add course delivery pricing and external meeting lifecycle handling.
6. Enforce support status transitions.
7. Complete builder, accessibility, AI, media and legal/release verification.
8. Reconcile the remaining operational and documentation gaps before release.

**Phase 0 conclusion:** the repository has substantial implemented functionality and meaningful automated coverage. The findings above are the implementation priorities; provider, browser, accessibility and production-host checks remain explicit acceptance gates.
