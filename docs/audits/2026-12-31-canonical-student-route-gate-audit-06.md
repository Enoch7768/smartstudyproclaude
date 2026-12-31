# SmartStudyPro — Canonical student route discovery and unauthenticated gate audit

**Date:** 2026-12-31  
**Target:** Local application at `http://localhost:3000`  
**Method:** Repository route-definition inspection followed by Playwright direct-route navigation  
**Status:** Canonical route names identified; authenticated student UI still not audited.

## Canonical route discovery

The student route definitions in `routes/student.php` place the student workspace under `/dashboard`, not `/student`.

The route file defines these GET pages:
- `/dashboard`
- `/dashboard/courses`
- `/dashboard/bookmarks`
- `/dashboard/sessions`
- `/dashboard/assessments`
- `/dashboard/notifications`
- `/dashboard/library`
- `/dashboard/support`
- `/dashboard/orders`
- `/dashboard/certificates`
- `/dashboard/account`
- `/dashboard/ai`
- `/learn/{slug}`
- `/learn/{slug}/{lesson}`

The same route file defines related POST actions for session registration/cancellation, assessment attempts, notification read state, support requests/replies, account updates, AI conversations/privacy/memory, lesson completion and bookmarks. Those write actions were not submitted in this audit.

## Browser verification

Playwright navigated to the following canonical student GET paths while unauthenticated:
- `/dashboard`
- `/dashboard/courses`
- `/dashboard/bookmarks`
- `/dashboard/sessions`
- `/dashboard/assessments`
- `/dashboard/notifications`
- `/dashboard/library`
- `/dashboard/support`
- `/dashboard/orders`
- `/dashboard/certificates`
- `/dashboard/account`
- `/dashboard/ai`
- `/learn/introduction-to-web-design`
- `/dashboard/library/exam-revision-guide/read`

All 14 requests redirected to `/login` in the unauthenticated browser session. This is consistent with the authentication middleware applied to the student route group.

## Clarification to earlier route probe

The earlier report `2026-12-31-unauthenticated-route-gate-audit-05.md` recorded 404s for guessed `/student/*` paths. Those guesses were not canonical routes. The repository route definition now confirms that the student workspace is under `/dashboard`; therefore the earlier 404s must not be interpreted as missing student features.

## Findings and next steps

1. **Authentication gate observed across the canonical student routes.** All tested routes redirected to sign-in while unauthenticated.
2. **Authenticated student pages remain unverified.** A valid browser login and actual page navigation are required before reporting visual or interaction findings.
3. **The login flow needs a stable Playwright session.** Previous browser automation calls have intermittently reported browser-session conflicts or selector context mismatch. The next audit should establish one browser session, authenticate once, then inspect all dashboard routes in that same session.
4. **Student route coverage should be derived from the route definition and actual navigation**, including parameterized lesson, assessment, certificate, support and order details—not guessed paths.

## Evidence boundary

This report records repository route definitions and unauthenticated navigation only. It does not certify authenticated student UX, lesson playback, course entitlement, assessment submission, account settings, or authorization against direct API requests.
