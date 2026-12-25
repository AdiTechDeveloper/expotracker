# ExpoTrack

**Track | Engage | Convert.** Lead capture for exhibitions.

A Super Admin creates **events** and **exhibitors**, then adds exhibitors to events with a stall number and hall. Each exhibitor then captures visitor leads on their phone at the stall:

- Scan a visiting card (OCR fills the form) or type the details by hand.
- Record or attach voice notes.
- Get a warning when the visitor is a duplicate.
- Save the lead. The visitor then automatically receives a **WhatsApp thank-you message**.

**New here? Start with [TESTING-GUIDE.md](TESTING-GUIDE.md)**, an English step-by-step walkthrough of the whole flow, with example data.

Built with Laravel 12, Blade, Tailwind CSS 4, Alpine.js (CSP build) and Vite. There is no SPA.

---

## Contents

1. [Requirements](#requirements)
2. [Local setup](#local-setup)
3. [Environment variables](#environment-variables)
   - [Password reset emails (Hostinger)](#password-reset-emails-hostinger)
4. [Queue worker and scheduler](#queue-worker-and-scheduler)
5. [WhatsApp setup](#whatsapp-setup)
6. [Visiting card OCR setup](#visiting-card-ocr-setup)
7. [Using the app](#using-the-app)
8. [Old leads from the previous lead form](#old-leads-from-the-previous-lead-form)
9. [Security notes](#security-notes)
10. [Production checklist](#production-checklist)
11. [Tests](#tests)

---

## Requirements

- PHP 8.2+ with `pdo_mysql`, `mbstring`, `gd`, `fileinfo`, `zip`, `exif` (recommended) and `sodium`.
- MySQL 8 / MariaDB 10.6+. SQLite also works for local development and is used by the tests.
- Composer 2, Node.js 20+ and npm (to build the CSS and JS).
- **HTTPS in production.** Browsers allow the camera (card scan) and microphone (voice notes) only on HTTPS or `localhost`.

## Local setup

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate

# Edit .env: DB_*, SUPER_ADMIN_EMAIL, SUPER_ADMIN_PASSWORD, WHATSAPP_*, GEMINI_API_KEY

php artisan migrate --seed        # add SEED_DEMO_DATA=true to .env for demo data
npm run dev                       # or: npm run build
php artisan serve
php artisan queue:work            # in a second terminal (WhatsApp + large exports)
```

Log in at `http://localhost:8000/login` with `SUPER_ADMIN_EMAIL` (or `SUPER_ADMIN_USERNAME`) and `SUPER_ADMIN_PASSWORD`. Two-factor authentication is optional: turn it on (recommended) under **Security & password** with an authenticator app.

With `SEED_DEMO_DATA=true` (local only), `php artisan db:seed` also creates a demo exhibitor at a demo event, with sample leads:

- Username: `demo.exhibitor`
- Password: `Demo@12345` (you will be asked to change it)

Demo data is **never** created in production.

### First install on a server

```bash
php artisan expotrack:install
```

This runs the migrations and creates:

- the super admin, from `SUPER_ADMIN_*`;
- the default enquiry categories;
- the default WhatsApp account and template, from `WHATSAPP_*`.

It is safe to run again: existing records are never overwritten.

## Environment variables

`.env.example` lists every key with a comment. The important ones:

| Key | Purpose |
|---|---|
| `APP_TIMEZONE` | Default `Asia/Kolkata`. All dates are shown in this timezone. |
| `SUPER_ADMIN_NAME/USERNAME/EMAIL/PASSWORD` | The first super admin. Never hard-coded. Remove the password from `.env` after the first login. |
| `REQUIRE_ADMIN_2FA` | `false` (default): each super admin can turn TOTP 2FA on or off on the **Security** page. `true` makes it mandatory. |
| `SESSION_ENCRYPT`, `SESSION_SECURE_COOKIE` | Set both to `true` in production. |
| `SESSION_IDLE_TIMEOUT` | Logout after this many idle minutes (default 30). |
| `DEFAULT_PHONE_REGION` | `IN`: numbers without a country code get +91. Numbers are stored in E.164 format. |
| `OCR_DRIVER`, `GEMINI_API_KEY`, `GOOGLE_VISION_API_KEY`, `TESSERACT_PATH` | Visiting card OCR (see below). |
| `VOICE_NOTE_MAX_SECONDS`, `VOICE_NOTE_MAX_KB` | Defaults. Admins can change them in **Settings**. |
| `EXPORT_QUEUE_THRESHOLD` | Exports with more rows than this are prepared on the queue. |
| `WHATSAPP_*` | Used **once** to create the default WhatsApp account (see below). |

Admins can change the following at runtime in **Admin → Settings**, without editing `.env`:

- OCR engine
- Voice note limits
- Duplicate-check fields
- WhatsApp on/off switch
- Export threshold

### Password reset emails (Hostinger)

Local development defaults to `MAIL_MAILER=log`, which writes reset emails to the log instead of sending them. To send real reset links, add these settings to the private `.env` file in the application root on the Hostinger server:

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=smtp.hostinger.com
MAIL_PORT=465
MAIL_USERNAME=reset@your-domain.com
MAIL_PASSWORD=your-mailbox-password
MAIL_FROM_ADDRESS=reset@your-domain.com
MAIL_FROM_NAME="${APP_NAME}"
```

Replace the example address with the full Hostinger mailbox address and use that mailbox's password (not the Hostinger account password). Keep `MAIL_FROM_ADDRESS` the same as the authenticated mailbox. If port 465 is unavailable, use `MAIL_SCHEME=smtp` and `MAIL_PORT=587`. Set `APP_URL` to the public HTTPS address of the application so reset links use the correct domain.

After changing `.env`, refresh Laravel's cached configuration from the application root:

```bash
php artisan config:clear
php artisan config:cache
```

The person requesting a reset must have that email address saved on their ExpoTrack account. Never commit `.env` or share the mailbox password.

## Queue worker and scheduler

WhatsApp messages and large exports run as **queued jobs**, with `QUEUE_CONNECTION=database`. A lead is always saved first. Its WhatsApp message is sent after the database commit, and is retried 3 times (after 1, 5 and 15 minutes).

**VPS / Supervisor:**

```ini
[program:expotrack-worker]
command=php /path/to/expotrack/artisan queue:work --tries=3 --max-time=3600
autostart=true
autorestart=true
user=www-data
```

**cPanel (no long-running processes).** Add a cron job that runs every minute:

```
* * * * * cd /home/USER/expotrack && php artisan queue:work --stop-when-empty --max-time=55 >> /dev/null 2>&1
```

> If you use `QUEUE_CONNECTION=sync`, messages are sent during the request. A temporary WhatsApp error is then not retried automatically: it is marked **failed**, and an admin can press **Retry** in the message log.

## WhatsApp setup

Every saved lead creates a row in the **WhatsApp message log** (Admin → WhatsApp → Message log). It shows one of these statuses: queued, sent, delivered, read, failed, or skipped. A skipped message also shows the reason, for example "exhibitor disabled" or "no template".

### Accounts and templates

- **Default account**: used for every exhibitor in "default" mode. `expotrack:install` creates it from `WHATSAPP_*`. After that, manage it in **Admin → WhatsApp → Accounts**.
- **Templates**: enter the template name **exactly** as approved in WhatsApp Manager, plus its language code. Map each placeholder (`{{1}}`, `{{2}}`, …) to a field, such as:
  - visitor name
  - visitor company
  - exhibitor company
  - event name
  - stall number

  The page shows a live preview.
- **Per exhibitor** (Exhibitor → WhatsApp):
  - `Default account`
  - `Own (custom) account`: the exhibitor's own WhatsApp Business API number and token
  - `Disabled`

  You can also pick a template override.
- Tokens and secrets are **encrypted** in the database and only ever shown masked (`••••1a2b`). If you leave a secret blank when editing, the stored value is kept.
- **Test connection** and **Send test message** are on each account's page.

### Mart2Meta

Set these keys in `.env`:

```
WHATSAPP_DRIVER=mart2meta
WHATSAPP_API_URL=https://<your-panel>/api/<UID>/contact/send-template
WHATSAPP_TOKEN=<API token>
WHATSAPP_PHONE_ID=<from_phone_number_id>
WHATSAPP_TEMPLATE=stall_thank_you
WHATSAPP_TEMPLATE_LANG=en
WHATSAPP_TEMPLATE_PARAMS=name,brand
```

Mart2Meta does not send delivery or read updates to ExpoTrack. A message therefore stays at **sent** once Mart2Meta accepts it. A "200 OK" response that contains an error (for example an invalid template) is detected and marked **failed**.

### Meta WhatsApp Cloud API

1. Create the account with provider **Meta WhatsApp Cloud API**. Fill in the phone number ID, a permanent access token, the **App secret**, and a random **verify token** (16+ characters).
2. In Meta App → WhatsApp → Configuration:
   - Set the **Callback URL** shown on the account page: `https://your-domain/webhooks/whatsapp/{account-uuid}`.
   - Enter the same verify token.
   - Subscribe to `messages`.
3. Delivered and read statuses then update automatically. Every webhook is checked against `X-Hub-Signature-256` (HMAC with the App secret). Unsigned or wrongly signed calls get `403`. Updates never move a status backwards.

## Visiting card OCR setup

Choose the engine in **Admin → Settings** (the default comes from `OCR_DRIVER`):

| Engine | Setup | Notes |
|---|---|---|
| **Gemini** (recommended) | `GEMINI_API_KEY` from Google AI Studio | Reads the card and returns structured fields. Best with Indian cards. |
| Google Cloud Vision | `GOOGLE_VISION_API_KEY` (Vision API enabled) | Text detection plus the built-in parser. |
| Tesseract | Install `tesseract-ocr`, then set `TESSERACT_PATH` | Free and local. Lower accuracy. |
| Off | none | Saves the photo only; the exhibitor types the details. |

Card photos are resized to at most 1600 px and stored on the private disk. OCR failure never blocks saving: the exhibitor can always type the details.

## Using the app

**Super admin** (`/admin`):

1. **Events**: create an event with a short code (used in reference numbers like `EXP-BIE26-000123`).
2. **Exhibitors**: create the company, then **Generate login**. The username and a temporary password are shown **once**. The exhibitor must change the password at first login.
3. Add the exhibitor to an event with a stall number and hall.
4. Configure **WhatsApp** and the **enquiry categories**.
5. Use the **Dashboard**, **Reports** and **Leads** pages, and **Export Excel**.

**Exhibitor** (mobile-first, `/exhibitor`):

1. Pick the event at the top. Only that exhibitor's events are listed.
2. **New lead**: the form has **Name**, **Company name**, **Mobile no.** and **Comment**, plus voice recording. Only company name and mobile are required. A card scan (camera) can fill the fields. A duplicate warning appears before saving if the visitor already exists.
3. **My leads**: search, follow-ups, notes, and **Export Excel** if the admin allowed it.

## Old leads from the previous lead form

The previous app's `leads` table is kept as **`legacy_leads`**. Nothing is deleted. To copy those leads into an event and exhibitor (participation), run:

```bash
php artisan expotrack:import-legacy-leads {participation_id} --dry-run   # preview
php artisan expotrack:import-legacy-leads {participation_id}
```

## Security notes

- Exhibitors can only ever see their **own** data:
  - leads, voice notes, card images, WhatsApp messages and exports
  - enforced by policies **and** a global query scope
  - another exhibitor's IDs return 404/403
- All uploaded files and exports are on the **private disk** (`storage/app/private`), served only through authorised routes.
- Login:
  - username or email
  - progressive lockout (1/5/15/60 minutes)
  - rate limits
  - optional TOTP 2FA (can be made mandatory with `REQUIRE_ADMIN_2FA=true`)
  - idle timeout
  - password confirmation before sensitive actions (deleting, credentials, WhatsApp accounts, settings, bulk export)
- Security headers include a strict CSP with nonces and no `unsafe-eval` (this is why the Alpine CSP build is used).
- Excel exports write every cell as text and neutralise formula injection (`= + - @`).
- The activity log (Admin → Activity log) records logins, failures, lockouts, changes, credential generation and exports. Passwords and tokens are never logged.

## Production checklist

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://…`, and a unique `APP_KEY` (**keep a backup**: it encrypts the WhatsApp tokens).
- [ ] HTTPS enabled. `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`.
- [ ] MySQL credentials set. `php artisan expotrack:install` has been run.
- [ ] `SUPER_ADMIN_*` set. After the first login, remove `SUPER_ADMIN_PASSWORD` from `.env`.
- [ ] Queue worker or cron is running (see above). Check that `jobs` and `failed_jobs` stay small.
- [ ] WhatsApp default account tested: **Test connection**, then **Send test message**.
- [ ] OCR engine key set and a card scan tested on a phone.
- [ ] `storage/` and `bootstrap/cache/` are writable, and `storage/app/private` is **not** web-accessible.
- [ ] `php artisan config:cache route:cache view:cache` after each deploy (the GitHub workflow does this).
- [ ] Regular database **and** `storage/app/private` backups.

## Tests

```bash
php artisan test
```

The suite uses in-memory SQLite and a sync queue. All WhatsApp and OCR HTTP calls are faked. It covers:

- authentication, lockout and 2FA
- data isolation between exhibitors
- lead registration and duplicates
- card scanning and voice notes
- WhatsApp sending, resolver, webhook signature and retries
- exports (formula safety, scoping), dashboards, settings and admin users
