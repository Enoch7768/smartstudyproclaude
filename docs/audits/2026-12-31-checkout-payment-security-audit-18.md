# Checkout and payment security audit 18

Date: 2026-12-31  
Repository: `Enoch7768/smartstudyproclaude`  
Branch reviewed: `main`  
Scope: guest checkout gate in the running local app; checkout/order/payment route wiring; checkout, order and payment service source; DPO and demo gateway source; relevant automated regression-test source.

## Executive result

The public checkout gate behaved as expected in the available browser session: a guest request to `/checkout` ended at `/login` with a sign-in notice. The cart rendered normally while empty. Payment implementation has substantial defensive controls in source, including server-side order totals, payment ownership checks, provider verification, amount/currency matching, duplicate-event handling, and reconciliation leases.

This was a browser-plus-source audit, **not** a completed authenticated payment journey. The local test identities previously supplied were rejected by the running app, so no authenticated checkout, payment initiation, order fulfilment, or provider sandbox transaction could be performed. DPO production/provider behaviour remains unverified.

## Browser observations

Using Playwright against `http://localhost:3000`:

- `GET /cart`: HTTP 200, title “Your cart · SmartStudyPro”, H1 “Shopping Cart”; empty-state message and “Browse courses” recovery action rendered.
- `GET /checkout`: browser ended at `/login`, HTTP response observed as 200 for the final login page; sign-in page displayed “Please sign in to continue.”
- `GET /login`: HTTP 200 and the expected sign-in form rendered.

The checkout route's redirect was observed in the browser. This did not test a logged-in user's checkout page or POST submission.

## Source findings

### Route protection and request throttling

- Checkout GET, checkout POST, order payment, order cancellation, payment return, payment cancellation, and demo-payment routes are grouped behind authentication in `routes/web.php`.
- Checkout POST is throttled; order payment has its own throttle.
- The DPO webhook is intentionally public for provider callbacks and has a separate request throttle.
- Cart add has a throttle. Cart update/remove are POST routes; their CSRF and ownership behaviour should be included in the broader cart mutation test suite.

### Order creation and price integrity

- `OrderService::createFromCart()` reloads the active cart using both cart ID and user ID inside a transaction.
- It obtains current cart lines and totals server-side; rejects empty/invalid carts and mixed currencies; validates physical-item shipping requirements.
- Order and order-item price snapshots are written from server-derived cart lines, not trusted client-submitted totals.
- Physical inventory and course-seat reservations are performed in the same transaction as order creation.
- The active cart is conditionally converted, and failure to convert exactly one row aborts the transaction.
- `CheckoutController::place()` validates billing and shipping fields, validates the selected provider against configured available methods, and routes zero-total orders through free fulfilment instead of a paid gateway.

### Payment initiation and state transitions

- `PaymentService::initiate()` checks the order status and configured/currency-compatible gateway.
- It reloads the order within a transaction and refuses a second initiated/pending payment for the same order.
- Payment amount and currency are snapshotted from the current order.
- Ambiguous DPO initialization errors leave the payment in an initiated/unknown state and tell the customer not to pay again while reconciliation checks it.
- A slower initialization response only changes a payment still in initiated state, avoiding downgrade of a terminal callback outcome.
- Payment verification compares provider-reported amount and currency against both the payment snapshot and current order.
- Successful payment fulfilment occurs transactionally. Duplicate successful outcomes are treated idempotently.
- Customer payment/cancellation routes resolve orders by public ID plus the current user ID.

### DPO callback handling

- Webhook handler only accepts the DPO provider, limits the body to 16 KB, checks XML content type when supplied, and rejects invalid callback payloads.
- Callback company reference must resolve to a stored DPO payment.
- If a stored provider token exists, it is compared with the callback token.
- The payment service verifies the merchant company reference with the provider for callback processing and checks that the provider's verified company reference matches the stored payment public ID.
- Callback event IDs are stored and processed idempotently; pending/error outcomes return a retryable response.
- Provider verification exceptions are logged and result in a retryable 503 response rather than granting access.

### Demo gateway

- Demo gateway configuration is disabled in production and requires the explicit demo-enabled setting.
- Demo references are constrained to a strict generated format before file access.
- Demo outcome resolution accepts only successful, failed, or cancelled states.
- Demo payment files are stored under the configured storage path, not a public route.

## Relevant automated-test evidence

The repository contains payment regression coverage in `tests/cases/03_commerce.php` and `tests/cases/21_phase_a_reliability.php`. Reviewed test sections cover DPO callback parsing and rejection, deterministic event identifiers, payment idempotency, callback/initiation races, provider verification by company reference, amount/currency mismatch, DPO timeout recovery, in-flight cancellation protection, reconciliation retry/backoff and lease recovery, and isolated provider failures.

These files were inspected, **not executed as part of this audit**. Their presence is evidence of intended regression coverage, not proof that the current branch's full suite passes.

## Outstanding verification

1. Re-establish an active local student account through the normal registration and email-verification path, or repair the local test database fixture without bypassing verification.
2. Test authenticated checkout for digital-only, physical-only, mixed, free, and invalid/stale carts.
3. Exercise payment initiation and failure/retry using a controlled demo or provider sandbox; do not use real funds.
4. Verify DPO sandbox callback delivery, duplicate callbacks, out-of-order callbacks, amount/currency mismatch, and scheduled reconciliation against the actual provider.
5. Test that an order belonging to another account cannot be paid, cancelled, or viewed through guessed public IDs.
6. Verify provider credentials and demo-payment flags are separated between development, staging, and production.
7. Run the automated suites on the exact current commit and record the result separately.

## Conclusion

No confirmed payment-security defect was established from this scope. Source review indicates meaningful server-side safeguards, but payment correctness is **not production-certified** until authenticated end-to-end checkout and DPO sandbox verification are completed. No application code was changed in this audit.
