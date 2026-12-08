# SmartStudyPro — Product Improvement Plan

**Created:** 9 December 2026  
**Source baseline:** `78dacf4be4d092d475fbe6e9def5de3d93902bd1`  
**Status:** Phase A implementation merged into `main` via [PR #16](https://github.com/Enoch7768/smartstudyproclaude/pull/16); production verification gates remain. See `docs/PHASE_A_IMPLEMENTATION.md`.

This plan prioritizes changes that improve student outcomes, protect revenue and data, reduce operational work, and make SmartStudyPro's promise of homework assistance and science-project innovation tangible. It preserves the existing PHP/SQLite architecture, SmartStudyPro branding, one-administrator model and current CMS.

## Guiding rules

- Fix reliability and data protection before adding growth features.
- Build on existing services and payment flows rather than duplicating them.
- No Composer/npm/CDN/runtime framework or background daemon requirement.
- Use CLI cron jobs for scheduled work on shared hosting.
- Keep all external credentials in private server configuration.
- Every phase requires automated regression coverage and an explicit verification report.
- Do not describe sandbox, browser or production checks as complete until actually run.

## Phase A — Transaction and recovery reliability

### A1. Transactional notification outbox

**Implementation status:** Implemented and merged into `main` via PR #16. Migration `029_create_notification_outbox.sql`, CLI dispatcher (`tools/send-outbox.php`), bounded retry/backoff, worker leases, stable payment-order deduplication and developer diagnostics counts are in place. Authentication emails that require an immediate synchronous outcome remain on their existing path. CI and deployment cron verification are tracked in `docs/PHASE_A_IMPLEMENTATION.md`.

Persist email intent in the same database transaction as the business event. Dispatch after commit from a CLI job. Include:
- Stable deduplication key and event payload schema.
- Pending, processing, sent, retryable-failure and terminal-failure states.
- Bounded exponential backoff and maximum attempts.
- Safe concurrent claiming/lease expiry for cron overlap.
- Redacted failure summaries in developer diagnostics.
- Manual retry for an administrator/developer, with audit logging.

**Acceptance criteria**
- Payment capture and fulfillment commit successfully even when SMTP is unavailable.
- No SMTP network call occurs while the payment transaction is open.
- A duplicate provider webhook cannot create duplicate email deliveries.
- A worker crash after claim can be recovered after lease expiry.
- Retry attempts are bounded and terminal failures are visible.
- Existing email preference rules and mandatory transactional in-app notifications remain correct.

### A2. Scheduled payment reconciliation

**Implementation status:** Implemented and merged into `main` via PR #16. Migration `030_create_payment_reconciliation_locks.sql`, `PaymentService::reconcileStalePending()` and `tools/reconcile-payments.php` are in place. The scheduled worker selects stale PayPal/DPO payments, claims them with database-backed leases, applies backoff to pending/error results and isolates per-payment exceptions. Manual administrator reconciliation remains available and uses the same lease mechanism.

The CLI worker runs bounded batches of stale PayPal/DPO payments with per-record isolation, leased claims, safe logging and retry backoff.

**Acceptance criteria**
- Scheduled execution can overlap without processing the same payment concurrently.
- Provider errors do not stop the remaining batch.
- Reconciliation never marks a payment successful without provider verification and exact amount/currency matching.
- Already-processed payments remain idempotent.
- Long-pending payments and manual-review cases appear in diagnostics.
- PayPal and DPO sandbox callback/reconciliation scenarios are documented and exercised before release.

### A3. Complete backup and restore

**Implementation status:** Implemented and merged into `main` via PR #16. The backup script now creates verified backup sets containing a SQLite snapshot, private uploads, private published-page artifacts, generated builder CSS, a manifest and SHA-256 checksums. A staged restore command verifies and copies the set outside the application directory. The production restore rehearsal, off-site encrypted copy and custom-`DB_PATH` cutover checklist remain deployment gates.

**Acceptance criteria**
- A backup is rejected if any required component is missing or checksum-invalid.
- Restore can be performed into a separate test location without touching production.
- Restored database integrity and file references are checked.
- A documented recovery-time and recovery-point objective is agreed.
- A restore rehearsal is recorded before production release.

## Phase B — Academic Support Desk

Build a student-facing support request workflow around the company's homework assistance and science-project support offer.

**Implementation status:** Core workflow implemented and merged into `main`; post-merge CI passed. Production verification gates remain. See `docs/PHASE_B_IMPLEMENTATION.md`.

Core entities: request, category, attachment, message, status history and optional quote/order reference.

Suggested statuses: submitted, needs information, quoted, awaiting payment, in progress, ready for review, completed, closed.

**Acceptance criteria**
- Authenticated students can create, view and reply to only their own requests.
- Request types include homework help, science project support and general academic guidance.
- Form captures subject, academic level, deadline and a clear description.
- Attachments reuse existing private media safety and ownership controls.
- Administrator can filter, assign internal priority, request clarification, update status and add a student-visible response.
- Every status change and quote is auditable.
- Optional paid work creates a quote/order using the existing checkout/payment/fulfillment path; no parallel payment implementation is introduced.
- Students can see status and message history without exposing internal admin notes.
- Rate limits, CSRF, file limits and retention policy are tested.

## Phase C — Project-based learning and assessment depth

Add written responses and project submissions without destabilizing existing objective quizzes.

**Acceptance criteria**
- Admin can configure written/project tasks, instructions, due dates and rubrics.
- Students can save drafts and submit text plus permitted evidence files.
- Submission ownership and enrollment access are enforced server-side.
- Admin feedback, scores and rubric results are recorded with timestamps.
- Resubmission rules are explicit and submission history is preserved.
- Existing timed assessments, attempt limits and auto-grading remain regression-tested.

## Phase D — AI learning quality

Improve lesson retrieval and tutor behavior before streaming or multimodal expansion.

**Acceptance criteria**
- Retrieval ranking is evaluated against a curated question/lesson test set.
- Phrase matching, stop words and title relevance are tested.
- Answers distinguish lesson-backed statements from general knowledge.
- Lesson citations link to content the student is authorized to access.
- Modes include explain, guided homework, understanding check, exam practice and science-project planning.
- AI refuses to invent course facts when no relevant source is found.
- Privacy settings, memory defaults, token limits and rate limits remain enforced.
- A small human-reviewed quality benchmark is recorded before and after changes.

## Phase E — Student activation and retention

Turn the existing dashboard into a prioritized next-action workspace.

**Acceptance criteria**
- A student sees one clear recommended next action based on current state.
- Actions cover resume lesson, complete assessment, prepare for session, revisit a topic and continue project work.
- Recommendations never expose expired/suspended course content.
- Optional onboarding goals and interests are editable and can be skipped.
- Recommendations explain why they are shown and can be dismissed.
- Existing dashboard information remains available without overwhelming the first screen.

## Phase F — Low-data access and business insight

### Low-data experience
- Installable web app shell and manifest.
- Explicit downloads for selected text lessons and resources.
- Offline notes and safe progress queue with conflict handling.
- No automatic video caching; data usage is visible and user-controlled.

**Acceptance criteria:** offline behavior is clear, user data is not silently lost, stale progress cannot overwrite newer server state, and storage can be cleared safely.

### Conversion/retention analytics
- First-party events for catalogue views, cart, checkout, payment, first lesson, return visit and completion.
- Avoid collecting unnecessary personal content or message text.
- Report funnel conversion and drop-off by course/product and period.

**Acceptance criteria:** event writes are idempotent, analytics respect privacy/retention rules, and dashboard totals reconcile with orders/enrollments.

## Cross-cutting security and release gates

- Administrator MFA with recovery and re-authentication for sensitive operations.
- Account export and deletion/anonymization policy with legal retention exceptions.
- ZIP/Office archive limits and optional host malware scanning.
- Required CI checks and force-push/deletion protection on `main`.
- Real Chromium checks for the current CMS, exact desktop/tablet/phone viewport behavior, keyboard/focus/contrast/reduced motion and assistive technology.
- PayPal/DPO sandbox, SMTP delivery, Google OAuth, Groq and meeting-provider verification.
- cPanel deployment and backup/restore rehearsal.
- Privacy policy and terms reviewed for the actual data practices.

## Explicitly not prioritized

- Rebuilding the CMS or chasing arbitrary Wix/Shopify feature parity.
- Replacing the existing visual identity.
- More social-login providers before Google OAuth is verified in production.
- AI streaming before answer quality is measured.
- Coupons, reviews, tax complexity or a multi-role tutor marketplace before business evidence justifies them.
- Microservices, daemons or mandatory build pipelines.
