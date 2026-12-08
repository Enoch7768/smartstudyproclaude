# Phase A — Production Reliability Implementation

**Merged into:** `main` via [PR #16](https://github.com/Enoch7768/smartstudyproclaude/pull/16)  
**Merge commit:** `9f66bcedb1f6992edc30d36e88ee6fed916de7bf`  
**Base:** `eaf2fa8c6bd87d47914f2a98b21589693bfb3327`  
**Status:** Implementation complete; production verification gates remain

## A1 — Transactional notification outbox

Implemented:
- Migration `029_create_notification_outbox.sql`.
- Durable email intent persisted in the same DB transaction as notification/business changes.
- Stable deduplication key for order payment confirmation.
- CLI-only worker `tools/send-outbox.php`, bounded to 1–100 messages per run.
- SMTP dispatch occurs outside the transaction that claims the message and outside the payment/fulfillment transaction.
- Five attempts maximum with 1, 5, 15, 60 and 360 minute retry intervals.
- Five-minute worker leases and recovery of expired leases.
- Terminal failure state and redacted transport failure code.
- Developer-only manual retry control with audit logging; deleting a user cascades to their queued email so pending messages are not sent after account deletion.
- Developer diagnostics counts for pending/retry, processing and failed outbox records, plus the latest completed backup set.
- Regression tests for transaction boundary, deduplication, retry, lease recovery and refusal to dispatch inside a transaction.

Delivery semantics are at-least-once. SMTP cannot provide exactly-once delivery if the worker crashes after the remote server accepts the message but before local success is recorded. Stable event keys prevent duplicate queue records, not every possible duplicate delivery.

## A2 — Scheduled payment reconciliation

Implemented:
- Migration `030_create_payment_reconciliation_locks.sql`.
- CLI-only worker `tools/reconcile-payments.php`.
- Scheduled reconciliation is limited to PayPal and DPO payments at least five minutes old.
- Database-backed five-minute leases prevent two scheduled workers from verifying the same payment concurrently.
- Pending results back off for 15 minutes; provider errors back off for five minutes.
- Each payment is isolated so one exception does not stop the remaining batch.
- Existing amount/currency verification and provider server-side verification remain in `verifyAndApply()`.
- Administrator-triggered reconciliation remains available and now shares the lease mechanism.
- Developer diagnostics show stale pending payments and recorded reconciliation errors.
- Regression tests cover stale-age filtering, backoff, expired lease recovery and provider-error isolation.

## A3 — Complete backup and restore

Implemented:
- `BackupService` creates a private backup-set directory using SQLite `VACUUM INTO` plus copies of `storage/uploads`, `storage/published-pages` and generated `public/assets/published-pages` builder CSS.
- Manifest records every file's relative path, size and SHA-256 checksum.
- SQLite integrity and foreign-key checks run before a set is accepted.
- Every `media_files.storage_path` referenced by the database snapshot must exist in the copied uploads tree; a mismatch aborts the backup.
- Backup source symlinks, unsafe paths, non-regular files and files changing during copy are rejected.
- Backup directories/files receive restrictive permissions; retention prunes only completed backup-set directories.
- `php tools/backup.php --verify=/path/to/set` verifies inventory, checksums and SQLite integrity.
- `php tools/restore.php --source=/path/to/set --target=/path/outside/application` stages a verified copy without touching live storage or the live database.
- Regression tests cover database integrity, media consistency, private uploads, private published-page artifacts, generated builder CSS, checksum tampering, unmanifested files and refusal to restore inside the application directory.

A production restore rehearsal and encrypted off-site copy are still operational release gates.

## Verification still required

- Post-merge main CI: [run 48178597658](https://github.com/Enoch7768/smartstudyproclaude/actions/runs/48178597658) — 1,122 assertions passed, 0 failed; PHP/JavaScript lint, 30 migrations and HTTP smoke checks passed.
- Configure cron on the target host for `send-outbox.php` and `reconcile-payments.php`.
- Verify actual SMTP delivery and retry behavior with a controlled test mailbox.
- Verify PayPal and DPO sandbox payment reconciliation and webhook races.
- Validate cron overlap and SQLite busy behavior on the target hosting environment.
- Rehearse backup/restore in a separate environment, including custom `DB_PATH` and public CSS permissions, before production use.
- Copy completed backup sets to encrypted off-site storage and verify retention.
