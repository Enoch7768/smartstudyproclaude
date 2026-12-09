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
6. The installer writes a private production `.env`, creates the SQLite database, applies migrations, seeds the base site, creates or promotes the single administrator, generates the Ed25519 certificate signing key pair and creates a verified initial backup.
7. Sign in at `/login`.

The installer uses a private lock and resumable state file to prevent concurrent installs and allow recovery after an interrupted setup. It refuses to overwrite an existing installation. After success, `storage/.installed` permanently disables the installer.

## After installation

- Configure SMTP credentials in the private `.env` before relying on transactional email. The installer starts with PHP's `mail()` transport.
- Add PayPal and/or DPO credentials before accepting payments. Demo payments are disabled in production.
- Configure Groq, Google OAuth and meeting-provider credentials only if those features are needed.
- In cPanel Cron Jobs, schedule the PHP CLI command below daily. Use the PHP binary and absolute project path provided by your hosting company:

```sh
/usr/local/bin/php /home/ACCOUNT/path/to/smartstudypro/tools/backup.php
```

- Keep an encrypted offline copy of the private `.env`. It contains the certificate signing secret and is intentionally excluded from routine backups. Never commit it, upload it to a public directory or send it in a support ticket.
- Keep at least one off-site copy of important backups. A backup stored only on the same hosting account does not protect against account or disk loss.

## Existing installations

Existing deployments with a private `.env` or database are not eligible for first-time setup. Continue using the existing provisioning and migration tools for maintenance; do not delete the install marker to force a reinstall.