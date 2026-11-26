# Local setup

## Requirements

- PHP **8.3+** with **`ext-intl` enabled** (Filament v5 and `Money` both need it)
- Composer 2, Node 22+
- MySQL 9 (or 8) — the app runs on MySQL; the test suite runs on SQLite

## First run

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Then edit `.env`:

```dotenv
APP_URL=http://localhost:8000     # one port, exactly once — see docs/TRAPS.md

DB_CONNECTION=mysql               # must be uncommented, or Laravel uses SQLite
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=qadi
DB_USERNAME=root
DB_PASSWORD=                      # yours; never commit it
```

Create the schema and the reference data:

```bash
php artisan migrate
php artisan db:seed                              # roles + 27 governorates
php artisan db:seed --class=DemoCatalogSeeder    # optional: 5 demo fragrances
```

Create an admin account — **interactively**, so no password lands in your shell
history:

```bash
php artisan qadi:admin
```

It asks for name, email and a password of at least 12 characters, marks the
email verified, and assigns `super-admin`. Without a role the panel will refuse
you, by design.

Link storage so uploaded images resolve:

```bash
php artisan storage:link
```

## Running

```bash
composer dev     # server :8000 + queue worker + vite, all three together
```

Storefront at <http://localhost:8000>, admin at <http://localhost:8000/admin>.

## Checks before any commit

```bash
composer test    # pint --test, phpstan, artisan test — the gate
npm run check
npm run types:check
npm run build
```

And then exercise the feature in a browser or over HTTP against the live MySQL
database. The suite alone is not evidence — `docs/TRAPS.md` explains why.

## Notes

- `./qadi` in the repository root is a leftover SQLite file from the broken-config
  period. It is gitignored and safe to delete.
- CI (`.github/workflows/tests.yml`) runs `composer setup` + `composer ci:check`
  on **SQLite**, so it cannot catch MySQL-specific behaviour.
