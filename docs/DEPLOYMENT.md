# Deployment

## Shared hosting (cPanel) or any LAMP host

1. Create a domain or subdomain and, if the host allows it, set its document root to the `public/` folder. If it does not, upload the whole project to the web root: the root `.htaccess` blocks `app/`, `config/`, `database/`, `storage/` and friends and forwards everything else to `public/`.
2. Upload the project. Do not upload your local `.env` or `storage/database`.
3. Copy `.env.example` to `.env` and set at least:
   - `APP_ENV=production`, `APP_DEBUG=false`
   - `APP_URL=https://your-domain` (https is required for secure cookies and HSTS)
   - `MAIL_DRIVER=smtp`, `MAIL_FROM`, and `MAIL_FROM_NAME`
   - `MAIL_HOST`, `MAIL_PORT=587`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_ENCRYPTION=tls`, and `MAIL_TIMEOUT=20` (use port 465 with `MAIL_ENCRYPTION=ssl` when required by your provider)
   - Use SMTP credentials for a mailbox on your domain; keep the password only in the server-side `.env`, never in Git. Production defaults to SMTP when `MAIL_DRIVER` is omitted; local/test environments default to the log driver.
   - `DEVELOPER_EMAILS=you@example.com`
   - PayPal: set `PAYPAL_MODE=sandbox` for testing or `PAYPAL_MODE=live` for production, plus `PAYPAL_CLIENT_ID`, `PAYPAL_CLIENT_SECRET`, and `PAYPAL_WEBHOOK_ID`; configure the webhook URL shown below. The legacy value `PAYPAL_MODE=production` is also accepted as live mode.
   - DPO: set `DPO_COMPANY_TOKEN`, `DPO_SERVICE_TYPE`, and the currencies enabled for your merchant account; configure the pushPayments callback URL shown below.
   - payment provider credentials
   - Configure DPO Pay pushPayments callback URL as `https://your-domain/payments/webhook/dpo` in the merchant account
   - leave `DEMO_PAYMENTS_ALLOWED` unset or `false`
4. Make `storage/` writable by the web user (`chmod -R 750 storage`, owner = web user). This includes `database/`, `logs/`, `sessions/`, `uploads/`, `backups/`, `mail/` and `published-pages/`. `STORAGE_PATH` and `DB_PATH` must remain private; the application rejects public-web-root paths and unprotected project-root paths. The protected `storage/` directory has its own Apache deny rule.
5. Static asset URLs include each file's modification time as a cache version. Apache serves versioned CSS, JavaScript, images, fonts and icons with a one-year immutable browser cache when `mod_headers` is available; deploy changed assets with the updated file so the version changes automatically.
6. From SSH or the cPanel terminal, run:
   ```
   php tools/provision.php
   php tools/create-admin.php --email=you@example.com --name="Your Name"
   ```
   If you have no terminal, run the same files once through a temporary cron job, then remove it.
7. Open `/admin/diagnostics` (as a developer account) and confirm every health check is green.
8. Ensure `public/assets/published-pages/` (or its parent `public/assets/`) is writable so the visual builder can publish versioned CSS. The developer diagnostics page checks this and the private HTML artifact directory.
9. Add a daily cron job for backups: `php /path/to/tools/backup.php --keep=14`. Also copy `storage/uploads` off the server regularly; the backup tool covers the database only.
10. Add a cron job every 15 minutes for learning and live-session reminders: `php /path/to/tools/send-reminders.php`. The script is CLI-only and records dispatch keys to prevent duplicate reminders.

## Production checklist

- [ ] HTTPS works and `APP_URL` starts with `https://`
- [ ] `APP_ENV=production`, debug off (diagnostics shows both)
- [ ] The admin password is not the temporary one
- [ ] `.env` is not reachable in a browser (`/.env` must return 404)
- [ ] Privacy policy and terms reviewed by a qualified person and edited in Pages
- [ ] Payment provider is in live mode, return URL and webhook URL set in the provider dashboard
  - PayPal webhook: `https://your-domain/payments/webhook/paypal`, set `PAYPAL_WEBHOOK_ID`
  - Subscribe the PayPal app to `CHECKOUT.ORDER.APPROVED`, `CHECKOUT.PAYMENT-APPROVAL.REVERSED`, `PAYMENT.CAPTURE.PENDING`, `PAYMENT.CAPTURE.COMPLETED`, and `PAYMENT.CAPTURE.DENIED` events.
- [ ] A test purchase completed end to end with a small real amount, then reimbursed
- [ ] Backup cron running and a restore tried once (copy a backup over `storage/database/smartstudypro.sqlite`)
- [ ] Reminder cron running every 15 minutes; verify a test session reminder and weekly learning reminder
- [ ] SMTP reset email delivered to a real mailbox and the reset link successfully changes the password
- [ ] Contact email in Settings is monitored

## Updating

1. Take a backup (`php tools/backup.php`). The migration tool also makes one automatically.
2. Upload the new files (keep `.env` and `storage/`).
3. `php tools/provision.php`

## SQLite notes

SQLite handles a school-sized site comfortably. The app uses short transactions and a 5 second busy timeout. Set `DB_WAL=true` if your host's filesystem supports WAL (not network drives). If traffic outgrows SQLite, the data layer is isolated in `app/Core/Database.php`, but moving to MySQL would need the SQL reviewed (partial unique indexes and a few SQLite functions are used).
