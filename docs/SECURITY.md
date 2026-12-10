# Security notes

## Implemented and tested

- Passwords: bcrypt (cost 12), rehash on login when needed, minimum 8 characters.
- Sessions: HttpOnly, SameSite=Lax, Secure when `APP_URL` is https, strict mode, ID regenerated on login and logout. A random 256-bit token is also stored server-side (hash only), so sessions can be revoked: logout, password change, password reset and suspension all end them. Idle (default 2 h) and absolute (12 h) timeouts.
- CSRF: every state-changing request needs a token (form field or `X-CSRF-Token`). Payment webhooks are exempt and authenticated by provider signature instead.
- Login: generic error messages, constant-time-ish handling of unknown accounts, per-account and per-IP lockout (5 and 20 failures per 15 minutes), throttles on registration, password reset, cart, checkout, uploads and AI.
- Authorisation: server-side on every route. Guests, students, the administrator and developers are checked by middleware, and resource ownership (orders, payments, attempts, certificates) is checked in controllers. The database permits exactly one administrator.
- Money: integer minor units only. Prices are resolved on the server at checkout. Payments are only trusted after the provider confirms them through its API, with amount and currency matched to the order. Provider events are de-duplicated. The demo gateway is forced off when `APP_ENV=production`.
- Files: allow-listed extensions, content sniffing (`finfo`), image decoding check, random stored names, stored outside the web root, served only through controllers that check entitlement, `nosniff`, no execution. Path traversal is blocked. Failed database persistence removes the copied file.
- Output: user-controlled output is escaped; CMS and lesson text pass through a small safe markup renderer (no raw HTML, only http(s) or site-relative links). Trusted template markup is opt-in and must never contain user-controlled content.
- Headers: CSP (scripts from self only, no inline scripts or handlers), X-Frame-Options, Referrer-Policy, Permissions-Policy, HSTS on https.
- SQL: PDO prepared statements throughout, with typed binding.
- Logs: structured, secrets redacted (passwords, tokens, keys, bearer values). Errors show a support reference, never a stack trace in production.
- Certificates: public verification shows a masked name only.

## Known limits and decisions

- `style-src` allows `'unsafe-inline'` because progress bars and generated covers use inline style attributes. Scripts remain locked to the site's own files.
- ZIP and Office uploads are checked by extension, MIME and ZIP magic bytes only. There is no antivirus scan or full archive-structure inspection; treat uploaded archives as untrusted and add a host-provided malware scanner or disable archive uploads before accepting public uploads.
- "Read online" uses the browser's PDF viewer. This stops casual copying of the file but it is not DRM; a determined user can still save what they can view.
- Email verification is enforced at sign-up using expiring, single-use tokens stored as SHA-256 hashes. The native mailer supports SMTP with TLS/SSL, PHP `mail()` and a local log driver. Production SMTP configuration, sender-domain authentication and mailbox delivery must be verified on the target host.
- Google OpenID Connect uses PKCE, one-time state/nonce and ID-token signature/claim validation; production OAuth consent/client settings still require verification.
- Account-wide MFA is available to students and administrators: TOTP authenticator apps, WebAuthn passkeys/platform biometrics/device PINs and external FIDO2 security keys. Password and Google sign-ins require a second factor when enrolled. Recovery codes are one-time and hashed. Production passkey use requires HTTPS. See `docs/MFA.md` for enrollment, step-up and key recovery details. This has automated cryptographic tests but still needs real-device browser acceptance.
- No self-service account export or deletion workflow; personal-data requests must currently be handled by the site team.
- Certificate issuance requires PHP Sodium for Ed25519 signing. Verification can display the record without cryptographic confirmation if Sodium is unavailable, but signing is not available.
- Backup sets include a consistent SQLite snapshot, uploads and published artifacts, with integrity checks, inventory validation, checksums and staged restore. The manifest is not a signed authenticity proof; use encrypted off-site copies and rehearse restore on a separate target. The MFA encryption key at `STORAGE_PATH/mfa.key` and other secrets are excluded from routine backups and must be included in a separately encrypted secrets backup.
- Transactional email uses a durable outbox and CLI worker with bounded batches, retries and backoff. Production cron scheduling, SMTP delivery and backlog/failure alerting still need verification.
- DPO payment initialization is treated as uncertain after a transport timeout: the payment remains reserved as initiated, the order is not expired, and duplicate checkout attempts are blocked. Recovery verifies by the stable merchant CompanyRef when the provider token response was lost; callbacks can also attach the returned token using the matching CompanyRef. Pending/uncertain payments use the leased reconciliation worker and administrator re-check. Production cron scheduling, DPO sandbox verification and operational alerting must be configured and verified.
- Rate limits and sessions are stored locally (SQLite and files), which suits a single server.
- Completing a reimbursement records the decision; it does not move money through DPO Pay.
- DPO Pay, DPO, Groq, Zoom, Google OAuth and SMTP integrations have not been verified against the production accounts in this audit. Run provider-specific sandbox/connection tests before launch.
- Registration records versioned Terms acceptance and Privacy Notice acknowledgement. This is distinct from optional AI personalization/memory consent, which is controlled separately. Existing users created before this release do not have historical acceptance records; do not backfill consent that was never collected.
- The cookie notice reflects the current core application: an essential first-party session cookie and a user-selected theme preference. No first-party analytics, advertising pixels or session replay were found in the reviewed core assets. If optional tracking is added, a granular opt-in consent manager must be implemented before it loads.
- Privacy, terms and cookie content remains subject to legal completion. See `docs/LEGAL_RELEASE_CHECKLIST.md`; operator identity, retention periods, processing locations, provider contracts, children's policy, consumer disclosures and jurisdiction-specific legal review are release blockers.
