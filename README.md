# SoleXpro — church server

The website, the church console and the API behind **SoleXpro** (presentation software) and
the **Connect** app (departments: choir, ushers, pastors).

| Address | What |
|---|---|
| `/` | **The SoleXpro website**: home, pricing, downloads, buying (Paystack), customers' accounts (`/login`, `/register`, `/account`) |
| `/console` | **The church console**: people, roles, programmes, settings, and **SoleXpro Sales** |
| `/api/prox/...` | SoleXpro and Connect (church accounts, roles, Connect, AI) |
| `/api/v1/...` | SoleXpro licences (trial, activate, check in), updates, the content library, crash reports |

Website customers and church staff are separate accounts: a customer can never open the console. Built for THE EXPRESSION CHURCH by Qudroid Systems,
in loving memory of Pastor Soledayo Ilemobayo.

Laravel 12 · Spatie Permission (roles and permissions) · Sanctum (sign-in tokens for the apps) ·
Velzon theme with the portal's CB UI and Apple style.

## What it does

| Church console (`/console`) | For |
|---|---|
| **People** | Accounts: add, edit, switch off, set a new password, delete. Give roles. |
| **Roles** | Any name ("Projection Team", "Choir Lead"), a colour, and ticked permissions. |
| **Permissions** | What roles can be allowed to do, and which roles have each. |
| **Programmes** | Sunday Service, Youth Service… A role can be given for one programme only. |
| **Church Settings** | Name and logo. |
| **SoleXpro Sales** | Licences (search, revoke, free computers, make one without payment), payments, trials, versions to download. Needs the *licences.manage* permission. |
| **My Account** | Details, password, signed-in devices. |

A role is given **for every programme or for one**, and **optionally between two dates**
(e.g. "Lyrics Operator, Youth Service, December only"). The super admin can do everything.
The last super admin can't be removed, switched off or demoted.

The apps use `https://<site>/api/prox/...` (health, setup, auth/login, me, users, roles, programs,
permissions). Errors come back as `{"error": "code", "message": "words to show"}`.

## The permission list

`config/prox.php`. The apps read it from the server, so a new permission shows up in every role
editor. After changing it: `php artisan prox:sync` (deploys run this for you).

## Put it on cPanel (Git Version Control)

One time:

1. **Subdomain** — cPanel › Domains: create `prox.yourchurch.org` with document root
   `prox_app/public`.
2. **Database** — cPanel › MySQL Databases: create a database and a user, add the user with
   *All privileges*.
3. **PHP** — cPanel › MultiPHP Manager: PHP **8.2 or newer** for the subdomain.
4. **Git** — cPanel › Git Version Control › Create: clone this repository
   (e.g. into `repositories/soledayo-prox-server`). Then *Manage › Pull or Deploy › Deploy HEAD Commit*.
   `.cpanel.yml` copies the app to `~/prox_app`.
5. **.env** — in File Manager, copy `prox_app/.env.example` to `prox_app/.env` and fill in
   `APP_URL` and the `DB_*` lines. Make the app key in cPanel › Terminal:
   `cd ~/prox_app && php artisan key:generate`
   (no Terminal? put any 32 random characters as `APP_KEY=base64:...` — ask the developer for one).
6. **Deploy again** (step 4) — now it creates the tables.
7. **SSL** — cPanel › SSL/TLS Status › Run AutoSSL, so the address starts with `https://`.
8. Open `https://prox.yourchurch.org/console` — it asks for the **super admin** (your name, email, password)
   and adds six ready-made roles.

Updates: push to the repository, then *Deploy HEAD Commit*. `.env`, uploads and logs stay.

If `/usr/local/bin/php` is not PHP 8.2 on your host, change `PHP=` in `.cpanel.yml`
(for example `/opt/cpanel/ea-php82/root/usr/bin/php`).

## The SoleXpro website: licences and payments

One time, on the server (cPanel › Terminal):

```bash
php artisan xpro:keys --write     # makes the licence signing key in .env. Keep a safe copy of .env.
php artisan xpro:public-key       # build this into SoleXpro (below)
```

Never change `XPRO_SIGN_SECRET` afterwards: every activated computer would stop recognising its licence.
In `.env` also set the prices (`XPRO_PRICE_*`), the email settings (`MAIL_*`, for licence keys and
password links) and Paystack the same way as the other portals: `PAYSTACK_ACTIVE`, `PAYSTACK_MODE`
(`sandbox` uses `PAYSTACK_TEST_SECRET_KEY`, `live` uses `PAYSTACK_LIVE_SECRET_KEY`; `PAYSTACK_SECRET_KEY` is the
fallback for either) and the matching public keys. The console's SoleXpro Sales page says when it is in test mode. In Paystack (Settings › API keys & webhooks) set the webhook
to `https://<site>/paystack/webhook`.

Build SoleXpro for this site:

```bash
flutter build macos --dart-define=XPRO_LICENSE_URL=https://<site> --dart-define=XPRO_PUBLIC_KEY=<xpro:public-key>
```

Publish installers in the console › SoleXpro Sales › Versions to download (upload the `.dmg`/`.exe`,
for example to `public/downloads/`, and paste the address).

How it works: SoleXpro asks for a 30-day trial the first time it opens (once per computer). A licence
key (Standard: 2 computers, Pro: 3, each with a year of updates) is activated in SoleXpro; the site
returns a signed licence (Ed25519) that works offline, renewed when SoleXpro checks in (every 30 days;
up to 180 days offline). Customers move a licence by removing a computer in their account.

**SOLEDAYO X (the timer) is sold separately** on the same site (`/soledayo-x`): its own prices
(`XPRO_PRICE_TIMER_*`), its own 30-day trial, keys starting `SDYX-` (SoleXpro keys start `XPRO-`), and its
own versions to download. The apps say which one they are (`"product": "xpro"` or `"timer"`), so a
timer key never activates SoleXpro and the other way round.

## Sign in from SoleXpro

Top bar › **Church account** › server `prox.yourchurch.org`, your email and password.

## On your Mac (XAMPP)

```bash
cd /Applications/XAMPP/xamppfiles/htdocs/prox
cp .env.example .env          # set DB_* for XAMPP MySQL, APP_URL=http://localhost:8000
php artisan key:generate
php artisan migrate
php artisan serve             # website http://localhost:8000 · console http://localhost:8000/console
php artisan test              # API, console, website and licences
```

`vendor/` is committed (the host needs no composer). After changing `composer.json`, run
`composer update` and commit `vendor/` and `composer.lock` too.

## December 2026 upgrade

**Website** (black, white and grey): home with download buttons per system and chip, "works with" strip,
features, what's new (from the newest version's notes), live numbers, FAQ; plus `/downloads`, `/changelog`,
`/library`, `/help` (guides), `/contact`, `/pricing`, `/soledayo-x`. The credits line comes from
`XPRO_DEVELOPER` and `XPRO_OWNER`; `XPRO_WHATSAPP_URL` and `XPRO_YOUTUBE_URL` add community links.
Screenshots: put `public/images/xpro-screenshot.png` (and `soledayo-x-screenshot.png`) to replace the drawn desk.

**Console** (new pages, each behind a permission; run `php artisan prox:sync` after deploying):

| Page | Permission | What |
|---|---|---|
| Xpro Sales › Versions | licences.manage | Chip (Apple silicon / Intel / universal), channel (everyone / beta), size, SHA-256, must-install, headline, notes, download counts |
| Xpro Sales › Discount codes | licences.manage | % off, limited to plans, uses and an end date. 100% gives the licence without payment |
| Insights | insights.view | Downloads, visits, computers in use by version, trial → sale, sales by month, AI use, crash and feedback reports |
| Library | website.manage | Song packs, Bibles, themes, media the app downloads (free, or only for licensed computers) |
| Help guides | website.manage | Markdown guides with an optional YouTube video |
| Messages | website.manage | The contact page's messages; answers go out by email |
| Audit log | audit.view | Who changed what (licences, versions, codes, library, guides, messages) |

**API for the apps** (`/api/v1`, no sign-in):

| Call | Answer |
|---|---|
| `GET updates?product=xpro&platform=macos&arch=arm64&version=3.4.0[&channel=beta][&key=XPRO-…]` | `update_available`, `version`, `url`, `size`, `sha256`, `mandatory`, `notes` for every version since the installed one, `covered` (false when the licence's year of updates ended; then `renew_url`) |
| `GET library?product=xpro[&kind=songs][&q=…]` | The items, each with its `download` address |
| `GET library/{slug}/download[?key=…&machine=…]` | The file. Licensed items need a key active on that machine (402/403 otherwise) |
| `POST feedback` | `{kind: crash|bug|idea|praise, version, platform, os_version, machine, email, message, stack, meta}`. Crashes are grouped by their stack |
| `GET releases/latest` | Unchanged for older apps; also takes `arch` and `channel` |

**AI** (`/api/prox/ai/...`, signed in): `passages`, `slides`, `summary`, and new `outline` (sermon outline),
`translate` (song or slide lines into another language, one for one), `word` (the Greek or Hebrew word behind
an English word in a verse), `songs` (songs from the church's own titles for a theme). `status` now reports
`used_today` and `daily_limit` (`AI_DAILY_LIMIT`, default 500 a day).

**Reminder emails**: `php artisan xpro:reminders` emails customers 30 and 7 days before their updates end, when they
end, and 3 days before a trial ends (once each). It runs daily at 08:00 through Laravel's scheduler; on cPanel add one
cron job: `* * * * * cd ~/prox_app && php artisan schedule:run >> /dev/null 2>&1`.
