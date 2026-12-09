# SmartStudyPro

A learning and commerce platform in plain PHP 8.2 with SQLite. No Composer packages and no framework.
Students take courses (in the app, live online, in person or hybrid), sit assessments, earn verifiable certificates, and buy digital or physical study resources. One administrator runs everything from an admin area with a page builder.

## What is in the box

| Area | What it does |
| --- | --- |
| Public site | CMS-driven pages, course and product catalogues with search and filters, cart and checkout |
| Students | Dashboard, learning player with progress and bookmarks, assessments graded on the server, certificates with public verification, live sessions, library (read online or download), orders, notifications, weekly goal and streak, AI companion |
| Administrator | Courses, lessons, assessments, products and stock, orders and shipments, payments, reimbursements, sessions and attendance, students, page builder with drafts, publishing and revisions, media library, reports with CSV export, settings |
| Developer | Diagnostics page (health checks, redacted logs, support references), restricted by email allow-list |
| Payments | Demo gateway (development only), PayPal (REST v2) and DPO Pay, with server-side verification, idempotent processing and amount/currency checks |
| Authentication | Email verification and optional Google OpenID Connect sign-in (requires private OAuth credentials) |

## Requirements

PHP 8.2 or newer with `pdo_sqlite`, `mbstring`, `fileinfo`, `openssl` and `sodium` (Ed25519 certificate signing). cURL, iconv and SimpleXML are not required for the core application: outbound HTTPS uses PHP streams, and DPO is available only when SimpleXML is installed.

## First installation

Upload the project to hosting with PHP 8.2+ and point the site at `public/` (or use the supplied root `.htaccess`). Visit `/install` to check hosting support, create the private SQLite database, seed the initial site, create the single administrator, generate Ed25519 certificate keys and create a verified first backup. The installer locks after success. Keep an encrypted offline copy of the private `.env` file; routine backups deliberately exclude signing secrets. Configure SMTP and payment credentials before relying on production email or accepting payments. See [the complete installation guide](docs/INSTALLATION.md) for the one-time setup key, recovery and scheduled backups.

## Quick start (local)

```bash
cp .env.example .env
php tools/provision.php                     # migrations + base pages and settings
php tools/create-admin.php --email=you@example.com --name="Your Name"
php tools/seed-demo.php                     # optional sample courses and products (refuses to run in production)
php -S localhost:3000 -t public public/router.php
```

Open http://localhost:3000 and sign in at /login. If you omit `--password`, a temporary one is printed once.

On XAMPP, point a virtual host (or the document root) at the `public/` folder, or use the root `.htaccess` which forwards to `public/`.

## Everyday commands

| Command | Purpose |
| --- | --- |
| `php tools/provision.php` | Apply pending migrations (with an automatic pre-migration backup) and seed base content |
| `php tools/migrate.php status` | Show applied and pending migrations |
| `php tools/create-admin.php ...` | Create or promote the single administrator |
| `php tools/backup.php [--keep=14]` | Verified SQLite backup into `storage/backups` |
| `php tests/run.php [filter]` | Run the test suite |

## Configuration (.env)

| Key | Meaning |
| --- | --- |
| `APP_ENV` | `local`, `testing` or `production`. In production demo payments and debug output are forced off |
| `APP_URL` | Public URL, used in emails, canonical links and payment return URLs. Use https in production |
| `APP_CURRENCY` | Default currency, e.g. `UGX` |
| `DB_PATH`, `STORAGE_PATH` | SQLite file and the private storage folder (uploads, logs, sessions, mail outbox) |
| `ADMIN_EMAIL`, `DEVELOPER_EMAILS` | `DEVELOPER_EMAILS` is a comma list of accounts allowed to open `/admin/diagnostics` |
| `MAIL_DRIVER` | `smtp` uses the native SMTP transport; `log` writes to `storage/mail` (local development/tests); `mail` uses PHP `mail()` |
| `PAYPAL_*`, `DPO_*` | Provider credentials. A provider appears at checkout only if configured and it supports the order currency |
| `GROQ_API_KEY`, `GROQ_MODEL` | Enables the AI companion. Check the model name against Groq's current list |
| `AI_DAILY_TOKEN_LIMIT`, `AI_REQUESTS_PER_MINUTE` | Per-student limits (the daily limit can also be changed in Settings) |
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
tools/             CLI: provision, migrate, create-admin, backup, seed-demo
tests/             test harness and cases
storage/           private: database, uploads, logs, sessions, backups, mail, published-pages
docs/              deployment, security, testing, deviations
```

See `docs/` for deployment, security notes, test results and a list of deviations from the specification.
