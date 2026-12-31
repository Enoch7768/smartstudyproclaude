# Local test-account authentication blocker investigation — 15

**Date:** 2026-12-31  
**Repository:** `Enoch7768/smartstudyproclaude`  
**Branch:** `main`  
**Scope:** Investigate why the supplied local student and administrator test identities cannot sign in, using the observed browser result and the current authentication implementation.  
**Method:** Playwright sign-in attempts plus GitHub source inspection of `app/Services/Auth.php`, `app/Controllers/AuthController.php`, `tools/create-admin.php`, and `tests/cases/02_auth.php`.

## Observed browser result

The supplied student and administrator credentials were each submitted through the visible login form. Both returned the generic “The email or password is incorrect” response and remained on `/login`. No authenticated session was established.

The report does not reproduce passwords or other secrets.

## What the code establishes

1. The login service normalizes the email, queries the `users` table for that exact email, and verifies the submitted password against the stored password hash.
2. If the email does not exist, or the password does not match, the service returns the same generic invalid-credentials result. This is intentional and avoids disclosing whether an email address has an account.
3. A user with `pending_verification` status receives a distinct internal `unverified` reason, and the login controller asks them to verify their email before signing in.
4. Public registration does not immediately create an active user. It creates a pending registration and sends a one-time verification link. The user row is created only after the email verification link is successfully used.
5. Administrator creation through `tools/create-admin.php` also creates a pending administrator registration. The admin account is activated only after email verification.
6. The repository authentication test creates its own isolated users with test helper functions; it does not establish that the currently running local database contains the supplied browser test accounts.

## Most likely explanation — not yet proven

The running local database likely does not contain active user rows matching the supplied test identities and password hashes, or the accounts were never verified in that database. The generic login error alone cannot distinguish a missing account from a wrong password. No database inspection was available during this browser pass, so this remains a diagnosis to verify rather than a confirmed root cause.

## Safe resolution path

Use the existing local database and an authorized setup process rather than weakening login checks or hardcoding credentials into application code:

1. Check the local database's user and pending-registration records for the supplied test email addresses. Do not expose password hashes or tokens in audit reports.
2. If the student account is absent, create a dedicated test student through the normal registration flow and complete email verification using a controlled local mail sink/inbox.
3. For the admin account, use the documented `tools/create-admin.php` setup path only if no administrator or pending administrator already exists. Complete its email verification through the controlled mail sink.
4. If an account exists but the password is unknown, use the supported password-reset flow in the isolated local environment rather than changing authentication behavior.
5. Confirm the account status is active and the role is correct, then sign in through the browser.
6. Keep all test credentials out of source control, logs, screenshots, and audit reports.

Do not create a second administrator or bypass email verification. The code enforces a single administrator registration/account and intentionally gates activation on verification.

## Impact on the audit

This is the current blocker preventing realistic visual and functional review of authenticated student and admin pages. The route-gate reports establish only unauthenticated behavior. They must not be treated as completion of the student/admin UI audit.

## Next verification

Once the local database and mail sink are available, verify successful sign-in, role-specific landing pages, session persistence, logout, and the student/admin route matrix. Then continue the full visual audit of every authenticated route and state.
