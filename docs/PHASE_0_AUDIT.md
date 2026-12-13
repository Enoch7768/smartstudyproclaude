# SmartStudyPro — Phase 0 Repository Audit

**Status:** Complete — source audit and prioritized implementation register  
**Audit date:** 13 December 2026  
**Repository:** `Enoch7768/smartstudyproclaude`  
**Audited baseline:** `f4c88fb0249820e9a0bed437cabb3f406b5daed1`  
**Architecture:** PHP 8.2+, PDO/SQLite, native routing, vanilla JavaScript/CSS; no Composer/npm runtime dependencies.

This is an engineering source audit, not a penetration-test certification, legal opinion, browser acceptance sign-off or production launch approval. The audit covers the complete tracked-file inventory, all 40 SQL migrations, critical routing/security boundaries, key business services, deployment tools, documentation and automated test coverage. External provider and real-browser/device behavior remain separate verification tasks.

## 1. Repository inventory

The recursive Git tree contains **414 tracked files**: 276 PHP files, 33 controllers, 43 services, 40 SQL migrations, 96 PHP views, 33 test/harness files, 39 documentation files, 11 JavaScript files and 26 CSS files.

Preserve the current modular-monolith architecture, SmartStudyPro identity and original logo, navy/orange palette, single-administrator model and existing learning, commerce, support, media and builder capabilities. Do not add Composer/npm dependencies, a framework, build step or CMS replacement. The retired CMS browser-acceptance suite must remain retired.

## 2. Verified strengths

- Registration remains pending outside `users` until email verification; tokens are hashed, expiring and single-use. Google OpenID Connect uses PKCE, state and nonce checks.
- TOTP, recovery codes, passkeys/WebAuthn, session revocation, CSRF, throttling, role middleware, security headers and a database-enforced single administrator are implemented.
- Course/lesson access, enrollment expiry, progress, assessments and signed certificates have server-side integrity checks. Assessment resume, expiry, grading and the 60-second submission grace period have regression coverage.
- Course and live-session capacity have database triggers and service-level checks. Checkout reserves course seats; verified payment consumes the reservation.
- DPO payment verification checks amount, currency and merchant reference. Events are deduplicated; stale payments use reconciliation leases; uncertain and late outcomes are retained for manual review.
- Online-learning reimbursements require payout method, reference and explicit confirmation before being marked paid.
- Digital read/download entitlements and private delivery are checked server-side. Media uploads are centralized; resumable uploads use bounded chunks, ownership checks, hashes and background handoff.
- The visual builder uses structured document validation, restricted server rendering, a desktop/tablet/mobile CSS cascade, autosave/revisions, live-linked reusable sections with checksum-protected updates and the central media picker. Product/course repeaters now support bounded published-only item templates with allowlisted `{{item.*}}` bindings for title, description, category, slug, URL and public cover image; unsafe URL expressions are rejected.
- Transactional email uses an outbox with deduplication, leases and retry/backoff. Backups validate SQLite integrity, file inventory and checksums; restore is staged outside the live application.
- CI checks PHP and JavaScript syntax (including `public/upload-worker.js`), fresh SQLite provisioning, certificate-key configuration, pending-admin creation, HTTP smoke routes and the custom test suite.

## 3. Prioritized findings

### High — resolve before production launch

1. **DPO token lifetime — IMPLEMENTATION RESOLVED; live sandbox verification pending.** `DpoGateway.php` now explicitly requests a 60-minute payment time limit with `<PTL>60</PTL><PTLtype>minutes</PTLtype>`, matching the local checkout window. Held course seats are anchored to the payment's original `created_at` plus 60 minutes; repeated pending verification cannot extend the provider token or seat reservation. Stale-order cleanup now evaluates DPO `initiated`/`pending` attempts against that original token creation time, not a frequently refreshed reconciliation timestamp, so ambiguous initialization outcomes do not hold stock/seats indefinitely. Regression tests cover pending callbacks, late verification, and expiry of both pending and ambiguous DPO attempts. A real DPO sandbox run remains required before production launch. [DPO createToken documentation](https://directpayonline.atlassian.net/wiki/spaces/API/pages/36110341/createToken%2BV6).
2. **Paid shipment cancellation and inventory movement integrity — RESOLVED in Phase 3.** Pre-dispatch cancellation restores sold stock exactly once and records a positive return movement. Inventory sale, release and return operations are now bounded by the originating order's movement history, preventing one order from consuming another order's reservation or returning stock it did not sell. Shipment transitions use a conditional state update and reject stale concurrent transitions before recording stock movements. Shipment cancellation remains terminal, does not misrepresent a successful payment as refunded, and reconciles the order state: all-cancelled orders become `cancelled`, course/digital-only remainder becomes `fulfilled`, and orders with ongoing academic support remain `paid`. Regression coverage includes cross-order reservation/sale/release attempts, duplicate returns, pending/prepared cancellation, repeated cancellation, mixed course/physical orders and ongoing support work. Actual money refunds remain a separate manual/provider operation.
3. **In-person course delivery fees — RESOLVED in Phase 3.** Migration 041 adds a versioned `delivery_fee_minor` to course pricing. Admins can set it for in-person and hybrid courses only; the storefront discloses it, cart and checkout totals calculate it server-side, and checkout captures the required delivery address. The order and order-item snapshots retain the fee and currency so later pricing changes cannot alter a paid order. Regression tests cover admin pricing, public disclosure, address requirements and total reconciliation.
4. **Live-only course completion — RESOLVED in Phase 5.** Live-online and in-person courses with no published lessons now complete when every non-cancelled session has ended and the enrolled student has a recorded attended status. Attendance updates recalculate progress and can issue the certificate; `CertificateService` independently verifies every session and attendance timestamp before signing. Session-only progress has dedicated completed/total session counters and student/AI views label it as session attendance rather than lessons. Attendance corrections are locked while an unrevoked certificate exists. Published assessments remain required and must be passed.
5. **External meeting lifecycle — IMPLEMENTATION RESOLVED; live provider verification pending.** Zoom meetings and Google Calendar/Meet events created by the app are now deleted through their provider APIs when a session is cancelled. A provider-managed session's course, title, time, platform and meeting URL cannot be edited in place; admins are told to cancel and recreate it, preventing the local record from drifting away from the provider event. If provider credentials are missing or cancellation fails, the local session remains scheduled and the admin receives the error. Provider API sandbox/production credentials still need an operational end-to-end cancellation check.

### Medium — harden before broad release

6. **Attendance expiry — RESOLVED in Phase 2.** `LiveSessionService::markAttendance()` now requires an active/completed enrollment whose expiry is still in the future; regression coverage verifies expired attendance updates are rejected.
7. **Support request status transitions — RESOLVED.** `SupportDeskService` now enforces separate administrator and system transition maps. Quote creation, quote acceptance, verified payment, unpaid-order cancellation, and student clarification replies use only valid transitions. Administrators cannot bypass quote/payment actions by editing status directly. Closing a request cancels outstanding quotes; a closed request can only be reopened explicitly to `submitted` before work resumes. The admin selector exposes only valid next states.
8. **JSON body size — RESOLVED in Phase 2.** `Request::json()` reads at most 2 MiB by default and returns HTTP 413 for oversized payloads; callers can specify a smaller ceiling.
9. **Forwarded-header spoofing — RESOLVED in Phase 2.** `X-Forwarded-For` and `X-Forwarded-Proto` are honored only when `REMOTE_ADDR` matches an explicit `TRUSTED_PROXY_IPS` IP/CIDR allowlist; forwarded chains are resolved from the nearest trusted hop and unrestricted `/0` CIDRs are rejected.
10. **Archive uploads receive only shallow checks.** ZIP/Office uploads are checked by extension, MIME and ZIP signature, not archive structure or malware. Add host-provided scanning and decompression limits, or disable archive uploads where scanning is unavailable.
11. **Certificate key recovery/rotation — IMPROVED in Phase 2.** Initial key generation now requires `--initial-install`, refuses when either the configured database or the default database exists, and the dedicated `tools/rotate-certificate-keys.php --confirm` tool validates the active pair and preserves every historical public key referenced by a certificate. Operators must still verify `DB_PATH` and keep encrypted offline key backups; real certificate-by-certificate verification after rotation remains an operational release check.
12. **Account export/deletion and retention automation are absent.** Self-service export/deletion and an approved record-level retention schedule with automated deletion jobs are not implemented.
13. **Migration 040 — RESOLVED in Phase 2.** A separate in-memory SQLite regression test now covers legacy student/admin migration, valid and expired verification tokens, tokenless resend eligibility, role preservation, case-insensitive uniqueness and foreign-key integrity.

### Low — consistency and documentation

14. **Redundant live-session time conversion — RESOLVED.** `LiveSessionService::save()` now converts the end time to UTC once.
15. Some date-sensitive queries use SQLite `datetime('now')` while other paths use the application Clock. Production timestamps are UTC, but consistent Clock usage would make fixed-clock tests deterministic.
16. The old Phase 0 and testing documentation baselines were stale; this report and the testing baseline are updated to the audited commit.

## 4. Assessment finding disposition

An earlier snapshot raised concerns about resuming/grading assessments after enrollment expiry and the submission grace period. The current audited baseline checks enrollment validity when reopening and grading an in-progress attempt, prevents expired enrollment progress/certificate completion, and preserves answers through the 60-second grace period. Regression tests cover these cases. **Do not carry the earlier assessment issue forward as an open defect.**

## 5. Verification evidence and limits

**Audited source baseline:** `4fd056d91e814ef2c8407fe2aeaa9e2760026c82`  
**Latest verified implementation/test commit:** `9b8c89749940dabb5444a1b84525f6411c9a9c24`  
**CI run:** [49130898537](https://github.com/Enoch7768/smartstudyproclaude/actions/runs/49130898537)  
**Result:** **1,828 passed, 0 failed**; Linux and Windows jobs succeeded. This run includes the support request transition graph and payment/quote bypass protections, commerce/inventory safeguards, DPO token-lifetime alignment, course delivery pricing, live-only attendance completion/certificates, provider-managed meeting safeguards, and visual builder responsive rendering, published course/product repeater bindings, live shared-component references, revision-and-checksum concurrency control, shared component version history/restore and deletion guards. Coverage includes PHP and JavaScript lint (including `public/upload-worker.js`), fresh SQLite provisioning, HTTP smoke tests, PowerShell parsing, duplicate/missing batch-label branch detection, explicit initial certificate-key generation, safe certificate-key rotation with historical-key retention, administrator input validation and PHP PATH discovery. The interactive installer is still not executed end-to-end on the user's Windows/XAMPP machine.

CI does not prove full Windows/XAMPP execution on the user's machine, real-browser builder interactions, WCAG 2.2 AA conformance, screen-reader behavior, real-device passkeys, live DPO/Groq/Zoom/Google Meet/SMTP operation, production cPanel permissions, off-site backups or a completed restore rehearsal. Legal operator identity, jurisdictional applicability, provider regions/contracts, children's privacy, retention and final legal text require operator/counsel approval.

The old CMS browser smoke workflow was retired at the user's direction. Do not reintroduce it; use focused browser/device acceptance that does not revive that suite.

## 6. Recommended implementation order

1. **Phase 1 — Installer/deployment:** code and CI checks are complete; still require a full interactive Windows/XAMPP install and cPanel restore rehearsal.
2. **Phase 2 — Authentication/security:** assessment expiry/grace, attendance expiry, trusted-proxy allowlisting, JSON size limits and safe certificate-key generation/rotation tooling are implemented; real-device MFA/passkey verification remains a release check.
3. **Phase 3 — Commerce/inventory:** RESOLVED in code and regression-tested; provider refunds remain manual/provider operations, not an automatic refund feature.
4. **Phase 4 — Payments:** DPO PTL units and local reservation/order expiry are aligned in code and regression-tested; run provider sandbox tests, then continue the remaining payment reconciliation and recovery checks.
5. **Phase 5 — Courses/live sessions:** live-only completion, attendance-based certificates, provider-managed edit safeguards and remote cancellation are implemented; real Zoom/Google provider verification remains a release check.
6. **Phase 6 — CMS/visual builder:** responsive rendering and published course/product repeater templates with safe item bindings are implemented. The reusable section library now inserts live-linked shared component references; editing a linked section updates the source under revision-and-checksum optimistic concurrency, and all pages resolve the latest source at render time. Shared sections retain up to 50 revisions; restoring an earlier version creates a new revision rather than rewriting history. Component references are cycle-limited, nested shared sections are rejected, and deletion is blocked while pages reference a component. Remaining verification: manually exercise multi-page linked edits, responsive editor interactions and shared-section recovery in the actual browser; do not restore retired CMS acceptance tests.
7. **Phase 7 — UI/UX/accessibility:** browser/device, contrast, alignment, keyboard and screen-reader validation.
8. **Phase 8 — AI/privacy/media:** preserve opt-in memory, strengthen archive scanning and implement approved data-rights workflows.
9. **Phase 9 — Release readiness:** provider verification, legal review, backup/restore rehearsal, monitoring and release sign-off.

**Phase 0 exit:** repository inventory, migration review, critical-path findings, CI baseline and implementation order are recorded. The Phase 0 inspection was read-only; Phase 1 and Phase 2 remediation commits followed it and are recorded above.
