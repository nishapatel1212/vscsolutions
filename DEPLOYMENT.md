# Deploying this app for a new client

This codebase is shared across every client — one copy of the code, deployed
as a **separate instance per client**: its own folder/vhost, its own `.env`,
its own database. There's no shared runtime between clients and no dynamic
tenant switching; isolation comes entirely from each deployment having its
own `.env` and its own MySQL database.

Nothing in `app/`, `resources/views/`, or `python-scripts/` hardcodes a
business name, ABN, REC number, bank details, or logo path. These live in
the **database** (`company_settings` table, one row per deployment),
accessed everywhere through the `company()` helper (`app/helpers.php`) —
e.g. `company('company_name')`, `company('bank_bsb')`. `.env` only
identifies *which* deployment this is (`CLIENT_NAME`) and holds technical
settings (DB/mail/SMS credentials, the admin bootstrap account) — it does
not hold branding. See `project-overview.md` for what the app does; this
file is just the "how do I stand up client #2" checklist.

## Setting up a new client

1. **Copy the codebase** to the new client's folder/vhost on the server.
2. **Create a new MySQL database** for this client (don't reuse another client's DB).
3. **Copy `.env.example` to `.env`** in the new folder and fill in:
   - `APP_URL`, `APP_KEY` (run `php artisan key:generate` after copying)
   - `CLIENT_NAME` — a short internal label for this deployment (e.g. `acme`)
   - `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` — this client's own database
   - `ADMIN_NAME`, `ADMIN_EMAIL`, `ADMIN_PASSWORD` — the first login this
     client will use (role: super-admin). Change the password after first login.
   - `MAIL_*` — a real SMTP account for this client, or leave as-is to use
     a local dev catcher (mailpit) during setup.
   - `SMS_DRIVER` and the matching credentials, if this client wants SMS
     sending for real (defaults to `log`, which just logs messages instead
     of sending — safe to leave until they're ready).
   - `PYTHON_PATH` — path to the Python interpreter on this server (used by
     the AI quoting/classification sidecar under `python-scripts/`).
4. **Install dependencies** (first deployment on this server only needs this once if sharing vendor/node_modules across folders isn't desired — otherwise per client):
   ```
   composer install --no-dev --optimize-autoloader
   ```
5. **Run the setup command** — this migrates the database and seeds roles,
   permissions, the super-admin account, and generic starter data (an
   electrical price list, job-type keywords, and email/SMS template
   wording — all editable afterward):
   ```
   php artisan company:setup
   ```
   It validates that `ADMIN_NAME`, `ADMIN_EMAIL`, and `ADMIN_PASSWORD` are
   set in `.env` before doing anything, and refuses to run if any are missing.
6. **Log in**, change the admin password, then go to **Settings > Company
   Profile** and fill in the business name, ABN, REC number, address,
   service area, bank/payment details, and logo file paths — nothing is
   pre-filled for a new client. Upload the actual logo image files to the
   `public/` paths you enter there.
7. **Add this client's other staff accounts** (electricians etc.) through
   the Users page — these are never seeded, only the first super-admin is.
8. **Point the Python sidecar at the right database** — it already shares
   credentials with Laravel by reading this same `.env` file
   (`python-scripts/db_connection.py`), so no separate configuration needed
   as long as step 4 used this client's own `.env`.

## What's shared vs. per-client

| Shared (one copy, same for every client) | Per-client (own `.env` / own DB) |
|---|---|
| All PHP code, Blade views, CSS/JS | Database (customers, quotes, jobs, leads, branding, etc.) |
| Python AI scripts (`python-scripts/`) | `CLIENT_NAME` + technical `.env` settings (DB/mail/SMS credentials, admin bootstrap) |
| Feature set (currently identical for all clients) | Branding — company name, ABN, bank details, logos (`company_settings` table, edited via Settings > Company Profile) |
| Email/SMS template *wording pattern* (seeded fresh per client) | Admin/staff accounts |
| | Job-type keywords & quote price list (seeded as a generic starting point, then client-specific) |

## Updating an existing client

Since every client runs the same codebase, shipping a bug fix or new
feature means re-deploying the updated code to each client's folder and
running `php artisan migrate` there (not `company:setup` again — that
re-seeds starter data, which you don't want on a live client). There's no
one-command "update all clients at once" yet; for 4 clients this is still
manageable by hand, but if the client count grows, scripting this
redeploy-and-migrate step across folders would be worth doing.

## Go-live checklist

Run through this before pointing a client's domain at a production
deployment for real. Items marked "already enforced in code" need no action
beyond confirming `.env` is set correctly; the rest are server/process setup.

**Environment**
- [ ] `.env`: `APP_ENV=production`, `APP_DEBUG=false` — check on the **System
  Health** page (Settings > System Health, super-admin only) after deploy;
  it shows a red banner if `APP_DEBUG=true` outside `local`/`testing`.
- [ ] `APP_URL` is the real `https://` domain. HTTPS is force-scheme'd
  automatically in `production` env (`AppServiceProvider::boot()` —
  already enforced in code, no `.env` setting needed beyond `APP_ENV`).
- [ ] Session cookies are `secure` + `http_only` + `same_site=lax` by
  default in production (`config/session.php` — already enforced in code).
- [ ] `ADMIN_PASSWORD` is a real, unique password (not left at a seed
  default) — `company:setup`/`UserSeeder` refuse to run with anything
  under 12 characters, but a 12-char password can still be weak; set a
  strong one.
- [ ] Staff self-registration (`/register`) is permanently disabled —
  staff accounts are only ever created via Users by a super-admin
  (already enforced in code, `routes/auth.php`). This does not affect
  customer self-registration at `/portal/register`, which is intentional.

**Queue worker** — manual/bulk/automated email+SMS sends, portal invites,
email verification, and password resets all go through the database queue
(`QUEUE_CONNECTION=database` in `.env.example`/`.env`) rather than sending
inline on the request. **Nothing will actually send until a queue worker is
running continuously** — a backlog just silently grows in the `jobs` table
otherwise (visible on the System Health page).
- [ ] Run `php artisan migrate` on first deploy so the `jobs`/`failed_jobs`
  tables exist (already part of the standard migration set).
- [ ] Keep a worker running under Supervisor (preferred — auto-restarts on
  crash) or, on shared hosting without Supervisor access, a cron fallback.

  **Supervisor** (`/etc/supervisor/conf.d/latin-electrical-worker.conf`,
  adjust the path/user for this client's deployment):
  ```ini
  [program:latin-electrical-worker]
  process_name=%(program_name)s_%(process_num)02d
  command=php /var/www/latin-electrical/artisan queue:work database --sleep=3 --tries=3 --max-time=3600
  autostart=true
  autorestart=true
  stopasgroup=true
  killasgroup=true
  user=www-data
  numprocs=1
  redirect_stderr=true
  stdout_logfile=/var/www/latin-electrical/storage/logs/worker.log
  stopwaitsecs=3600
  ```
  Then: `supervisorctl reread && supervisorctl update && supervisorctl start latin-electrical-worker:*`

  **Cron fallback** (shared hosting with no Supervisor/long-running
  process support): run `queue:work --stop-when-empty` every minute
  instead of a persistent worker — slower (up to ~1 min delay per job) but
  needs nothing beyond the cron access every host gives you:
  ```
  * * * * * cd /path/to/this/client && php artisan queue:work database --stop-when-empty --tries=3 >> /dev/null 2>&1
  ```
- [ ] Failed sends retry 3× with backoff (1min / 5min / 15min —
  `App\Jobs\SendSmsJob`, `App\Jobs\SendQueuedEmailJob`) then land in
  `failed_jobs` and the corresponding `sms_sends`/`email_sends` row is
  marked `status = 'failed'` with the error — check the System Health page
  or `php artisan queue:failed` periodically, don't assume silence means
  success.

**Scheduler** — `notifications:send-due`, `workflows:process-due`,
`chat:handover-due`, the daily backup, and the health heartbeat all run off
Laravel's scheduler, which needs exactly one cron entry (same one line
regardless of how many `$schedule->command(...)` calls exist in
`app/Console/Kernel.php`) — this is also what makes live chat work on
shared hosting with no long-running process: `chat:handover-due` runs every
minute off this same cron, not a dedicated worker:
```
* * * * * cd /path/to/this/client && php artisan schedule:run >> /dev/null 2>&1
```
- [ ] Confirm it's actually running post-deploy via the System Health
  page's "Scheduler" card — it goes stale (red) if no heartbeat has been
  recorded in the last 10 minutes, which means cron isn't calling
  `schedule:run` at all, not just that nothing was due.

**Backups** — `spatie/laravel-backup` (`config/backup.php`), scheduled via
the same cron line above:
- Daily DB-only backup at 2:00am (`backup:run --only-db`), cleanup at
  2:30am. Retention: every backup kept 7 days, then thinned to one/week
  for 4 more weeks, then deleted (`keep_all_backups_for_days` /
  `keep_weekly_backups_for_weeks` in `config/backup.php`).
- Stored on the `local` filesystem disk (`storage/app/Laravel-backups/`
  by default) — **outside `public/`**, so it's never web-accessible.
  Verify this is true for every client's hosting setup; if a host ever
  symlinks or serves `storage/` publicly, that's a server misconfiguration
  to fix, not something this app can prevent.
- [ ] On backup/cleanup *failure*, a mail notification goes to
  `TECHNICAL_ADMIN_EMAIL` (`.env`, falls back to `ADMIN_EMAIL` if unset) —
  set `TECHNICAL_ADMIN_EMAIL` if the admin inbox shouldn't be the one
  getting ops alerts. Success/healthy notifications are intentionally
  silent (check the System Health page instead of expecting a daily email).
- [ ] **Restore procedure** (manual — `spatie/laravel-backup` creates
  backups, it does not restore them):
  1. List available backups: `php artisan backup:list`
  2. Download/locate the zip from the `local` disk's backup folder on the
     server (`storage/app/Laravel-backups/<app-name>/`), or copy it off
     the server first if restoring onto a different machine.
  3. Unzip it — inside is a `db-dumps/` folder containing a `.sql` (or
     `.sql.gz` if `database_dump_compressor` is ever turned on) dump:
     ```
     unzip 2026-11-06-02-00-00.zip -d restore/
     ```
  4. Restore into the target database (**double-check `DB_DATABASE` in
     `.env` first** — this overwrites whatever's currently in that
     database):
     ```
     mysql -u <DB_USERNAME> -p <DB_DATABASE> < restore/db-dumps/mysql-<connection>.sql
     ```
  5. Run `php artisan migrate --force` afterward in case the backup
     predates a since-added migration.

**SMS / Payments** — both ship with a safe no-op default and need explicit
opt-in per client (see `project-overview.md` items 12 and 14 for the full
driver-interface explanation):
- [ ] SMS: set `SMS_DRIVER` (twilio/clicksend/messagemedia) plus matching
  credentials in `.env` if this client wants real SMS sending — defaults
  to `log` (writes to the Laravel log only, nothing sent).
- [ ] Payments: set `PAYMENTS_DRIVER=stripe` plus `STRIPE_KEY` /
  `STRIPE_SECRET` / `STRIPE_WEBHOOK_SECRET` if this client wants online
  card payments — defaults to `manual` (shows bank details only, no
  online checkout).
- [ ] Mail: `MAIL_MAILER=smtp` with real credentials, or `MAIL_MAILER=hostinger`
  with `HOSTINGER_MAIL_API_TOKEN` as an HTTPS-based fallback if the
  hosting network blocks outbound SMTP (see `project-overview.md` item 14).

**Sanity check after everything above is in place**: visit Settings >
System Health as a super-admin and confirm the scheduler isn't stale, the
queue has no backlog and no failures, a backup has run, and the driver/env
values shown match what you expect for this client.

## Live chat widget (and the old lead-capture mode)

An embeddable widget — two static assets
(`public/js/lead-assistant-widget.js` + `public/css/lead-assistant-widget.css`)
meant to be dropped into the marketing site (a separate project, not part
of this repo). It has two modes:

- **`data-mode="live"` (default, recommended)** — a real live chat over
  HTTP polling (no WebSockets — this app targets Hostinger shared hosting,
  which can't run a long-lived Reverb/Pusher process). Talks to the public
  `/api/chat/*` endpoints (`PublicChatController`). Unanswered chats are
  automatically handed over to a Lead by the `chat:handover-due` scheduled
  command — see the go-live checklist's "Scheduler" section above and
  `project-overview.md`'s Live Chat section.
- **`data-mode="lead"`** — the original rule-based (scripted Q&A, no LLM)
  flow that posts straight to `POST /api/leads`, for a client who doesn't
  want live chat at all.

### Embed snippet — use the loader, not the widget files directly

Embed **`lead-assistant-loader.js`**, not `lead-assistant-widget.js`/`.css`
directly:

```html
<script src="https://<this-app-domain>/js/lead-assistant-loader.js"
        data-api="https://<this-app-domain>/api"
        data-mode="live"
        data-offset-bottom="96"
        defer></script>
```

- `data-api` — this app's API base (no trailing `/leads` or `/chat`).
- `data-offset-bottom` — pixels to lift the launcher off the bottom edge,
  so it sits above another fixed bottom-right element the marketing site
  already has (e.g. a WhatsApp "Click to Chat" button). Default `96`.

No second inline `<script>` block is needed, and no `<link>` tag — the
loader injects both.

**Why a loader instead of embedding the widget files directly**: the
marketing site references a fixed URL for the widget, so once a visitor's
browser has cached `lead-assistant-widget.js`/`.css`, it can keep serving
that stale copy indefinitely after a deploy — browsers don't know the file
changed just because you redeployed it. `lead-assistant-loader.js` fixes
this: on load, it calls `GET /api/chat/config`, reads `widget_version`
from the response (`ChatService::widgetVersion()` — the newer of the two
widget files' own mtime, so **a normal deploy needs no manual version
bump**), and injects:

```html
<link rel="stylesheet" href=".../lead-assistant-widget.css?v=1734700000">
<script src=".../lead-assistant-widget.js?v=1734700000" data-api="..." data-mode="..." data-offset-bottom="..."></script>
```

carrying the loader tag's own `data-*` attributes through unchanged, so
`lead-assistant-widget.js`'s existing auto-init (reading its own
`<script>` tag's attributes) needs no changes. If `/api/chat/config` can't
be reached, the loader still injects the widget unversioned rather than
not loading it at all.

If this server's filesystem mtimes aren't trustworthy for this (an unusual
deploy process, or a CDN in front of the app that doesn't revalidate
against the origin), set `CHAT_WIDGET_VERSION` in `.env` to pin an
explicit value instead — then you do need to bump it by hand on each
widget release.

**Bumping the loader itself**: `lead-assistant-loader.js` has no widget
logic and changes rarely, so it's fine to let browsers cache it normally —
that's deliberate, it's what makes it "stable." If you do change
`lead-assistant-loader.js` itself and need existing visitors to pick it up
immediately rather than whenever their cache naturally expires, ask
whoever manages the marketing site to bump the query string on *that* tag
by hand, e.g. `lead-assistant-loader.js?v=2` — there's no config-driven
auto-versioning for the loader's own URL, since the marketing site embeds
it directly.

`LeadAssistantWidget.init({...})` is still available on the loaded widget
for manual setup (e.g. the old `{ apiUrl, source }` shape for
`mode: 'lead'`) if a client wants to skip the loader/auto-init entirely
and embed `lead-assistant-widget.js`/`.css` directly — just be aware that
means taking on the cache-busting problem above yourself.

**CORS**: set `CHAT_ALLOWED_ORIGINS` in `.env` to a comma-separated list of
the marketing site's domain(s) once you know them — this locks down
`config/cors.php`'s `allowed_origins` for `api/*` (Laravel's CORS
middleware can't be scoped to `api/chat/*` alone; see the comment in that
file). Leaving it unset keeps the previous wildcard behaviour.

**Switching to a real-time backend later**: the widget and
`ChatInboxController` only ever talk HTTP (start/send/poll) — nothing
assumes polling specifically except the interval timers in
`lead-assistant-widget.js`/`live-chat.js` and the `App\Contracts\ChatBroadcaster`
binding in `AppServiceProvider`. To add Reverb/Pusher once you have a VPS
or a host that supports a long-running process: implement a
`ReverbBroadcaster` that pushes each message over a socket in addition to
what `PollingBroadcaster` already does, bind it via `CHAT_BROADCASTER=reverb`
(`config/chat.php`), and update the two JS files to subscribe to the socket
instead of (or alongside) polling. The database schema and all server-side
logic need no changes.

A lead created by the widget's `lead` mode, or by chat handover, carries a
distinguishing `source` (`lead_assistant_widget` / `lead_assistant_widget_offline`
/ `website_live_chat`) in the Leads list, and automatically kicks off any
enabled `lead_created` Workflow (Settings > Workflows) — see
`project-overview.md`'s Workflow Automation section.

## Converting MyISAM tables to InnoDB

Tables created before this was fixed were created as MyISAM (MySQL's
default `engine` was never set — see `config/database.php`'s `mysql.engine`,
now `InnoDB`, so every table created from here on gets it automatically).
MyISAM doesn't support transactions or foreign keys — it silently drops any
`->constrained(...)` clause a migration declares, so none of the app's
intended foreign keys actually existed at the database level even though
the migrations "ran" successfully.

`php artisan db:convert-innodb` fixes an existing database:

1. Converts every MyISAM table it finds to InnoDB (`--dry-run` to preview).
2. Re-parses `database/migrations/*.php` for every `->foreignId(...)->constrained(...)`
   declaration and adds the matching `ALTER TABLE ... ADD CONSTRAINT ... FOREIGN KEY`
   for any that's still missing.
3. Before adding each one, checks for orphaned rows (a child row whose
   parent no longer exists) and **skips that one FK, reporting the row
   count, instead of deleting anything**. Fix the data (or decide to leave
   that FK out) and re-run — already-added constraints aren't touched again.

It does **not** touch `model_has_permissions`/`model_has_roles`/`role_has_permissions`
(spatie/laravel-permission's own pivot tables) — those use runtime variable
column names the command can't safely parse from source, and spatie manages
that schema itself.

**Production steps** (do this in a quiet hour — the `ALTER TABLE ... ENGINE=InnoDB`
rewrites each table and briefly locks it):

1. Take a fresh backup first (`php artisan backup:run`, or let the scheduled
   Spatie backup finish one) and confirm it's valid before continuing.
2. `php artisan db:convert-innodb --dry-run` — read the output carefully,
   especially any `SKIPPED ... orphaned row(s)` lines. **Send the full
   orphan report to the client/maintainer before applying anything on
   production** — never decide on your own to delete rows there, even if
   they look like obvious test data. Only on a local/dev database, with
   the person who owns it confirming each row is theirs, is a manual
   cleanup (inside a transaction, with a before/after count) appropriate;
   production orphans get fixed or explicitly accepted by a human first.
3. `php artisan db:convert-innodb` — converts engines and adds constraints.
4. Spot-check the app (load the dashboard, a quote, the live chat inbox)
   and tail `storage/logs/laravel.log` for anything unexpected.
5. If something goes wrong partway through, the command is safe to re-run —
   it skips tables already on InnoDB and constraints that already exist.

## Why this architecture, not a single shared multi-tenant app

A single running app serving all clients (one deployment, tenant switched
per-request by subdomain) would mean one codebase to update instead of N —
but it requires request-time tenant detection, a central "which client is
this" lookup, and much more careful query scoping to prevent one client
ever seeing another's data. For 4 clients, separate deployments are safer
and simpler: a bug in one client's data never risks another's, and there's
no tenant-isolation logic to get wrong. Revisit this if the client count
grows large enough that redeploying per-client by hand becomes the
bottleneck.
