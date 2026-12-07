# Testing

Run the complete automated suite:

```powershell
php tests/run.php
```

Filter by test file when diagnosing a failure:

```powershell
php tests/run.php learning
```

The project uses its own PHP test harness; Composer, PHPUnit, npm and browser automation are not required.

## CI pipeline

The GitHub Actions workflow runs:

1. PHP syntax lint across every tracked PHP source file outside runtime storage.
2. JavaScript syntax checks across every file in `public/assets/js/`.
3. A fresh SQLite migration/provisioning run.
4. The full `php tests/run.php` suite.

**Latest successful application test run before the browser-script cleanup:** 898 passed, 0 failed on commit `93272dd4666b1234ac4eff5e585b1606fe4e0430` (7 December 2026). The current head removes the deprecated CMS browser smoke script and expands JavaScript lint to every shipped asset; its CI run is the next verification gate.

## Test scope

The existing PHP suite covers core/security, authentication and access, payments and commerce, inventory and digital entitlements, media safety, reimbursements, learning and certificates, assessments, live sessions, CMS publishing/revisions, AI privacy, notifications, diagnostics, themes, responsive styles and the visual-builder document/API layers.

Builder cases 14–17 are focused PHP-level schema, service, route and editor-shell checks. They are not browser acceptance tests.

## Browser and production verification

The CMS browser-acceptance workflows and the legacy `tests/browser/cms-smoke.cjs` script have been retired as requested. Do not reintroduce them.

Automated tests do not replace the following manual checks:

- Real browser interaction with drag/drop, resize handles, inline editing, autosave, undo/redo and publishing.
- Responsive behavior on phone, tablet, desktop and foldable widths.
- Keyboard-only operation, screen-reader output and WCAG 2.2 AA review.
- Live PayPal/DPO, Groq, email and meeting-provider verification.
- Production hosting, private storage permissions, backup/restore and operational diagnostics.

Record these as explicit verification gaps; do not describe CI as proof of browser or production acceptance.
