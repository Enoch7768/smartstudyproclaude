# SmartStudyPro installation

## Requirements

- PHP 8.2 or newer.
- PDO with the SQLite driver (`pdo_sqlite`).
- Sodium for Ed25519 certificate signing.
- Fileinfo for upload MIME inspection.
- mbstring for Unicode-safe text handling.
- OpenSSL for verified HTTPS and Google identity-token verification.
- Writable private storage outside the public web root.

cURL and iconv are not required. DPO payments additionally need SimpleXML. Outbound payment, AI and meeting-provider requests use PHP's HTTPS stream wrapper, so `allow_url_fopen` must be enabled when those integrations are used.

Run `php tools/check-host.php` from the project directory to check the CLI PHP environment. The PHP runtime used by the command line can differ from the one serving a hosted website.

## Windows first-run setup

1. Install PHP 8.2+ with `pdo_sqlite`, `sodium`, `fileinfo`, `openssl` and `mbstring`. The installer detects PHP from `PATH`, `PHP_BIN` or common XAMPP locations. For a custom installation, set `PHP_BIN` to the full path of `php.exe` before running setup.
2. Extract or clone the complete SmartStudyPro repository. No Python, pip, Composer or third-party installer is required. Windows PowerShell is used only for secure hidden password entry and is included with supported Windows versions.
3. Double-click `setup.bat` in the project root.
4. The batch installer preserves an existing `.env` or creates one from `.env.example`, checks PHP and required extensions, refuses to overwrite an existing database, and checks that port 3000 is free.
5. It generates and verifies a matching Ed25519 certificate-signing key pair, applies database migrations and provisions base pages/settings.
6. Enter the administrator's name and email in the secure prompt, then enter and confirm a password of at least 10 characters. Password input is masked and passed to PHP through standard input, never as a command-line argument or setup log entry.
7. The installer registers the administrator as pending and sends a one-time email-verification link. The account is not created until that link is confirmed. With the example configuration's `MAIL_DRIVER=log`, the message is written under `storage/mail`; configure SMTP in `.env` for inbox delivery. Choose whether to load optional sample courses and products; demo seeding refuses to run when `APP_ENV=production`.
8. The installer launches the PHP development server in a separate Command Prompt window and opens http://localhost:3000. Close that server window to stop the local site.

The batch file is deliberately a fresh-install workflow. If the database at the configured `DB_PATH` already exists, it stops before registering an administrator. It does not delete an existing database or overwrite an existing `.env` file. A complete existing signing-key pair is verified and preserved; an incomplete pair is regenerated only when the configured database does not already exist.

## Manual setup (macOS, Linux, or hosting)

Run these commands from the project root:

```bash
cp .env.example .env
php tools/check-host.php
php tools/configure-certificate-keys.php --initial-install
php tools/provision.php
read -r -s -p "Administrator password: " SSP_ADMIN_PASSWORD
printf '\n'
printf '%s\n' "$SSP_ADMIN_PASSWORD" | php tools/create-admin.php --email=you@example.com --name="Your Name" --password-stdin
RESULT=$?
unset SSP_ADMIN_PASSWORD
test "$RESULT" -eq 0
php tools/seed-demo.php
php -S localhost:3000 -t public public/router.php
```

The administrator registration command reads a password from standard input and sends an email-verification link. The account is created only after that link is confirmed. The demo seeding command is optional; omit it for a clean site. It refuses to run in production.

For a public deployment, edit the private `.env` before exposing the site. Set `APP_ENV=production`, `APP_DEBUG=false`, the real HTTPS `APP_URL`, production mail settings and the provider credentials you intend to use. Keep `.env` outside version control and restrict its filesystem permissions. Do not use the PHP development server for public production traffic; configure Apache or the hosting web server with the document root pointed at `public/`.

## Existing installations

For an existing deployment, upload the release files and run `php tools/provision.php` from the project root using the same PHP runtime as the website. This applies pending migrations and safely refreshes only untouched starter privacy/terms pages. Pages with later revisions or draft edits are preserved. It does not reset administrator credentials or recreate the database. Review the resulting policy pages in the CMS before publishing them; do not treat the starter legal copy as approved legal advice.

## After installation

- Configure SMTP credentials in the private `.env` before relying on transactional email. Verify sender-domain SPF, DKIM and DMARC records and test delivery.
- Configure DPO Pay credentials and verify sandbox callbacks before switching the DPO integration to live mode. Demo payments are disabled in production.
- Configure Groq, Google OAuth and meeting-provider credentials only if those features are needed.
- In cPanel Cron Jobs, schedule the PHP CLI command below daily. Use the PHP binary and absolute project path provided by your hosting company:

```sh
/usr/local/bin/php /home/ACCOUNT/path/to/smartstudypro/tools/backup.php
```

- Keep an encrypted offline copy of the private `.env`. It contains the certificate signing secret and is intentionally excluded from routine backups. Never commit it, upload it to a public directory or send it in a support ticket.
- Keep at least one off-site copy of important backups. A backup stored only on the same hosting account does not protect against account or disk loss.
- When the first user enrolls an authenticator app, SmartStudyPro creates `STORAGE_PATH/mfa.key` with owner-only permissions. Include this file in a separate encrypted secrets backup with `.env` and certificate-signing keys. It is excluded from routine application backups; losing it makes existing TOTP secrets unreadable. See `docs/MFA.md`.

The browser-based `/install` installer has been removed. First-run setup is performed by the native Windows batch installer or CLI tools; installation cannot be triggered by a public HTTP request.
