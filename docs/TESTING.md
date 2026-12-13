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
2. JavaScript syntax checks for `public/assets/js/*.js` and the root `public/upload-worker.js`.
3. A Windows runner parses the PowerShell command embedded in `setup.bat`, checks every `goto` target resolves to exactly one batch label, validates administrator input, and checks PHP PATH discovery.
4. Fresh SQLite migration/provisioning, explicit initial certificate-key generation, certificate-key rotation with historical-key retention, and pending-administrator creation.
5. An HTTP smoke test against PHP's built-in server for `/health`, database-backed `/about` and `/courses` pages, a static CSS asset and clean-route 404s.
6. The complete `php tests/run.php` suite.

**Verified current baseline run:** [CI run 49120969907](https://github.com/Enoch7768/smartstudyproclaude/actions/runs/49120969907), commit `2ec2b9ff4af35f57109e9c2f3566f79b7599415b` (13 December 2026): **1,693 passed, 0 failed**. Both Ubuntu and Windows jobs passed, including PHP/JavaScript lint, fresh SQLite provisioning, HTTP smoke tests, installer PowerShell parsing, batch-label/branch validation, explicit initial certificate-key generation, safe certificate-key rotation with historical-key retention, administrator-input validation and PHP PATH discovery. This still does not constitute a full interactive installer run on the user's Windows/XAMPP machine.

## Test scope

The PHP suite covers core/security, authentication and access, payments and commerce, inventory and digital entitlements, media safety, reimbursements, learning and certificates, assessments, live sessions, CMS persistence/publishing, AI privacy, notifications, diagnostics, theme contrast, responsive document rules and visual-builder document/API behavior. CI additionally exercises fresh certificate-key generation and rotation while retaining historical public keys. The PHP suite includes an isolated SQLite regression for legacy pending-registration migration and verification-token preservation.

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
- Live DPO Pay, Groq, email and meeting-provider verification.
- Production hosting, private storage permissions, backup/restore and operational diagnostics.

Record these as explicit verification gaps. Do not describe CI as proof of browser, accessibility or production acceptance.


## Phase 0 baseline note

The Phase 0 audit records the exact source tree inventory and known verification limits in `docs/PHASE_0_AUDIT.md`. The test count is PHP assertions from the custom harness, not a count of independent end-to-end browser tests.


The Phase A regression file covers transactional email queueing, deduplication, bounded retry and manual retry, worker lease recovery, stale payment reconciliation leases, provider-error isolation, complete backup manifests/checksums, staged restore, media-file consistency, private published artifacts and generated builder CSS.
