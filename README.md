# SmartStudyPro

A learning and commerce platform in plain PHP 8.2 with SQLite. No Composer packages and no framework.
Students take courses (in the app, live online, in person or hybrid), sit assessments, earn verifiable certificates, and buy digital or physical study resources. One administrator runs everything from an admin area with a page builder.

New student and initial administrator registrations remain outside the `users` table until their email verification link is confirmed. Verification tokens are hashed, single-use and expire; the initial batch installer does not silently pre-verify the administrator.\n\n## What is in the box

| Area | What it does |
| --- | --- |
| Public site | CMS-driven pages, course and product catalogues with search and filters, cart and checkout |
| Students | Dashboard, learning player with progress and bookmarks, assessments graded on the server, certificates with public verification, live sessions, library (read online or download), orders, notifications, weekly goal and streak, AI companion |
| Administrator | Courses, lessons, assessments, products and stock, orders and shipments, payments, reimbursements, sessions and attendance, students, page builder with drafts, publishing and revisions, media library, reports with CSV export, settings |
| Developer | Diagnostics page (health checks, redacted logs, support references), restricted by email allow-list |
| Payments | Demo gateway (development only) and DPO Pay, with server-side verification, idempotent processing and amount/currency checks |
| Authentication | Email verification and optional Google OpenID Connect sign-in (requires private OAuth credentials) |

## Requirements

PHP 8.2 or newer with `pdo_sqlite`, `mbstring`, `fileinfo`, `openssl` and `sodium` (Ed25519 certificate signing). Media optimization uses native browser codecs and requires no server-side media executable or third-party PHP package. Images are resized to a maximum 2560-pixel edge and compressed toward 1 MB; videos are scaled to a maximum 1280-pixel edge and re-encoded by the browser. Video compression takes approximately the video's playback duration and requires a browser with MediaRecorder and captureStream support. cURL, iconv and SimpleXML are not required for the core application: outbound HTTPS uses PHP streams, and DPO is available only when SimpleXML is installed.

## First installation

On Windows, double-click `setup.bat` from the project root. It is a native batch installer and requires no Python, pip, Composer or third-party installer. It detects PHP from `PATH`, `PHP_BIN` or common XAMPP locations; set `PHP_BIN` to the full `php.exe` path for a custom installation. It checks PHP 8.2+ and required extensions, creates `.env` from `.env.example` only when missing, generates and verifies an Ed25519 certificate-signing key pair, runs database migrations and base provisioning, securely prompts for the initial administrator name/email and a hidden, confirmed password, optionally loads sample courses and products, then launches the PHP development server and opens http://localhost:3000. Windows PowerShell is used only for masked password input; no separate PowerShell or Python installer file is required. With the example configuration's `MAIL_DRIVER=log`, the verification message is written under `storage/mail`; configure SMTP in `.env` for inbox delivery.

The script is for a fresh local installation and deliberately stops if the SmartStudyPro SQLite database already exists, so rerunning it cannot unexpectedly reset an existing administrator password. Keep `.env` private and never commit it.

## Quick start (manual / macOS / Linux)

```bash
cp .env.example .env
php tools/check-host.php
php tools/configure-certificate-keys.php --initial-install
php tools/provision.php                     # migrations + base pages and settings
read -r -s -p "Administrator password: " SSP_ADMIN_PASSWORD
printf '\n'
printf '%s\n' "$SSP_ADMIN_PASSWORD" | php tools/create-admin.php --email=you@example.com --name="Your Name" --password-stdin
RESULT=$?
unset SSP_ADMIN_PASSWORD
test "$RESULT" -eq 0
php tools/seed-demo.php                     # optional sample courses and products (refuses to run in production)
php -S localhost:3000 -t public public/router.php
```

Open http://localhost:3000 and sign in at /login after confirming the administrator's email-verification link. The password is read through stdin rather than a command-line argument.

For an existing deployment, run `php tools/provision.php` from the project root using the same PHP runtime as the website. This applies pending migrations and safely refreshes only untouched starter privacy/terms pages. It does not create or reset an administrator.

On XAMPP, point a virtual host (or the document root) at the `public/` folder, or use the root `.htaccess` which forwards to `public/`.

## Everyday commands

| Command | Purpose |
| --- | --- |
| `php tools/provision.php` | Apply pending migrations (with an automatic pre-migration backup) and seed base content |
| `php tools/migrate.php status` | Show applied and pending migrations |
| `php tools/create-admin.php --email=... --password-stdin` | Register the single administrator; email verification activates the account |
| `php tools/backup.php [--keep=14]` | Verified SQLite backup into `storage/backups` |
| `php tests/run.php [filter]` | Run the test suite |

## Configuration (.env)

| Key | Meaning |
| --- | --- |
| `APP_ENV` | `local`, `testing` or `production`. In production demo payments and debug output are forced off |
| `APP_URL` | Public URL, used in emails, canonical links and payment return URLs. Use https in production |
| `APP_CURRENCY` | Default currency, e.g. `UGX` |
| `DB_PATH`, `STORAGE_PATH` | SQLite file and the private storage folder (uploads, logs, sessions, mail outbox) |\n| `FFMPEG_BIN` | FFmpeg executable used to convert images to responsive-sized WebP and re-encode videos to optimized H.264/AAC MP4. Image optimization targets 1 MB; video size depends on duration and content. Only optimized image/video outputs are retained. |
| `TRUSTED_PROXY`, `TRUSTED_PROXY_IPS` | Honor forwarded client IP/scheme only when the connecting proxy matches an explicit IP/CIDR allowlist; leave disabled for direct access |
| `ADMIN_EMAIL`, `DEVELOPER_EMAILS` | `DEVELOPER_EMAILS` is a comma list of accounts allowed to open `/admin/diagnostics` |
| `MAIL_DRIVER` | `smtp` uses the native SMTP transport; `log` writes to `storage/mail` (local development/tests); `mail` uses PHP `mail()` |
| `DPO_*` | Provider credentials. A provider appears at checkout only if configured and it supports the order currency |
| `GROQ_API_KEY`, `GROQ_MODEL` | Enables the AI companion. Check the model name against Groq's current list |
| `AI_REQUESTS_PER_MINUTE` | Maximum AI requests per student in each 60-second window (default: 6) |
| `ZOOM_*`, `GOOGLE_*` | Optional: create meetings automatically. Pasting a link always works |

## Project layout

```
public/            web root: index.php, router.php, assets
app/Core           router, request/response, session, database, migrator, validator, errors, logger
app/Services       business logic (orders, payments, learning, assessments, CMS, media, AI ...)
app/Integrations   payment gateways, Groq, Zoom, Google Meet
app/Controllers    thin controllers (Admin/, Student/)
app/Middleware     session, CSRF, auth, admin, developer, throttle
resources/views    templates, layouts, CMS blocks
database/          SQL migrations and the base seeder
tools/             CLI: provision, migrate, create-admin, backup, seed-demo, key configuration
tests/             test harness and cases
storage/           private: database, uploads, logs, sessions, backups, mail, published-pages
docs/              deployment, security, testing, deviations
```

See `docs/` for deployment, security notes, test results and a list of deviations from the specification.
