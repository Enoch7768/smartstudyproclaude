# Phase B — Academic Support Desk

**Merged into:** `main`  
**Implementation commit:** `bda6a96cf4104ee4fa2b53346c641a79c581cc58`  
**Base:** `35f5002fcc2815fbc3eafeaf1eb3eef64adb2ae8`  
**Status:** Merged; post-merge CI green; production verification gates remain

## Objective

Deliver a first-party student support workflow for homework assistance, science-project support and general academic guidance. Reuse the existing PHP/SQLite architecture, private media storage, authentication, notifications, audit trail and payment/order system. Preserve the existing CMS and SmartStudyPro visual identity.

## Scope

- Student request creation, private attachments, request history and secure replies.
- Admin queue, search/status filters, priority, status transitions, public replies and internal-only notes.
- Audited status history and student-visible activity.
- Optional quotes with student acceptance/decline.
- Accepted quotes become ordinary SmartStudyPro orders and are paid through existing checkout/payment providers; no separate payment gateway or refund system.
- Ownership, CSRF, throttling, upload validation, message visibility and attachment authorization tests.

## Implemented workflow

### Student experience
- Support Desk entry in the student navigation, request list, request form and private conversation page.
- Request categories: homework help, science project support and academic guidance.
- Captures subject area, academic level, optional deadline, title and a detailed brief.
- Student replies, request progress history and quote decisions remain in one conversation.
- Student ownership is checked in both controllers and service methods.

### Administrator experience
- Dedicated support queue with search, status and internal-priority filters.
- Request detail includes the student's brief, attachments, conversation and status history.
- Administrator can send student-visible replies or internal-only notes, update status and priority, and send a quote.
- Internal notes and internal attachments are excluded from all student queries and download routes.

### Files and privacy
- Reuses private MediaService storage and MIME verification.
- Up to five attachments, 10 MB per file and 25 MB combined per request/message.
- ZIP archives are rejected; Office documents are accepted as files but are never extracted.
- Only the request owner and administrator can download an attachment.
- Media-library deletion treats attached support evidence as in use.

### Quotes and payment
- One active quote per request, with amount, currency, description and optional expiry.
- Student accept/decline is recorded; expired quotes cannot be accepted.
- Accepted quotes create an ordinary order with a support-service line item.
- Existing PayPal/DPO/demo payment verification is reused. No new payment endpoint or gateway exists.
- Verified payment marks the quote paid and the request in progress. Cancelling an unpaid order cancels its quote and returns the request to the queue.

## Data model

Migration `031_create_academic_support.sql` adds support requests, messages, status history, private attachments and quotes. The student-facing request ID is a random public ID; database IDs are never used as authorization tokens.

## Current automated coverage

Latest successful post-merge main CI: [run 48186270065](https://github.com/Enoch7768/smartstudyproclaude/actions/runs/48186270065) — **1,179 assertions passed, 0 failed**. PHP lint, JavaScript lint, fresh migrations and built-in-server smoke checks passed.

The Phase B regression suite covers request creation and ownership, student/admin routes, private attachments, internal-note secrecy, status history, replies, quote creation and decisions, expiry, unpaid-order cancellation, existing demo-payment fulfillment, upload size/type limits and media-library deletion protection.

## Release gates

- Full custom test harness and migration/lint/smoke CI must pass on the final main commit.
- Verify student-to-student isolation and internal-note secrecy.
- Verify quote acceptance creates exactly one payable order and payment fulfillment marks the quote paid.
- Verify attachment access for owner/admin only, including a real uploaded file on the target host.
- Production SMTP delivery, real hosting uploads and PayPal/DPO sandbox verification remain deployment checks.
- The default privacy-policy seed now describes support request and attachment processing for new installations. Existing installations must update and republish their CMS privacy page before enabling the Support Desk; define retention/deletion periods and obtain qualified privacy/legal review first.
