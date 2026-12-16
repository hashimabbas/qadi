# Deploying to a shared host

Written for whoever uploads the shop — most likely you, from this machine,
over FTP or cPanel's file manager. It assumes nothing about the host beyond
cPanel and phpMyAdmin, and it says what to do when there is no terminal.

Read it through once before starting. Two decisions near the top change
several steps below, and finding out halfway costs more than reading.

---

## 1. What the host must have

Ask the hosting company, or read it off cPanel's front page:

| Needs                                                             | Why                                                                                                                                 |
| ----------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------- |
| **PHP 8.3 or newer**                                              | `composer.json` requires it; Laravel 13 will not boot under less                                                                    |
| **`intl`**                                                        | Every price formats through `NumberFormatter`. Without it `/shop` answers 500 while the rest of the shop works — see the note below |
| **`gd` or `imagick`**                                             | the resized copies of every bottle picture                                                                                          |
| **`pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `zip`, `curl`** | the usual Laravel set                                                                                                               |
| **MySQL 8**                                                       | the shop's database                                                                                                                 |
| **A cron tab**                                                    | queued work and the unpaid-order sweep, below                                                                                       |

> **`intl` is the one to check first.** It is off by default on a lot of
> shared hosting, and its absence does not look like a missing extension:
> the home page, the contact page and the admin panel all work, and
> `/shop` alone answers 500 — because `Money::format()` builds a
> `NumberFormatter`, and the shop prints its price range even when the
> catalogue is empty. cPanel: Select PHP Version → Extensions → `intl`,
> then `php artisan optimize:clear`. Found on the client's first deploy,
> 2026-12-15.

If the host offers several PHP versions, set the domain to 8.3 or 8.4
**before** uploading. A directory built for one and served by another fails
in ways that read as a broken site rather than a wrong version.

## 2. Two decisions, taken now

**Is there a terminal?** cPanel's _Terminal_, or SSH. With one, the database
is built by `php artisan migrate` and the shop's content imported on top.
Without one, everything goes in as a single SQL file through phpMyAdmin.
Both are written out in step 6.

**Is there Node?** Server-side rendering needs `php artisan inertia:start-ssr`
running permanently beside PHP, which a shared host usually cannot do. The
template `.env.production.example` therefore ships `INERTIA_SSR_ENABLED=false`.
The shop works either way; switched off it loses the server-rendered first
paint, which mostly costs what a search engine sees before it runs
JavaScript. Leave it off unless the host has cPanel's _Setup Node.js App_
and you are willing to keep a process alive.

## 3. Build here, not there

A shared host has no `npm`, and often no `composer`. Both of these run on
**this** machine, in the project folder:

```bash
npm ci
npm run build          # writes public/build — and generates Wayfinder first
composer install --no-dev --optimize-autoloader
```

`public/build` and `vendor/` are both in `.gitignore`, which is correct for
the repository and a trap for an upload: **they are not optional, and
nothing on the host will create them.** Check that `public/build/manifest.json`
exists before going on.

If the host's PHP is 8.3 and this machine's is 8.4, install with the target
pinned so the autoloader matches: add `"config": {"platform": {"php": "8.3"}}`
to `composer.json`, run the install, then take it out again. If the host has
`composer` on a terminal, prefer running the install there and skip this.

## 4. What goes up

Everything in the project folder **except** these:

```
.env                  # the local one. The server gets its own, step 5
.git/                 # the whole history, and nobody needs it on a host
node_modules/         # build input, not runtime
tests/                # nothing on a live shop runs them
storage/app/deploy/   # the database exports made in step 6
storage/logs/*.log    # start the live shop with an empty log
bootstrap/ssr/        # only if SSR stays off
public/hot            # **delete it**. See below — it blanks the whole shop
public/fonts-manifest.dev.json
```

> `public/hot` is the one to check twice. Vite writes it while
> `npm run dev` runs and git never carries it, so it is invisible to every
> habit you have — and with it uploaded, every page asks a dev server on
> **your** laptop for its CSS and JavaScript. The shop answers 200 and
> renders nothing. `TRAPS.md` has it.

Caches must not travel either: `bootstrap/cache/config.php` holds the
database password of wherever it was built.

And these, which git ignores but the shop cannot run without:

```
vendor/
public/build/
resources/js/actions/  resources/js/routes/  resources/js/wayfinder/
```

The last three are generated into the build and are not read at runtime —
upload them only if you intend to rebuild on the host, which you do not.

## 5. Where the files sit, and the one file to edit

Laravel serves from `public/`; a shared host serves from `public_html/`. The
shop's own code must sit **outside** the served folder — anything under
`public_html` can be fetched by anyone who guesses the path, and that
includes `.env`.

**If the host lets you point the domain at a subfolder** (cPanel → Domains →
document root), put the project at `/home/<user>/qadi` and point the domain
at `/home/<user>/qadi/public`. Nothing else to change. Prefer this.

**If it does not**, the usual shape:

```
/home/<user>/qadi/          <- everything except the contents of public/
/home/<user>/public_html/   <- the contents of public/ (index.php, build/, favicon…)
```

Then edit `public_html/index.php` — two lines, and only these two:

```php
require __DIR__.'/../qadi/vendor/autoload.php';
$app = require_once __DIR__.'/../qadi/bootstrap/app.php';
```

Permissions: `storage/` and `bootstrap/cache/` must be writable by PHP —
`755` on directories is usually enough on cPanel, `775` if the host runs PHP
as a different user. Nothing else needs to be writable.

## 6. The database, with the test orders left behind

The dev machine's database holds twelve orders, abandoned carts and contact
messages that exist because somebody was clicking around. None of it belongs
on a live shop: they are records of sales that never happened, and
`Order::nextNumber()` counts from the last row — import them and the shop's
first real order is QD-10013.

So the export is made by a command that cannot carry them:

```bash
php artisan qadi:content-dump                 # with a terminal on the host
php artisan qadi:content-dump --with-schema --with-admin   # without one
```

It writes to `storage/app/deploy/`. It carries the catalogue, the fragrance
notes and families, the pictures' rows, the shipping rates **as the shop has
edited them in the admin**, and the shop settings. It refuses to run if the
database has grown a table it has not been told about, so nothing new can
slip in unnoticed.

**With a terminal**, in cPanel create the database and its user, put them in
`.env`, then:

```bash
php artisan migrate --force
php artisan db:seed --force        # roles, and the 28 destinations
php artisan qadi:admin             # interactive — never pass --password
```

Then import `qadi-content-<date>.sql` through phpMyAdmin (or
`mysql < file` if the terminal has the client). It empties each content
table before filling it, so running it twice changes nothing.

**Without a terminal**, use the `--with-schema --with-admin` file instead. It
carries every table's structure, the migration rows that say which
migrations have run, the roles, the content, and one admin account whose
password you are asked for while it is written (never typed on a command
line, never in a shell's history). Import it into the **empty** database and
nothing else is needed.

> That file drops and rebuilds every table. It is for a first deploy only.
> Importing it over a shop that has taken orders deletes them.

## 7. The environment file

Copy `.env.production.example` to `.env` on the server and fill in the
blanks: `APP_URL`, the four `DB_*` values, the `MAIL_*` account from cPanel.
Then the key:

```bash
php artisan key:generate            # with a terminal
```

Without a terminal, generate one here with the same command against a
scratch install and paste the `base64:…` line in. It must be set and must
not change afterwards: sessions and every encrypted value are tied to it.

`APP_DEBUG=false` is not a preference. True prints the database password
onto any error page.

## 8. The pictures

Media lives in `storage/app/public` and is served from `public/storage`,
which is a symlink:

```bash
php artisan storage:link
```

**The link has to be in the folder the host serves.** `storage:link` makes
it inside the app's own `public/`, which is right only when the domain
points there. In the `public_html` layout that link is in a folder nobody
serves and every picture answers 404 while the link itself is perfectly
good — found on the client's first deploy, 2026-12-15. There, make it by
hand instead:

```bash
ln -s /home/<user>/qadi/storage/app/public /home/<user>/public_html/storage
```

Without a terminal, make the symlink in cPanel's file manager, or — if the
host forbids symlinks — copy `storage/app/public` to `public_html/storage`
and remember that any picture uploaded in the admin afterwards will not
appear until it is copied again. The symlink is worth asking support for.

`php artisan qadi:preflight` fetches a real picture over HTTP, so it tells
you which of the two you have.

Upload `storage/app/public` itself with the rest of the files; it is 2.3 MB
and the `media` rows in the export point at exactly those names.

## 9. Cron

Two lines in cPanel → Cron Jobs. Replace the path with the real one.

```
* * * * * cd /home/<user>/qadi && php artisan schedule:run >> /dev/null 2>&1
* * * * * cd /home/<user>/qadi && php artisan queue:work --stop-when-empty --max-time=55 >> /dev/null 2>&1
```

The first runs `qadi:expire-orders` hourly — the sweep that releases stock
held by an unpaid transfer. The second is this shop's substitute for a queue
worker: a shared host has no supervisor, so the queue is drained once a
minute and the process stops on its own. Queued work here is the resized
copies of uploaded pictures and the order confirmation email.

If the host refuses the second line, set `QUEUE_CONNECTION=sync` and expect
a slow Save in the admin when a picture is uploaded. Do not leave
`QUEUE_CONNECTION=database` with no cron: the work is queued, nothing runs
it, and the storefront shows holes where pictures should be.

## 10. Last steps on the host

```bash
php artisan db:seed --class=RoleSeeder   # the panel's permissions
php artisan optimize        # config, routes and views cached
php artisan qadi:preflight  # the check below, from the host itself
```

**`RoleSeeder` is not optional on an upgrade.** The live database's three
roles — `super-admin`, `admin`, `staff` — were created before there were
permissions for them to hold, so until it runs, everybody but the owner
signs in to a panel with an empty sidebar. It is safe to re-run: it fills
a role holding nothing and never overrules a grant made in the panel.
Run it again after any release that adds a screen. `TRAPS.md` has why the
suite could not catch this.

**With no admin account at all**, `php artisan db:seed --class=SuperAdminSeeder`
makes one and prints a generated password once. Set
`QADI_SUPER_ADMIN_EMAIL` in `.env` first, so the account is the client's
address and not the default. Change the password in the panel afterwards:
it has been on a terminal's screen.

`qadi:preflight` is the list in step 11 that a machine can answer: the
`hot` file, the built assets, the storage link, writable directories, the
database and its migrations, a destination listed at no charge, the
WhatsApp number, an admin account, `APP_DEBUG`, `APP_KEY`, `APP_URL`, the
three extensions, the queue and SSR. It exits non-zero on anything a
customer would meet. It is not a substitute for opening the site.

Without a terminal, skip it — the shop runs uncached, a little slower.
Whenever you upload a change afterwards, run `php artisan optimize:clear`
first, or the old cached config keeps answering.

## 11. Check it before telling anybody

In a browser, not in a terminal. Both languages:

- `/` and `/ar` — fonts, the campaign plate, the gold.
- `/shop` — every bottle has its picture. A hole means a conversion never
  ran: `php artisan media-library:regenerate --only-missing`, and check the
  queue cron.
- A product → add to cart → the cart names a destination and a delivery
  charge → checkout → place a cash order. Then `/orders/track` with the
  phone you typed.
- `/admin` — sign in, open Orders, and confirm the order you just placed is
  the **first** one and is numbered QD-10001.
- `/admin/users` and `/admin/roles` — the client's own account is there and
  holds `super-admin`, and `staff` opens Orders and Messages and nothing
  else. If a sidebar is empty, `RoleSeeder` has not been run on the host.
- `/contact`, `/terms`, `/privacy` — the shop's phone and WhatsApp number
  are the client's, not a placeholder.
- The **tab** shows the gold Q on navy and reads "… - QADI". If it says
  Laravel, `APP_NAME` is unset in the server's `.env` — and the name is
  baked into the JavaScript at build time, so fix it here and rebuild.
- Tap the WhatsApp button on the order page and watch it open a chat with
  the shop's real number, not an empty one. `TRAPS.md` has why that fails
  silently.

## 12. Afterwards

A later change is: build here (`npm run build`), upload the changed files
plus `public/build`, then on the host `php artisan migrate --force` and
`php artisan optimize:clear`. Never run `migrate:fresh` on the live shop —
it drops every table, orders included.

The export command is safe to re-run whenever the catalogue changes here and
has to be carried there. It never carries an order.
