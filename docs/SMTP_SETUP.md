# SMTP2GO email delivery

SmartStudyPro includes a native PHP SMTP transport. It requires no Composer package or external mail library. SMTP2GO is the configured provider.

## 1. Prepare SMTP2GO

1. Sign in to your SMTP2GO account.
2. Open **Sending → Verified Senders** and verify the domain you will send from. Domain verification is recommended; follow SMTP2GO's SPF/DKIM DNS instructions. A single sender address can be verified if you are not ready to verify the whole domain.
3. Open **Sending → SMTP Users** and create an SMTP user. Use the generated SMTP username and password, not your SMTP2GO website login unless SMTP2GO explicitly shows those as the SMTP credentials.
4. Keep the SMTP credentials private. Do not put them in Git, source code, frontend JavaScript, or chat messages.

SMTP2GO requires a verified sender and SMTP authentication for normal SMTP sending. See the official [SMTP settings](https://support.smtp2go.com/hc/en-gb/articles/223087627-SMTP-Settings) and [SMTP relay guide](https://developers.smtp2go.com/docs/smtp-relay).

## 2. Configure SmartStudyPro

Set these values in the private server-side `.env` file. Replace the sender address with an address at your verified domain and supply the SMTP username/password created in SMTP2GO.

```dotenv
APP_ENV=production
APP_URL=https://your-domain.example
MAIL_DRIVER=smtp
MAIL_FROM=no-reply@your-domain.example
MAIL_FROM_NAME=SmartStudyPro
MAIL_HOST=mail.smtp2go.com
MAIL_PORT=2525
MAIL_USERNAME=your-smtp2go-smtp-username
MAIL_PASSWORD=your-smtp2go-smtp-password
MAIL_ENCRYPTION=tls
MAIL_TIMEOUT=20
```

SMTP2GO's recommended server is `mail.smtp2go.com`. Port **2525 with STARTTLS** is the default recommended configuration. If your host blocks that port, try port **587** with `MAIL_ENCRYPTION=tls`. SMTP2GO also supports TLS on ports 25, 80 and 8025, and implicit SSL on ports 465, 8465 and 443. For implicit SSL use `MAIL_ENCRYPTION=ssl` with a supported SSL port. See SMTP2GO's [TLS/STARTTLS and SSL guidance](https://support.smtp2go.com/hc/en-gb/articles/223087527-TLS-STARTTLS-and-SSL-Secure-Connections).

The SMTP username and password must either both be set or both be empty. Never commit real credentials to Git or expose them in frontend code. Keep the `.env` file outside public web access and restrict its filesystem permissions.

## 3. How password reset works

1. A user submits their email address on `/forgot-password`.
2. SmartStudyPro creates a cryptographically random 256-bit reset token and stores only its SHA-256 hash.
3. Authentication emails use the configured mail transport. Transactional lifecycle emails are persisted to the notification outbox and sent by the CLI worker after the business transaction commits.
4. The link expires after 60 minutes and is invalidated after use.
5. If delivery fails, the just-created token is invalidated and the failure is recorded in the application log. The public response remains generic to avoid disclosing whether an account exists.

Email verification uses the same configured mail transport.

## 4. Verify delivery

After deploying the configuration:

1. Submit a password reset for an existing active account.
2. Confirm the message arrives from the verified sender address.
3. Open the link and set a new password.
4. Sign in with the new password and confirm the old password no longer works.
5. Check **Reports → Activity** in SMTP2GO and the SmartStudyPro application logs if delivery fails. SMTP authentication failures commonly indicate a typo in the SMTP username/password; sender rejection usually means the From address/domain has not been verified.

The `log` driver is retained for local development and automated tests. Production defaults to SMTP if `MAIL_DRIVER` is omitted, but a value explicitly set in `.env` takes precedence. The example environment keeps `MAIL_DRIVER=log` so local development does not attempt to contact SMTP2GO.


## 5. Transactional notification delivery

Payment and fulfillment emails are queued in the same SQLite transaction as the corresponding business change. They are not sent while a payment transaction is open. Configure a cron job to run `php /path/to/tools/send-outbox.php 25` every minute. The worker claims messages with a five-minute lease, sends outside the claim transaction, retries temporary failures after 1, 5, 15, 60 and 360 minutes, and marks a message failed after five unsuccessful attempts. Expired worker leases are recovered. Delivery is at-least-once: if a process crashes after the SMTP server accepts a message but before the database records success, a retry can send it again. Stable business-event keys prevent duplicate queue records but cannot make SMTP delivery exactly-once. Authentication flows that require an immediate result continue to use the synchronous transport and retain their existing failure behavior.
