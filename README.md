<div align="center">

# QADI — The Art of Fragrance

**قاضي** · a luxury perfume house, Sudanese in origin, trading in Egypt.

</div>

Every bottle tells a story, every scent evokes an emotion, and every fragrance is
designed as a timeless masterpiece.

This repository is QADI's bilingual (Arabic / English) e-commerce store: a React
storefront for customers and a Filament back office for staff, on one Laravel
application.

## Stack

Laravel 13 · React 19 + TypeScript · Inertia 3 · Filament 5 · MySQL ·
Tailwind CSS v4 · Spatie Media Library · Spatie Permission · Spatie Translatable

## Getting started

See **[docs/SETUP.md](docs/SETUP.md)** — it covers `ext-intl`, the MySQL
connection, seeding the 27 Egyptian governorates, and creating an admin account.

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
php artisan migrate && php artisan db:seed
php artisan qadi:admin          # interactively
composer dev
```

Storefront on `:8000`, admin panel at `/admin`.

## Documentation

|                                              |                                                         |
| -------------------------------------------- | ------------------------------------------------------- |
| [docs/ROADMAP.md](docs/ROADMAP.md)           | what is built, what is next                             |
| [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) | how the pieces fit, the data model                      |
| [docs/DECISIONS.md](docs/DECISIONS.md)       | why things are the way they are                         |
| [docs/TRAPS.md](docs/TRAPS.md)               | bugs that pass tests and fail live                      |
| [docs/SETUP.md](docs/SETUP.md)               | running it locally                                      |
| [docs/SESSION-LOG.md](docs/SESSION-LOG.md)   | the thread of the work                                  |
| [CLAUDE.md](CLAUDE.md)                       | conventions and hard rules, for humans and agents alike |

## Checks

```bash
composer test        # Pint, PHPStan, PHPUnit
npm run check        # format + lint
npm run types:check  # tsc --noEmit
```

The suite runs on SQLite while the application runs on MySQL, so a green suite is
necessary and not sufficient. `docs/TRAPS.md` explains what that has cost so far.
