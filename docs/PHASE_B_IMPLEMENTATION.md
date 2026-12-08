# Phase B — Academic Support Desk

**Branch:** `phase-b/academic-support-desk`  
**Base:** `35f5002fcc2815fbc3eafeaf1eb3eef64adb2ae8`  
**Status:** In progress

## Objective

Deliver a first-party student support workflow for homework assistance, science-project support and general academic guidance. Reuse the existing PHP/SQLite architecture, private media storage, authentication, notifications, audit trail and payment/order system. Preserve the existing CMS and SmartStudyPro visual identity.

## Scope

- Student request creation, private attachments, request history and secure replies.
- Admin queue, search/status filters, priority, status transitions, public replies and internal-only notes.
- Audited status history and student-visible activity.
- Optional quotes with student acceptance/decline.
- Accepted quotes become ordinary SmartStudyPro orders and are paid through existing checkout/payment providers; no separate payment gateway or refund system.
- Ownership, CSRF, throttling, upload validation, message visibility and attachment authorization tests.

## Data model

Migration `031_create_academic_support.sql` adds support requests, messages, status history, private attachments and quotes. The student-facing request ID is a random public ID; database IDs are never used as authorization tokens.

## Release gates

- Full custom test harness and migration/lint/smoke CI must pass.
- Verify student-to-student isolation and internal-note secrecy.
- Verify quote acceptance creates exactly one payable order and payment fulfillment marks the quote paid.
- Verify attachment access for owner/admin only.
- Production SMTP, real hosting uploads and payment sandbox verification remain deployment checks.
