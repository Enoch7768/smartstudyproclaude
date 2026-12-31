# Public utility, SEO endpoint and certificate verification audit — 12

**Date:** 2026-12-31  
**Repository:** `Enoch7768/smartstudyproclaude`  
**Branch:** `main`  
**Scope:** Public utility endpoints, crawler-facing files, certificate verification, email verification entry, and invalid password-reset token handling.  
**Method:** Playwright against `http://localhost:3000`; response status, content type, page content, and a 375px layout spot-check.

## Endpoint results

| Endpoint | HTTP | Content type | Observed behavior |
|---|---:|---|---|
| `/health` | 200 | `application/json` | Returns a minimal `{"status":"ok"}` response |
| `/sitemap.xml` | 200 | `application/xml` | Valid-looking sitemap XML with public pages and catalogue details |
| `/robots.txt` | 200 | `text/plain` | Disallows admin, dashboard, learning, checkout, cart, auth, order and payment paths; advertises sitemap |
| `/llms.txt` | 200 | `text/plain` | Describes SmartStudyPro and links to public resources with guidance not to access private areas |
| `/cookies` | 200 | `text/html` | Branded cookie/browser storage notice |
| `/verify` | 200 | `text/html` | Public certificate lookup form |
| `/verify/000000` | 404 | `text/html` | “No matching certificate” result |
| `/verify/not-a-number` | 404 | `text/html` | Same safe not-found verification result |
| `/reset-password/not-a-valid-token` | Redirect to reset request | `text/html` after redirect | Invalid token message; returns visitor to forgot-password page |
| `/verify-email` | 200 | `text/html` | Email verification instructions and resend form |

## Crawler-facing review

- The sitemap contains the homepage, course and product catalogues, cookie notice, About, Contact, FAQ, Privacy, Terms, four course detail pages, and two product detail pages.
- The sitemap does not list authenticated dashboard, learning, checkout, or admin URLs, which is appropriate for a public sitemap.
- `robots.txt` disallows sensitive and account-related paths. This is a crawler instruction, not an access-control mechanism; actual protection must continue to come from server-side authentication and authorization.
- `llms.txt` gives a concise public description, points to public pages, and explicitly warns automated readers away from private student/admin resources.
- The local runtime generates absolute URLs using `http://localhost:3000`. This is expected for this local test environment; production must generate URLs using the configured canonical production host. Production host configuration was not verified in this browser pass.

## Certificate verification

- The lookup form is public and exposes a labeled certificate-number input.
- Both a numeric-looking nonexistent number and a malformed string returned HTTP 404 and the same generic “No matching certificate” message.
- The generic response avoids exposing whether a particular user or certificate record exists.
- A real valid certificate was not available for this test, so successful verification, displayed holder/course data, revocation state, and QR-code destination behavior remain unverified.
- The certificate number field was not marked required in the inspected DOM. The server response still handled the submitted empty/malformed cases safely, but client-side required validation could improve form guidance. Empty submission was not executed in this pass.

## Email verification and reset-token handling

- `/verify-email` presents the expected instructions and a required email field for requesting another verification link.
- An obviously invalid reset token did not expose a reset form; the browser was redirected to `/forgot-password` with an invalid/expired-link message.
- No email was sent, no account was created, and no valid token was consumed.
- Rate limiting, token entropy, token single-use behavior, expiry enforcement under controlled time, and account enumeration resistance were not verified end-to-end.

## Responsive spot-check

At 375px:
- Cookie notice, certificate verification, and email verification pages had no horizontal document overflow.
- The document width measured 360px for the cookie and certificate pages and 371px for email verification, within the 375px viewport.
- The cookie notice and certificate page used the standard public footer; email verification uses the focused auth layout without the public footer. This appears intentional but should remain consistent with the chosen auth design.

## Findings and follow-up

1. **No blocking runtime defect found** in these utility endpoints during this pass.
2. **Certificate form polish:** consider making the certificate number field required client-side and provide clear inline validation before submission.
3. **Production URL verification remains open:** confirm sitemap and llms URLs use the actual canonical HTTPS host after deployment.
4. **Valid certificate flow remains unverified:** test a legitimate active certificate and a revoked certificate in a safe test environment.
5. **Email workflows remain unverified:** use a controlled mail sink or test inbox to verify email verification and reset delivery without exposing real user accounts.

## Not tested / not claimed

No valid certificate verification, real email delivery, password reset completion, account creation, authentication, payment, or protected media access was performed. This is an endpoint and entry-state audit, not a full SEO or security certification.
