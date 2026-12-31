# Invalid-resource and protected-detail route audit — 09

**Date:** 2026-12-31  
**Repository:** `Enoch7768/smartstudyproclaude`  
**Branch:** `main`  
**Scope:** Nonexistent public course/product slugs, developer-only diagnostics export, and guessed protected detail IDs.  
**Method:** Playwright direct URL navigation against the local application.

## Results

| Requested URL | Observed result | Assessment |
|---|---|---|
| `/courses/not-a-real-course` | HTTP 404, branded “Page not found” | Expected public not-found handling |
| `/products/not-a-real-product` | HTTP 404, branded “Page not found” | Expected public not-found handling |
| `/admin/diagnostics/export` | HTTP 404, branded “Page not found” | Developer-only route not exposed to unauthenticated visitor |
| `/admin/courses/999999` | Redirected to sign-in page | Protected detail route gated |
| `/admin/orders/999999` | Redirected to sign-in page | Protected detail route gated |
| `/dashboard/attempts/999999` | Redirected to sign-in page | Protected student detail route gated |
| `/learn/not-a-real-course` | Redirected to sign-in page | Learning route gated before resource lookup |
| `/learn/not-a-real-course/lesson-999` | Redirected to sign-in page | Lesson route gated before resource lookup |

The final browser page for protected routes was the sign-in page (HTTP 200 after navigation). This does not report the intermediate redirect status.

## 404 presentation

Both nonexistent public detail URLs used the same branded 404 page:
- “ERROR 404” and “Page not found” are clearly visible.
- The explanatory message states that the page does not exist or is no longer available.
- Two recovery links are provided: “Go to the homepage” and “Browse courses”.

This is a sensible recovery path for a public visitor. The second action always points to the course catalogue, including when the missing URL is a product URL. That is not necessarily broken, but a product-specific recovery link or a broader “Browse products” action would be more context-aware on missing product pages.

## Security interpretation

- The tested admin and student detail routes did not expose resource content while unauthenticated.
- Learning routes redirected to sign-in before exposing course/lesson information. This is consistent with the route middleware structure.
- This is not a complete authorization test. It does not establish whether a signed-in user can access another user's attempt, order, support attachment, certificate, or media file. Object ownership and entitlement checks require authenticated testing.
- Numeric IDs used here were deliberately nonexistent placeholders. No real customer records were queried or modified.

## Outstanding work

The local student and admin test sign-ins attempted during this audit sequence were rejected by the running app. As a result, authenticated detail-page behavior, real not-found behavior after authentication, role-specific diagnostics behavior, and object-level authorization remain unverified. These must be revisited after the test-account/database mismatch is resolved.
