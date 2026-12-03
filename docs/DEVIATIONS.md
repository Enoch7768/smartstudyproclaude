# Deviations from the specification, and what is not built

## Added or changed

- DPO `pushPayments` callbacks are implemented. Callback transaction tokens are matched to the stored payment and the company reference is checked before the application independently verifies the transaction through DPO `verifyToken`. The live merchant callback still requires sandbox verification.

- `users.role` (`student` or `admin`) with a partial unique index so the database itself allows only one administrator. The spec describes one admin but lists no column for it.
- Extra tables and columns the spec needed but did not list: `rate_limits`, `learning_goals`, `live_sessions.venue_name/venue_address`, `products.delivery_fee_minor`, `pages.published_revision_id` (draft/published separation).
- Dates are stored as UTC `Y-m-d H:i:s` and shown in `APP_TIMEZONE` (default Africa/Kampala).
- Delivery fee is charged once per physical product line, not per unit.
- The first CMS editor used up/down controls and save-per-block forms. The product owner has explicitly elevated a Wix/Shopify-quality visual CMS to P0. Drag-and-drop, responsive preview, visual section palette, thumbnail media library/search/alt text, block-field image previews, autosave, click-to-select and double-click inline text editing are now implemented. Undo/redo with durable draft history, a richer media picker and browser acceptance remain outstanding.
- Tests use a small custom runner instead of PHPUnit, to keep the project free of Composer dependencies. A GitHub Actions workflow runs it.
- Hybrid courses are not eligible for reimbursement because they include a physical part. Only fully online courses (app and live online) are.
- Free courses go through the same cart and checkout path (no payment step) so there is one enrolment route.

## Not implemented


- ~~Reusable content blocks shared across pages.~~ Implemented in the CMS library; referenced blocks share published content across pages and retain a local content copy when removed from the library.
- Email address verification at sign-up (tables exist; flow is not enforced; SRS classifies this as SHOULD, not MUST).
- Google sign-in.
- Automatic provider refunds through PayPal or DPO. The PRD/SRS require an auditable online-activity reimbursement workflow, not automatic gateway refund execution.
- A complete production-grade visual CMS is not yet finished. The core visual editing workflow is implemented, but undo/redo and durable draft history, durable draft history, full storefront/product-detail template customization, rich media selection, comprehensive browser verification and cross-device acceptance remain.
- SMTP email client.
- Saved-address book management page (an address can be saved at checkout).
- Course reviews and ratings, coupons and discounts, tax rules.
- Real-time chat streaming for the AI companion (answers arrive when complete).

## Assumptions to confirm

- Brand colours and logo are placeholders (teal and saffron, a simple SVG mark). They live in CSS variables at the top of `public/assets/css/app.css` and in `public/assets/images/logo.svg`. The reference repository `Enoch7768/smartbase` could not be accessed from the build environment, so its styling was not followed.
- Default currency UGX. PayPal does not support UGX, so by default PayPal is offered only for USD orders (`PAYPAL_CURRENCIES`).
- Groq model name defaults to `llama-3.3-70b-versatile`; confirm it is still available to your account.
- Privacy policy and terms text is starter copy only.
