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
4. An HTTP smoke test against PHP's built-in server for `/health`, database-backed `/about` and `/courses` pages, a static CSS asset and a clean-route 404.
5. The complete `php tests/run.php` suite.

**Latest successful Phase A branch run:** [CI run 48177595602](https://github.com/Enoch7768/smartstudyproclaude/actions/runs/48177595602), commit `4abd4e53f4145c644ba9d47121fddb90eb8b634a` (9 December 2026): **1,122 passed, 0 failed**. PHP syntax lint, JavaScript syntax checks, fresh migrations (30 applied), built-in-server smoke checks and the full PHP suite all passed. Later commits in the Phase A branch still require a final green run before merge.

## Test scope

The PHP suite covers core/security, authentication and access, payments and commerce, inventory and digital entitlements, media safety, reimbursements, learning and certificates, assessments, live sessions, CMS persistence/publishing, AI privacy, notifications, diagnostics, theme contrast, responsive document rules and visual-builder document/API behavior.

The Phase 1 regression case also verifies:
- Published pages containing visitor-dependent header/footer output are not served from shared static artifacts.
- Expired enrollments are excluded from AI lesson retrieval, course listings and assessment listings.
- Public videos support byte-range delivery while private videos remain inaccessible.
- Provisioning preserves administrator-managed navigation.
- Asset URLs reject raw and percent-encoded directory traversal, and cache versions are resolved only for files inside `public/assets`.
- Apache applies one-year immutable caching and `nosniff` to versioned static assets when `mod_headers` is enabled.
- Shared storage/database path validation rejects public-web-root paths, public symlink aliases and unprotected project-root paths; in-memory SQLite remains supported for tests.
- Apache denies direct access to private storage through both the storage-local and project-root access rules.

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


## Phase 0 baseline note

The Phase 0 audit records the exact source tree inventory and known verification limits in `docs/PHASE_0_AUDIT.md`. The test count is PHP assertions from the custom harness, not a count of independent end-to-end browser tests.


The Phase A regression file covers transactional email queueing, deduplication, bounded retry and manual retry, worker lease recovery, stale payment reconciliation leases, provider-error isolation, complete backup manifests/checksums, staged restore, media-file consistency, private published artifacts and generated builder CSS.
