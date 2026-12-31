# Canonical admin route access-gate audit — 08

**Date:** 2026-12-31  
**Repository:** `Enoch7768/smartstudyproclaude`  
**Branch:** `main`  
**Scope:** Canonical admin GET routes declared in `routes/admin.php`, tested while unauthenticated.  
**Method:** Playwright direct navigation against `http://localhost:3000`. The route inventory was taken from the repository route definition rather than guessed URLs.

## Coverage and observed results

The following 21 route entry points were requested:

| Requested route | Observed final destination | Result |
|---|---|---|
| `/admin` | `/login` | Login gate |
| `/admin/courses` | `/login` | Login gate |
| `/admin/courses/new` | `/login` | Login gate |
| `/admin/products` | `/login` | Login gate |
| `/admin/products/new` | `/login` | Login gate |
| `/admin/orders` | `/login` | Login gate |
| `/admin/payments` | `/login` | Login gate |
| `/admin/reimbursements` | `/login` | Login gate |
| `/admin/support` | `/login` | Login gate |
| `/admin/sessions` | `/login` | Login gate |
| `/admin/sessions/new` | `/login` | Login gate |
| `/admin/users` | `/login` | Login gate |
| `/admin/builder/site/header` | `/login` | Login gate |
| `/admin/builder/theme` | `/login` | Login gate |
| `/admin/builder/media` | `/login` | Login gate |
| `/admin/builder/components` | `/login` | Login gate |
| `/admin/pages` | `/login` | Login gate |
| `/admin/reports` | `/login` | Login gate |
| `/admin/storefront` | `/login` | Login gate |
| `/admin/settings` | `/login` | Login gate |
| `/admin/diagnostics` | Same URL, 404 page | Developer-only route is not exposed to this session |

For the first 20 requests, the final page was the sign-in page (HTTP response observed after navigation: 200). These results confirm the unauthenticated browser is not shown the protected admin content. They do not establish the status code of each intermediate redirect response.

The diagnostics route is separately grouped behind the `developer` middleware in `routes/admin.php`. The unauthenticated request received the site's 404 page. This is consistent with a deliberately hidden developer-only route, but the correct behavior for an authenticated non-developer admin was not tested.

## What this establishes

- The tested admin entry points do not render admin screens to an unauthenticated visitor.
- Course, product, order/payment, reimbursement, support, session, user, builder, page, report, storefront, and settings entry points all land on the login page.
- The diagnostics endpoint is not exposed to the unauthenticated browser and responds with the application's 404 presentation.

## Important limitations

- Both supplied local test-account sign-in attempts (student and administrator) were rejected by the running local application with the generic invalid-credentials message. No successful authenticated session was available.
- This report is an access-gate check, **not** a visual/UX audit of the admin pages. No admin page content was rendered for inspection.
- Nested detail/edit routes with real record IDs were not enumerated here. Examples in the route definition include course/lesson/assessment editors, product/order/support/user details, page builder editor and revision screens, and upload/media operations.
- POST actions were not invoked. No course, product, order, payment, reimbursement, support, session, user, builder, media, or settings data was changed.
- Role separation between admin and developer, session expiry, CSRF enforcement, and direct object-level authorization were not verified by this browser pass.
- A successful redirect to login is not proof that every controller or data endpoint is secure; server-side authorization still requires code-level and authenticated negative testing.

## Next work

1. Repair or identify the local test-account/database mismatch so the supplied test identities can authenticate.
2. Inspect the authenticated admin dashboard and every canonical admin page, including real detail/editor pages discovered from navigation and seeded records.
3. Verify administrator-versus-developer role boundaries and direct-object access.
4. Test safe controls, keyboard/focus states, theme modes, and responsive layouts; avoid destructive actions unless an isolated test record is available.
5. Continue with the student workspace, course learning, assessments, library, support, orders, certificates, account, and AI routes using a working student session.
