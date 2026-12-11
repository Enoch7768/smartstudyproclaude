# SmartStudyPro — Phase 2: Financial and Transaction Integrity

**Status:** Implementation and automated regression coverage complete; live-provider and production-operation verification remain  
**Branch:** `main`  
**Scope:** payment lifecycle, DPO callback/recovery, duplicate fulfilment protection, shipment transitions and online-activity reimbursement settlement evidence.

## 1. Payment lifecycle and idempotency

- Payment records are reserved before provider initialization and are tied to the order's server-calculated amount and currency.
- Provider verification checks the amount and currency against both the payment record and order before fulfilment.
- Payment state changes, event processing and order fulfilment run transactionally.
- Provider event identifiers are deduplicated by provider; repeated processed events cannot fulfil the same order twice.
- Callback payloads are treated as verification triggers, not as proof of payment.
- Fulfilment and notification intent are committed with the business transaction; email delivery is handled by the transactional outbox worker.

## 2. DPO initialization timeout and recovery

A network timeout does not prove that DPO failed to create a transaction. The application therefore retains an ambiguous initialization as `initiated` with `failure_reason=initialization_outcome_unknown`.

- The local payment public ID is used as the stable DPO CompanyRef.
- A second payment attempt is blocked while the outcome is unresolved.
- The customer is told not to pay again while DPO confirmation is pending.
- The scheduled reconciliation worker uses bounded batches, database-backed leases, retry backoff and per-payment exception isolation.
- If the DPO token response was lost, reconciliation verifies by the stable CompanyRef.
- Webhook verification checks the exact CompanyRef, amount and currency; callback-supplied tokens are not attached to an uncertain payment.
- A late initialization response or timeout cannot downgrade a payment already confirmed by a callback.
- Orders with an active DPO attempt cannot be cancelled manually, so a pending provider transaction cannot silently lose its reserved course seat or stock. The stale-order expiry path may close an aged attempt only after the configured grace checks.

## 3. Shipment state integrity

`ShipmentService` owns the transition map and enforces it inside a database transaction.

| Current state | Allowed next states |
|---|---|
| pending | processing, cancelled |
| processing | dispatched, cancelled |
| dispatched | delivered |
| delivered | none |
| cancelled | none |

Dispatch requires a tracking number/reference. Terminal shipments cannot have their metadata rewritten through the transition endpoint. Cancellation marks linked order items cancelled and cannot satisfy the delivered-item calculation used to mark an order fulfilled. Reopening is not implicit; any future recovery path must be a separately named and audited administrator operation.

## 4. Reimbursement settlement

The online-only reimbursement policy remains unchanged: eligible paid online learning activities may be reimbursed; physical products are excluded. Remaining eligible amounts account for existing non-rejected reimbursement requests so pending/approved/paid requests cannot be over-allocated.

The states mean:
- `pending`: awaiting administrator review.
- `approved`: approved for repayment; no money has been sent by this state change.
- `rejected`: declined.
- `paid`: the administrator has recorded the completed repayment with a payout method, transaction/reference evidence and explicit confirmation that the funds were sent and the reference was verified.

Automatic DPO refund execution is not implemented. The administrator must execute the repayment through DPO or the selected payout channel, then record evidence. This distinction is shown in the admin UI; payout actions are audited and students are notified only after the record is marked paid. Production operations must reconcile recorded evidence against DPO/bank settlement reports.

## 5. Webhook protection

The DPO webhook has a dedicated per-source-IP limit of 30 requests per minute and returns an XML protocol error with HTTP 429 when throttled. It also rejects oversized, non-XML and unsafe XML payloads before provider verification. Provider event deduplication and server-side verification remain in force.

## 6. PayPal retirement and existing database compatibility

Migration `037_retire_legacy_paypal_payments.sql` preserves historical PayPal records under the legacy provider marker while preventing new PayPal transactions. The legacy-upgrade regression suite exercises an existing database that has already applied the original payment migration, including preservation of historical payment/order/reimbursement records and indexes/constraints.

## 7. Automated regression coverage

Relevant suites:
- `tests/cases/03_commerce.php`: payment idempotency, webhook verification and throttling.
- `tests/cases/04_products.php`: inventory, shipment state transitions and fulfilment.
- `tests/cases/21_phase_a_reliability.php`: callback/initiation races, DPO timeout recovery, CompanyRef verification, reconciliation leases and the in-flight cancellation guard.
- `tests/cases/29_legacy_paypal_migration.php`: forward migration compatibility after PayPal retirement.

## 8. Remaining production sign-off

Automated tests do not prove provider or hosting behavior. Before enabling real payments, complete and record:
1. DPO sandbox success, decline, cancellation and timeout/response-loss scenarios.
2. Duplicate and delayed DPO callback delivery through the real HTTPS endpoint.
3. Reconciliation cron execution, monitoring and alerting.
4. Actual payout evidence reconciliation against DPO/bank settlement reports.
5. Shipment updates through the administrator browser and actual carrier tracking workflow.
6. Restore/recovery checks using the production deployment profile.

**Completion rule:** Phase 2 is source-implemented and automated-tested when the current main-branch CI run is green. External DPO sandbox acceptance, payout settlement reconciliation and production cron/alert verification remain explicit deployment gates, not assumed successes.
