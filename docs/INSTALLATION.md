# SmartStudyPro first installation

## Hosting requirements

- PHP 8.2 or newer.
- PDO with the SQLite driver (`pdo_sqlite`).
- Sodium for Ed25519 certificate signing.
- Fileinfo for upload MIME inspection.
- mbstring for Unicode-safe text handling.
- OpenSSL for verified HTTPS and Google identity-token verification.
- Writable private storage outside the public web root.

cURL and iconv are not required. DPO payments additionally need SimpleXML. Outbound payment, AI and meeting-provider requests use PHP's HTTPS stream wrapper, so `allow_url_fopen` must be enabled when those integrations are used.

Run `php tools/check-host.php` from the project directory to check the CLI PHP environment. The web installer separately checks the PHP environment serving the website; on shared hosting, those PHP environments can differ.

## Install

1. Upload the complete project. Prefer setting the domain document root to the project's `public/` directory. If your host requires the project root as document root, retain the supplied root `.htaccess`.
2. Confirm the private `storage/` directory is writable by PHP and is not inside the public web root.
3. Visit `https://your-domain.example/install`.
4. On the first visit, the installer creates a random one-time key at `storage/.install-key`. In cPanel File Manager, enable **Show Hidden Files**, open that file and paste its contents into the installer. The file is outside the public web root and is deleted after successful setup.
5. Enter the public HTTPS URL, time zone, administrator name, email and a password of at least 12 characters.
6. Review the complete `KEY=value` environment configuration shown in the installer. Enter SMTP, DPO Pay, Groq, Google OAuth and Zoom credentials for the integrations you intend to enable. Leave unused provider secrets blank. The installer accepts only the documented environment keys, rejects duplicate/unknown keys and invalid values, and forces production mode, debug off, the application identity, private database/storage paths and administrator email.
7. Submit setup over HTTPS. The installer writes the normalized configuration only to the project-root private `.env` file with owner-only permissions (`0600`). Environment secrets are not inserted into SQLite, logs or browser storage, and are not echoed back after submission. The installer generates Ed25519 certificate signing keys when no complete key set is supplied.
8. The installer creates the SQLite database, applies migrations, seeds the existing SmartStudyPro site, creates or promotes the single administrator and creates a verified initial backup.
9. Sign in at `/login`.

The installer requires HTTPS for remote setup, uses a random 256-bit one-time setup key, CSRF protection, a private lock and resumable state file to prevent concurrent installs and allow recovery after an interrupted setup. Environment configuration is allowlisted and validated before it is written. A completed installation is recorded in `storage/.installed`. Visiting `/install` on a complete installation opens a protected repair/provisioning flow: it creates a new one-time key in private `storage/.install-key`, requires that key, applies pending migrations, runs the idempotent base seeder and creates a verified backup. Repair mode never rewrites `.env`, changes the administrator password or replaces the existing administrator. The key is deleted after success. Keep the marker, environment file and database together; a marker without its required configuration/database remains locked for manual recovery.

## After installation

- If SMTP credentials were left blank during setup, add them to the private `.env` before relying on transactional email. Verify sender-domain SPF, DKIM and DMARC records and test delivery.
- Configure DPO Pay credentials and verify sandbox callbacks before switching the DPO integration to live mode. Demo payments are disabled in production.
- Configure Groq, Google OAuth and meeting-provider credentials only if those features are needed.
- In cPanel Cron Jobs, schedule the PHP CLI command below daily. Use the PHP binary and absolute project path provided by your hosting company:

```sh
/usr/local/bin/php /home/ACCOUNT/path/to/smartstudypro/tools/backup.php
```

- Keep an encrypted offline copy of the private `.env`. It contains the certificate signing secret and is intentionally excluded from routine backups. Never commit it, upload it to a public directory or send it in a support ticket.
- Keep at least one off-site copy of important backups. A backup stored only on the same hosting account does not protect against account or disk loss.
- When the first user enrolls an authenticator app, SmartStudyPro creates `STORAGE_PATH/mfa.key` with owner-only permissions. Include this file in a separate encrypted secrets backup with `.env` and certificate-signing keys. It is excluded from routine application backups; losing it makes existing TOTP secrets unreadable. See `docs/MFA.md`.

## Existing installations

Existing deployments with a valid private `.env`, database and install marker can use the protected `/install` repair flow described above. You can also run `php tools/provision.php` from the project root for command-line provisioning. Do not delete the install marker to force a reinstall.

For an existing deployment, upload the release files and run `php tools/provision.php` from the project root using the same PHP runtime as the website. This applies pending migrations and safely refreshes only untouched starter privacy/terms pages. Pages with later revisions or draft edits are preserved. Review the resulting policy pages in the CMS before publishing them; do not treat the starter legal copy as approved legal advice.