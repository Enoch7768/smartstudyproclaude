# Testing

Run the complete automated suite:

```powershell
php tests/run.php
```

Filter by test file when diagnosing a failure:

```powershell
php tests/run.php learning
php tests/run.php phase1_security_regressions
```

The project uses its own PHP test harness. Composer, PHPUnit, npm and browser automation are not required.

## CI pipeline

The GitHub Actions workflow runs:

1. PHP syntax lint across PHP files outside runtime storage.
2. JavaScript syntax checks for the shipped frontend assets.
3. A fresh SQLite migration/provisioning run.
4. The complete `php tests/run.php` suite.

**Latest successful main-branch run:** [CI run 48073192027](https://github.com/Enoch7768/smartstudyproclaude/actions/runs/48073192027), commit `f32e7231abe3a51018a57ea6e6c1349410d37624` (8 December 2026): **940 passed, 0 failed**. PHP lint, JavaScript syntax checks, fresh migrations and the full PHP suite all passed.

## Test scope

The PHP suite covers core/security, authentication and access, payments and commerce, inventory and digital entitlements, media safety, reimbursements, learning and certificates, assessments, live sessions, CMS persistence/publishing, AI privacy, notifications, diagnostics, theme contrast, responsive document rules and visual-builder document/API behavior.

The Phase 1 regression case also verifies:
- Published pages containing visitor-dependent header/footer output are not served from shared static artifacts.
- Expired enrollments are excluded from AI lesson retrieval, course listings and assessment listings.
- Public videos support byte-range delivery while private videos remain inaccessible.
- Provisioning preserves administrator-managed navigation.

Builder cases are PHP-level schema, service, route and editor-shell checks. They do not simulate pointer interactions in a real browser.

## Browser and production verification

The old CMS browser-acceptance workflow and `tests/browser/cms-smoke.cjs` were retired as requested. Do not reintroduce that retired suite.

Automated tests do not replace these separate release checks:

- Real browser interaction with drag/drop, resize handles, inline editing, autosave, undo/redo and publishing.
- Responsive behavior on phone, tablet, desktop and foldable widths.
- Keyboard-only operation, screen-reader output and WCAG 2.2 AA review.
- Live PayPal/DPO, Groq, email and meeting-provider verification.
- Production hosting, private storage permissions, backup/restore and operational diagnostics.

Record these as explicit verification gaps. Do not describe CI as proof of browser, accessibility or production acceptance.
