# SMTP email delivery

SmartStudyPro includes a native PHP SMTP transport. It requires no Composer package or external mail library.

## Configure the server

Set these values in the private server-side `.env` file:

```dotenv
APP_ENV=production
APP_URL=https://your-domain.example
MAIL_DRIVER=smtp
MAIL_FROM=no-reply@your-domain.example
MAIL_FROM_NAME=SmartStudyPro
MAIL_HOST=mail.your-domain.example
MAIL_PORT=587
MAIL_USERNAME=no-reply@your-domain.example
MAIL_PASSWORD=replace-with-mailbox-password
MAIL_ENCRYPTION=tls
MAIL_TIMEOUT=20
```

Use the SMTP hostname, port, username and encryption mode supplied by your hosting or email provider. Common configurations are port 587 with STARTTLS (`tls`) or port 465 with implicit TLS (`ssl`). Port 25 without encryption is not recommended. The `none` mode exists only for controlled private mail relays.

The SMTP username and password must either both be set or both be empty. Never commit real credentials to Git or expose them in frontend code.

## How password reset works

1. A user submits their email address on `/forgot-password`.
2. SmartStudyPro creates a cryptographically random 256-bit reset token and stores only its SHA-256 hash.
3. The mailer connects to the configured SMTP server, negotiates TLS when configured, authenticates, and sends the reset link.
4. The link expires after 60 minutes and is invalidated after use.
5. If delivery fails, the just-created token is invalidated and the failure is recorded in the application log. The public response remains generic to avoid disclosing whether an account exists.

Email verification uses the same configured mail transport.

## Verify delivery

After deploying the configuration:

1. Submit a password reset for an existing active account.
2. Confirm the message arrives from the configured sender.
3. Open the link and set a new password.
4. Sign in with the new password and confirm the old password no longer works.
5. Check the application logs if delivery fails. The SMTP password is not included in delivery error logs.

The `log` driver is retained for local development and automated tests. Production defaults to SMTP if `MAIL_DRIVER` is omitted, but a value explicitly set in `.env` takes precedence.
