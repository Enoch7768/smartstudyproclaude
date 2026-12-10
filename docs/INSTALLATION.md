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

1. Install PHP 8.2+ and make sure `php` works in Command Prompt (`php -v`).
2. Install Python 3.10+ with Tkinter (the standard Windows Python installer includes it) and enable **Add Python to PATH**.
3. Extract or clone the complete SmartStudyPro repository.
4. Double-click `setup.bat` in the project root. It launches the native Python/Tkinter setup wizard; no pip packages or third-party GUI libraries are needed. The wizard uses the original SmartStudyPro logo, navy/orange brand colours and Outfit / Plus Jakarta Sans typography, with a Light/Dark appearance switch matching the website themes.
5. Enter the administrator's name and email, choose and confirm a password of at least 10 characters, and choose whether to load demo courses and products. The password is piped privately to the registration command; it is not included in the command line or setup log.
6. Click **Set up SmartStudyPro**. The wizard copies `.env.example` to `.env` only when `.env` does not already exist, checks PHP extensions, generates a matching Ed25519 certificate-signing key pair, and runs migrations and base page/settings provisioning.
7. The wizard stores a short-lived pending administrator registration and sends a one-time email-verification link. The administrator account is not created until that link is confirmed. Demo seeding refuses to run when `APP_ENV=production`.
8. The wizard starts the PHP development server. Use **Open website** to visit http://localhost:3000, and **Stop server** when finished.

The batch file is deliberately a fresh-install workflow. If `storage/database/smartstudypro.sqlite` already exists, it stops before registering an administrator. It does not delete databases, overwrite existing `.env` files or replace existing signing keys.

## Manual setup (macOS, Linux, or hosting)

Run these commands from the project root:

```bash
cp .env.example .env
php tools/check-host.php
php tools/configure-certificate-keys.php
php tools/provision.php
php tools/create-admin.php --email=you@example.com --name="Your Name" --password-stdin
php tools/seed-demo.php
php -S localhost:3000 -t public public/router.php
```

The administrator registration command requires a password on standard input and sends an email-verification link. The account is created only after that link is confirmed. The demo seeding command is optional; omit it for a clean site. It refuses to run in production. If no `--password` is supplied to `create-admin.php`, a temporary password is generated and printed once.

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

The browser-based `/install` installer has been removed. First-run setup is performed by the local desktop wizard or CLI tools; installation cannot be triggered by a public HTTP request.
