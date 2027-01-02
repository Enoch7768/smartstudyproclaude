# Deployment

## Shared hosting (cPanel) or any LAMP host

1. Create a domain or subdomain and, if the host allows it, set its document root to the `public/` folder. If it does not, upload the whole project to the web root: the root `.htaccess` blocks `app/`, `config/`, `database/`, `storage/` and friends and forwards everything else to `public/`.
2. Upload the project. Do not upload your local `.env` or `storage/database`.
3. Copy `.env.example` to `.env` and set at least:
   - `APP_ENV=production`, `APP_DEBUG=false`
   - `APP_URL=https://your-domain` (https is required for secure cookies and HSTS)
   - `MAIL_DRIVER=smtp`, `MAIL_FROM`, and `MAIL_FROM_NAME`
   - `MAIL_HOST`, `MAIL_PORT=587`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION=tls`, and `MAIL_TIMEOUT=20` (use port 465 with `MAIL_ENCRYPTION=ssl` when required by your provider)
   - Keep PHP `allow_url_fopen=On`; the native HTTPS client uses PHP streams for DPO, Groq, Google and Zoom provider requests. `php tools/check-host.php` treats this as a core integration requirement.
   - Use SMTP credentials for a mailbox on your domain; keep the password only in the server-side `.env`, never in Git. Production defaults to SMTP when `MAIL_DRIVER` is omitted; local/test environments default to the log driver.
   - `DEVELOPER_EMAILS=you@example.com`
   - Set `MEDIA_ENCRYPTION_ACTIVE_KEY_ID=media-v1` and `MEDIA_ENCRYPTION_KEYS` to a JSON object containing a base64-encoded, cryptographically random 32-byte key. Keep this secret in the host secret manager or private environment file; never commit it or place it in `storage/`.
   - DPO Pay: set `DPO_MODE=sandbox` for testing or `DPO_MODE=live` for production, plus `DPO_COMPANY_TOKEN` and `DPO_SERVICE_TYPE`; configure the pushPayments callback URL shown below.
   - Only when behind a reverse proxy, set `TRUSTED_PROXY=true` and list the proxy's actual IP addresses/CIDRs in `TRUSTED_PROXY_IPS`. Leave it disabled for direct access; forwarded headers are ignored without a matching proxy address.
   - payment provider credentials
   - Configure DPO Pay pushPayments callback URL as `https://your-domain/payments/webhook/dpo` in the merchant account
   - leave `DEMO_PAYMENTS_ALLOWED` unset or `false`
4. Keep `.env` private (`chmod 600 .env` where supported). Make `storage/` writable by the web user (directories `750`, files `640`; for example: `find storage -type d -exec chmod 750 {} +` and `find storage -type f -exec chmod 640 {} +`, with owner = web user). This includes `database/`, `logs/`, `sessions/`, `uploads/`, `backups/`, `mail/` and `published-pages/`. `STORAGE_PATH` and `DB_PATH` must remain private; the application rejects public-web-root paths and unprotected project-root paths. The protected `storage/` directory has its own Apache deny rule.
5. Static asset URLs include each file's modification time as a cache version. Apache serves versioned CSS, JavaScript, images, fonts and icons with a one-year immutable browser cache when `mod_headers` is available; deploy changed assets with the updated file so the version changes automatically.
6. For a fresh installation only, first run `php tools/configure-certificate-keys.php --initial-install` to create the initial Ed25519 signing keys in the private `.env`. Preserve the existing keypair on every upgrade; do not run the initial-key command to rotate production keys. Then run `php tools/provision.php`. Create the first administrator using a hidden password prompt (Bash/cPanel Terminal):
   ```bash
   read -r -s -p "Administrator password: " SSP_ADMIN_PASSWORD
   printf '\n'
   printf '%s\n' "$SSP_ADMIN_PASSWORD" | php tools/create-admin.php --email=you@example.com --name="Your Name" --password-stdin
   RESULT=$?
   unset SSP_ADMIN_PASSWORD
   test "$RESULT" -eq 0
   ```
   Use a password of at least 10 characters. The administrator remains pending until the verification email is confirmed. Do not put the password in command-line arguments, shell history, a cron entry or a public PHP file. If your hosting plan has no terminal, ask the host to run these CLI commands securely; do not expose the CLI scripts over HTTP.
7. Open `/admin/diagnostics` (as a developer account) and confirm every health check is green.
8. Ensure `public/assets/published-pages/` (or its parent `public/assets/`) is writable so the visual builder can publish versioned CSS. The developer diagnostics page checks this and the private HTML artifact directory.
9. Before accepting or migrating production media, follow `docs/MEDIA_ENCRYPTION.md`: configure and securely escrow the media key, take a verified backup, run the migration dry-run, then run `php tools/encrypt-media.php --confirm` and verify all records are encrypted. Do not rotate/remove old key IDs until every media object encrypted with them has been re-encrypted and a restore rehearsal succeeds.\n10. Add a daily cron job for complete backup sets: `php /path/to/tools/backup.php --keep=14`. Each private backup directory contains a consistent SQLite snapshot, `storage/uploads`, `storage/published-pages`, generated `public/assets/published-pages` CSS when present, a manifest and SHA-256 checksums. Verify a set with `php tools/backup.php --verify=/absolute/path/to/backup-set`. Copy completed backup directories to encrypted off-site storage; local retention alone is not disaster recovery.
10. Add a cron job every 15 minutes for learning and live-session reminders: `php /path/to/tools/send-reminders.php`. The script is CLI-only and records dispatch keys to prevent duplicate reminders.
11. Add a cron job every minute for transactional email delivery: `php /path/to/tools/send-outbox.php 25`. It claims a bounded batch, sends outside business transactions, retries temporary failures with backoff and records terminal failures. Monitor the outbox through developer diagnostics; do not expose this CLI script over HTTP.
12. Add a cron job every five minutes for stale DPO Pay payment reconciliation: `php /path/to/tools/reconcile-payments.php 25 5`. It checks up to 25 payments at least five minutes old, uses database-backed leases to prevent overlapping workers from verifying the same payment concurrently, and backs off pending/error results. Provider credentials and webhook configuration must be tested before enabling this job.

## Production checklist

- [ ] HTTPS works and `APP_URL` starts with `https://`
- [ ] `APP_ENV=production`, debug off (diagnostics shows both)
- [ ] The admin password is not the temporary one
- [ ] `.env` is not reachable in a browser (`/.env` must return 404)
- [ ] Privacy policy and terms reviewed by a qualified person and edited in Pages
- [ ] Payment provider is in live mode, return URL and webhook URL set in the provider dashboard
  - [ ] A test purchase completed end to end with a small real amount, then reimbursed
- [ ] Complete backup cron running; verify the manifest/checksums and copy backup sets to encrypted off-site storage
- [ ] Restore rehearsal completed with `php tools/restore.php --source=/path/to/backup-set --target=/private/restore-stage` on a target outside the application directory; inspect SQLite integrity and uploaded files before any live cutover
- [ ] Preserve `.env`, OAuth/payment/SMTP credentials, certificate-signing keys and `STORAGE_PATH/mfa.key` in a separate encrypted secrets backup; they are deliberately excluded from application backup sets
- [ ] Reminder cron running every 15 minutes; verify a test session reminder and weekly learning reminder
- [ ] Email outbox cron running every minute; verify a queued transactional email is sent and a failed attempt is retried
- [ ] Payment reconciliation cron running every five minutes; verify stale pending DPO Pay sandbox payments and confirm diagnostics show no stuck worker leases
- [ ] SMTP reset email delivered to a real mailbox and the reset link successfully changes the password
- [ ] Contact email in Settings is monitored

## Updating

1. Take a backup (`php tools/backup.php`). The migration tool also makes one automatically.
2. Upload the new files (keep `.env` and `storage/`).
3. `php tools/provision.php`

## SQLite notes

SQLite handles a school-sized site comfortably. The app uses short transactions and a 5 second busy timeout. Set `DB_WAL=true` if your host's filesystem supports WAL (not network drives). If traffic outgrows SQLite, the data layer is isolated in `app/Core/Database.php`, but moving to MySQL would need the SQL reviewed (partial unique indexes and a few SQLite functions are used).


## Google sign-in and email verification

Set `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET` from a Google Cloud OAuth 2.0 **Web application** credential. Add the exact authorized redirect URI `https://your-domain.com/auth/google/callback` (replace the host with the production `APP_URL`). The application uses the server-side authorization-code flow with PKCE (S256), one-time state and nonce values, and requests only `openid email profile`. Keep the client secret in the private server environment; never expose it in frontend code or commit it.

Google sign-in is shown on the login and registration pages only when both credentials are configured. The callback validates one-time state, the ID-token RS256 signature against Google's published signing certificates, issuer, audience, expiry, issue time, nonce, subject, and verified email. Gmail and Google Workspace identities can establish email ownership; other Google-verified email domains are asked to complete SmartStudyPro's own email verification. Existing accounts are linked only when Google is authoritative for the verified email. Otherwise, the user must sign in with the existing method first.

Email verification is required for password-created accounts and non-authoritative Google email domains. Links are single-use and expire after 24 hours. Configure production SMTP using `MAIL_DRIVER=smtp`, the host, port, username, password, encryption, and a verified `MAIL_FROM` sender. Authentication email messages use SmartStudyPro's navy-and-orange identity, logo, custom copy, responsive HTML, and a plain-text alternative.

After deploying, run the normal migration command (`php tools/migrate.php`) and verify the exact callback URL in Google Cloud Console. A Google OAuth consent screen may need to be published or the test account added while the project remains in testing.


## Account MFA and passkeys

MFA is available to every account role. Users can enroll a TOTP authenticator app, a platform passkey (biometric or device PIN) or an external FIDO2 security key from Account security. Passkey registration and use require the production `APP_URL` hostname over HTTPS; use the same canonical hostname for sign-in and enrollment.

The first TOTP enrollment creates `STORAGE_PATH/mfa.key` with owner-only permissions. This key encrypts TOTP secrets and is not part of the routine application backup set. Include it in a separately encrypted secrets backup with `.env` and certificate-signing keys. Do not delete or regenerate it on a live installation. If it is missing while TOTP secrets exist, restore the original key before users attempt authenticator sign-in. See `docs/MFA.md` for full details and acceptance checks.

## Backup and restore details

`tools/backup.php` creates a directory backup set rather than a single SQLite file. It uses SQLite `VACUUM INTO`, checks database integrity and foreign keys, copies private uploads and private published-page artifacts, verifies that every media row in the database snapshot has its corresponding uploaded file, and writes a manifest with sizes and SHA-256 checksums. The set is finalized only after verification. Retention removes older completed backup-set directories; it does not prune partial workspaces.

`tools/restore.php` verifies the manifest, inventory, checksums and SQLite integrity before staging a copy into a new directory outside the application directory. It never overwrites the live database or storage. The restore target's parent directory must already exist and be writable; the target itself must be new and outside the application directory. Review the staged database and files, then perform a controlled maintenance-window cutover: preserve the current live state, copy the staged uploads/private artifacts to the configured `STORAGE_PATH`, copy staged `public-assets/published-pages` to `public/assets/published-pages` with web-readable directory/file permissions (typically 0755/0644), and install the staged database at the configured `DB_PATH`. If `DB_PATH` is custom, use that configured path rather than assuming the default. The restore set does not contain `.env`, provider credentials, certificate-signing keys, logs, sessions, mail logs or general public assets. It does include generated builder CSS from `public/assets/published-pages`. Keep secrets in a separate encrypted backup and redeploy the remaining public assets from the verified application release.
