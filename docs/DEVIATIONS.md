# Deviations from the specification and current implementation gaps

**Updated:** 13 December 2026  
**Repository:** `Enoch7768/smartstudyproclaude`

This document records intentional architecture choices, scope changes and capabilities that are still incomplete. A feature listed as implemented is not automatically production-verified; provider sandboxes, browser/device review and deployment checks remain separate evidence.

## Added or changed

- The application is a native PHP 8.2+ modular monolith using PDO/SQLite and vanilla JavaScript/CSS. No Composer, npm, CDN or third-party runtime framework is required.
- The database enforces a single administrator through a partial unique index. Roles remain deliberately simple: administrator and student.
- Dates are stored in UTC and displayed in the configured timezone (default `Africa/Kampala`).
- Delivery fees are charged once per physical product line, not per unit.
- Hybrid courses are not eligible for reimbursement because they contain a physical component. Reimbursements are restricted to fully online activity.
- Free courses use the same cart/checkout and fulfilment path as paid courses, without a payment step.
- DPO callback handling validates stored references and independently verifies transactions through the provider. Live merchant sandbox validation and full webhook/reconciliation coverage remain outstanding.
- The visual CMS was elevated to a P0 product requirement. The current editor includes a responsive document canvas, element insertion/reordering, drag/drop, nesting, direct selection, inline text editing, rich text, resizing, responsive previews, autosave, undo/redo, revision history, media selection, starter layouts and reusable sections.
- Visual page publication and revision restoration use the builder document as the authoritative published representation once a page is imported. Unconverted legacy pages retain a temporary compatibility editor so their content can be migrated safely.
- The global theme panel now saves to the shared site-theme record and applies brand, accent, surface, text, typography and contrast-aware button text across the public site and builder canvas.
- New registrations remain pending until email verification. Verification tokens are stored as hashes, expire after 24 hours, are invalidated on resend, and unknown-address resend responses do not reveal account existence.
- Builder navigation reads saved site menus; product grids and repeaters can render live published products or courses; contact forms include visitor-specific CSRF tokens.
- The legacy CMS browser smoke test and CMS browser-acceptance workflows were retired at the user's direction. Focused PHP builder schema/service/API checks remain. Do not reintroduce the retired browser acceptance workflow.

## Not implemented or still partial


- Google OpenID Connect sign-in is implemented with authorization-code flow, PKCE, one-time state/nonce, ID-token signature/claim validation and guarded account linking. Production OAuth consent/client configuration still requires verification.
- A native SMTP transport is implemented without third-party packages, alongside local log and PHP mail drivers. Delivery still requires target-host SMTP configuration and real mailbox verification; a saved-address-book management screen is not present.
- Automatic execution of approved reimbursements through DPO Pay is not implemented. Reimbursements remain an auditable online-only workflow; administrators must execute the repayment through the provider or transfer channel and record the payout method and reference and explicitly confirm that the repayment was sent and the reference verified before the request can be marked paid. Historical completed records without evidence are returned to approved for manual verification.
- Scheduled reconciliation is implemented for stale pending DPO Pay transactions through the CLI worker. Production cron scheduling, operational alerting and DPO Pay sandbox verification remain deployment tasks.
- Notification emails use a database-backed outbox with deduplication, worker leases, bounded retry/backoff and manual retry. Account verification and password-reset emails are still sent synchronously; verify delivery and latency on the target SMTP host.
- Course reviews/ratings, coupons/discounts and tax rules.
- AI streaming. Responses arrive when the provider completes.
- Full Wix/Shopify site-builder parity. Global header/footer now have visual editing surfaces, including configurable actions, menus and footer content. Dedicated course/product page-template composition, advanced data binding, and manual browser/device/accessibility review remain outstanding.
- Account export and self-service account deletion.
- MFA is implemented for administrator and student accounts, including TOTP, recovery codes and passkeys. Real authenticator and passkey/browser/device compatibility still requires production verification.
- Database, private uploads/media, published-page artifacts, public assets and manifest checksums are included in application backup sets. Restore is staged outside the live app and still requires a target-host rehearsal. `.env`, certificate keys, provider secrets and the storage MFA key are deliberately excluded and require a separate encrypted secrets backup.
- ZIP/Office archive-entry inspection and malware scanning; current checks validate extension, MIME and ZIP signature only.
- The Academic Support Desk is implemented with student-visible requests, internal notes, attachments, quotes and payment-aware status updates. Its status transition graph still needs hardening, especially explicit reopening rules.
- Production browser/device, keyboard-only, screen-reader and WCAG 2.2 AA verification.

## Confirmed brand and integration defaults

- Brand colours: SmartStudyPro navy `#0C086B` and orange `#E66A00`. Preserve the original SmartStudyPro logo; do not substitute the Smartbase reference identity.
- Default currency: UGX. DPO Pay supports the currencies enabled for the merchant account.
- Default Groq model: `openai/gpt-oss-120b`; the configured account and live provider response still need sandbox verification.
- Privacy policy and terms remain starter copy and require a final legal review.

## 8 December 2026 — Phase 1 implementation update

The following production-foundation defects have been corrected on `main`:

- Visitor-dependent builder header actions, footer settings and copyright output bypass shared static published-page artifacts.
- Visual editor drafts persist in page-scoped browser storage; stale-revision drafts remain protected and can be exported or discarded without silently overwriting server content.
- Expired enrollments are excluded from AI personalization, scheduled reminders and learning-progress mutations; repurchasing after expiry creates a fresh enrollment, while suspended enrollments remain blocked from checkout and fulfillment.
- Stale-order cleanup now respects recently initiated payment attempts.
- Published HTML artifacts use the configured private storage path, and diagnostics/provisioning now check the private HTML and public compiled-CSS destinations.
- Unexpected AI controller/runtime failures now return a generic HTTP 500 rather than being misreported as client validation errors.
- Pre-migration backups are mandatory when an existing database is present; migration stops rather than proceeding without a valid private backup. Scheduled cleanup prunes expired rate-limit and authentication-token rows.
- The admin reports page now consumes the analytics report datasets and its export/filter links match the supported route contract.
- Assessment deadline and grace calculations share the UTC application clock.
- Public builder video files are served with byte-range support; private videos remain private.
- AI lesson retrieval and selected-course context enforce enrollment expiry. Expired enrollments are also excluded from student course and assessment listings.
- Provisioning no longer rewrites existing legacy About/home pages or removes the Learning formats page. The old automatic page-mutation helpers were removed; content migration must be explicit and preserve administrator edits.
- Provisioning no longer replaces the complete administrator navigation based on one legacy label.
- AI memory deletion confirmation now uses an external script compatible with the Content Security Policy.
- The obsolete hard-coded browser-QA administrator seeder and duplicate storefront routes were removed.
- The visual editor warns before navigating away with unsaved changes and now stores page-specific browser drafts. Same-revision drafts can be restored after a reload; stale-revision drafts are protected from saving over newer server content and can be exported or discarded.

Captured request paths are no longer percent-decoded before route matching. Route parameters are decoded once at the router boundary, preventing double-encoded path separators from becoming path delimiters.

SQLite transaction nesting now remains consistent when a deferred foreign-key constraint rejects `COMMIT`; the failed transaction is rolled back and the connection can start a new transaction. Regression coverage verifies this recovery path.

Static asset URLs now reject raw and percent-encoded parent-directory traversal and resolve cache versions only for files inside `public/assets`. Apache applies a one-year immutable cache and `nosniff` to versioned static resources when `mod_headers` is enabled.

Shared private-path validation now protects both STORAGE_PATH and DB_PATH. It rejects public-web-root paths, unprotected project-root paths, and symlink aliases that resolve into the public tree while preserving private external paths and in-memory SQLite for tests. Apache independently denies direct access to the storage directory through storage/.htaccess and the project-root rule. Structured daily logging is also regression-tested for severity preservation, nested sensitive-field redaction and bearer-token removal. JSON error responses preserve status/content type, and production error pages suppress exception details.

Storage paths inside the repository are also restricted: only the protected `storage/` subtree is permitted within the project root. Custom storage locations must be outside the project directory, which keeps the root-document-root deployment mode from exposing arbitrary private folders. Validation checks both the configured path and its resolved target, so a symlink under `public/` cannot redirect private storage to an external directory.

The earlier verified baseline at this update was 1049 passing PHP assertions, with PHP lint, JavaScript syntax checks, fresh SQLite migrations and the PHP built-in-server smoke checks green ([CI run 48110345468](https://github.com/Enoch7768/smartstudyproclaude/actions/runs/48110345468), commit `0c080f50944bc86cf45bb192efe72d22349a71ba`). The CI pipeline also starts PHP's built-in server and checks the `/health` route, a static CSS asset and a clean-route 404. This remains an HTTP smoke test, not browser/device, accessibility, live-provider or production-host acceptance; those checks remain open.

The builder starter library now includes nine SmartStudyPro-focused sections, including live course/product collections, FAQ, contact and gallery layouts. The next CMS work is focused on a previewable, reversible content-migration workflow, full visual composition of product/course detail templates. These remain outstanding and must not be described as Wix/Shopify parity.


## 8 December 2026 — Preview-first legacy page conversion

- Legacy CMS pages now expose a read-only import preview with section order, type labels, headings and reusable-source indicators. Preview returns a portable JSON backup of the original page-block snapshot and a SHA-256 source checksum.
- Import requires the preview checksum when supplied and rejects a stale snapshot with HTTP 409. This prevents conversion from proceeding against content that changed after the administrator reviewed it.
- The visual editor now requires an explicit review step, downloads the source backup before conversion, and creates the visual document as a copy. Original `page_blocks` and page revision records remain preserved; no destructive migration or silent overwrite is performed.
- Focused PHP builder service/API coverage verifies preview is read-only, the backup contains every source section, stale checksums are rejected, and successful import retains the original records. This does not restore the retired browser-based CMS acceptance suite.


- The storefront detail-template editor now exposes editable headings for product description/related resources and course overview/outcomes/requirements/curriculum/sessions. These copy values update in the unsaved live preview and are rendered by the public detail templates; purchase and enrollment controls remain system-owned. Older form submissions that omit the newer fields retain their existing/default copy rather than clearing it.

- Conflict recovery now retains the draft's actual base revision independently of `localStorage`, so the recovery panel can still inspect and load the server version when browser storage is unavailable. Exported backups preserve the original base revision, and continued local edits do not rewrite that ancestry while the draft is blocked from saving.

- Visual image blocks now include validated natural, square, landscape and portrait crop-frame presets. The renderer applies the chosen aspect ratio with object-fit, focal positioning and bounded zoom; unsupported ratios are rejected by the document schema. Freeform crop editing and device/browser verification remain open.


## 9 December 2026 — Phase 0 source baseline reconciliation

- Audited main commit: `78dacf4be4d092d475fbe6e9def5de3d93902bd1`; CI run [48147086297](https://github.com/Enoch7768/smartstudyproclaude/actions/runs/48147086297) passed with 1,074 assertions and no failures.
- Corrected the implementation inventory: native SMTP and Google OpenID Connect are implemented; their live account configuration and delivery remain release verification tasks.
- Remaining operational gaps include administrator MFA, account export/deletion, archive inspection/malware scanning and a student-visible support case workflow.
- The full prioritized roadmap and measurable acceptance criteria are in `docs/PRODUCT_IMPROVEMENT_PLAN.md`.
