# Deviations from the specification, and what is not built

## Added or changed

- DPO `pushPayments` callbacks are implemented. Callback transaction tokens are matched to the stored payment and the company reference is checked before the application independently verifies the transaction through DPO `verifyToken`. The live merchant callback still requires sandbox verification.

- `users.role` (`student` or `admin`) with a partial unique index so the database itself allows only one administrator. The spec describes one admin but lists no column for it.
- Extra tables and columns the spec needed but did not list: `rate_limits`, `learning_goals`, `live_sessions.venue_name/venue_address`, `products.delivery_fee_minor`, `pages.published_revision_id` (draft/published separation).
- Dates are stored as UTC `Y-m-d H:i:s` and shown in `APP_TIMEZONE` (default Africa/Kampala).
- Delivery fee is charged once per physical product line, not per unit.
- The product owner explicitly elevated the visual CMS to P0 with a Wix/Shopify-quality product bar. Implemented now: drag-and-drop section insertion and reordering, responsive draft canvas, section palette, searchable thumbnail media picker, alt-text editing, safe file replacement that preserves stable media references, inline text editing with structured action-label fields, direct hero/image/gallery replacement, Markdown formatting, serialized autosave, unsaved-change protection, persistent undo/redo, page revisions, visual navigation management, six starter choices, shared reusable blocks, nine-point image focal positioning, bounded image zoom and shared background/spacing/width/alignment controls and tablet/mobile layout overrides across every block type. The storefront editor now previews unsaved copy, visibility and section ordering before save. This is a substantial foundation, not a claim of feature parity. Full product/storefront composition, advanced crop and per-device overrides, and the expanded browser/device/assistive-technology acceptance remain open.
- Tests use a small custom runner instead of PHPUnit, to keep the project free of Composer dependencies. A GitHub Actions workflow runs it.
- Hybrid courses are not eligible for reimbursement because they include a physical part. Only fully online courses (app and live online) are.
- Free courses go through the same cart and checkout path (no payment step) so there is one enrolment route.

## Not implemented


- ~~Reusable content blocks shared across pages.~~ Implemented in the CMS library; referenced blocks share published content across pages and retain a local content copy when removed from the library.
- Email address verification at sign-up (tables exist; flow is not enforced; SRS classifies this as SHOULD, not MUST).
- Google sign-in.
- Automatic provider refunds through PayPal or DPO. The PRD/SRS require an auditable online-activity reimbursement workflow, not automatic gateway refund execution.
- A complete production-grade visual CMS is not yet finished. Core page editing, reusable blocks, media selection/replacement, focal-point/zoom controls, shared section design settings, durable draft history and unsaved storefront preview are implemented. Advanced image crop, per-device layout overrides and deeper product-page composition remain. The last verified Chromium run covers the earlier core authoring path; the expanded gallery, design-control and unsaved storefront preview assertions still need a passing browser run, followed by cross-template, cross-browser, real-device and assistive-technology acceptance.
- SMTP email client.
- Saved-address book management page (an address can be saved at checkout).
- Course reviews and ratings, coupons and discounts, tax rules.
- Real-time chat streaming for the AI companion (answers arrive when complete).

## Assumptions to confirm

- Brand colours and logo are placeholders (teal and saffron, a simple SVG mark). They live in CSS variables at the top of `public/assets/css/app.css` and in `public/assets/images/logo.svg`. The reference repository `Enoch7768/smartbase` could not be accessed from the build environment, so its styling was not followed.
- Default currency UGX. PayPal does not support UGX, so by default PayPal is offered only for USD orders (`PAYPAL_CURRENCIES`).
- Groq model name defaults to `llama-3.3-70b-versatile`; confirm it is still available to your account.
- Privacy policy and terms text is starter copy only.
