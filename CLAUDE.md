# QADI — operating manual for agents

QADI (قاضي) is a **luxury perfume house**, Sudanese in origin, now trading in
Egypt. This repository is its bilingual (AR/EN) e-commerce store. It is not a
legal-tech app — the name misleads.

**Read this file, then read only the `docs/` page you need.** Each one exists so
a session does not have to re-derive what an earlier session already settled:

| Need                               | Read                                             |
| ---------------------------------- | ------------------------------------------------ |
| What is built, what is next        | `docs/ROADMAP.md` ← **start here every session** |
| What the client actually asked for | `docs/BRIEF.md`                                  |
| How the pieces fit, data model     | `docs/ARCHITECTURE.md`                           |
| Why something is the way it is     | `docs/DECISIONS.md`                              |
| Bugs that pass tests and fail live | `docs/TRAPS.md` ← **read before writing tests**  |
| Getting it running locally         | `docs/SETUP.md`                                  |
| What happened in past sessions     | `docs/SESSION-LOG.md`                            |
| Working without burning tokens     | `docs/CONTEXT-BUDGET.md`                         |

---

## Hard rules

These are settled. Do not reopen them without being asked to.

1. **One theme only.** A single dark design — midnight navy, Arabian gold.
   There is no light mode, no theme toggle, no `dark:` variant pairs that differ.
   `:root` and `.dark` in `resources/css/app.css` hold _identical_ values on
   purpose, so inherited shadcn `dark:` utilities resolve the same. Laravel's
   appearance switcher was deleted deliberately — do not restore it.
2. **Everything customer-facing is bilingual**, and neither language is
   optional. **English owns the root** (`/shop`) and Arabic lives under `/ar`
   — the client's call, 2026-11-28; `DECISIONS.md` 18 has what the swap cost
   and why it is not worth undoing. `SetLocale::DEFAULT` is the one constant
   that decides it. Translatable model text lives in JSON columns via
   `spatie/laravel-translatable`; English is the required locale in the admin
   because the root would otherwise render blank. UI strings live in `lang/ar`
   and `lang/en`. The page `dir` is driven by locale in
   `resources/views/app.blade.php`.
3. **Money goes through `App\Support\Money`.** EGP, no fraction digits, Latin
   digits in Arabic on purpose. Never format a price inline, never ship a raw
   decimal to React. A resource sends `{amount, formatted}`.
4. **Search translatable columns through `App\Support\TranslatedSearch`.**
   A plain `LIKE` on a JSON column is case-sensitive in MySQL and
   case-insensitive in the SQLite test database. See `docs/TRAPS.md`.
5. **A green test suite is not evidence.** It has hidden three real bugs in this
   project. After each feature, drive the real routes over HTTP against the live
   MySQL server before calling it done. If you could not see it rendered, say so.
6. **Never commit secrets.** `.env` is ignored and stays ignored. No passwords
   in command lines, in docs, or in commit messages.
7. **Comments explain _why_, never _what_.** Every non-obvious line carries the
   reason it exists. Match the existing tone — plain, specific, no filler.

---

## Commands

```bash
composer dev            # server + queue + vite together
npm run dev             # vite only (vite-plus: `vp dev`)
npm run build           # runs wayfinder:generate inside the build — artisan
                        # failures break the frontend build, see TRAPS

composer test           # pint --test + phpstan + artisan test   (the gate)
php artisan test        # tests only
php artisan test --filter=CartTest
composer lint           # pint, write
npm run check           # vite-plus format + lint
npm run types:check     # tsc --noEmit
vendor/bin/phpstan analyse --memory-limit=1G   # phpstan needs the raised limit

php artisan qadi:admin  # create an admin user — run it INTERACTIVELY,
                        # never pass --password on the command line
php artisan db:seed --class=GovernorateSeeder
php artisan db:seed --class=DemoCatalogSeeder   # 5 demo fragrances, idempotent
```

`composer test` is the gate. Do not report work finished until it passes **and**
you have exercised the feature live.

---

## Layout

```
app/Filament/            admin panel (Filament v5) — staff-facing
app/Http/Controllers/Storefront/   the public store — customer-facing
app/Http/Resources/      the only place a model becomes JSON for React
app/Services/            CartService and friends — business rules live here
app/Support/             Money, TranslatedSearch
app/Enums/               Gender, NoteLayer
resources/js/pages/      Inertia pages, one per route
resources/js/components/storefront/   brand furniture (header, cards, ornaments)
resources/js/components/brand/        the logo, traced from the designer's PDF
resources/js/types/catalog.ts         the contract between PHP resources and React
lang/{ar,en}/            UI strings
docs/                    why, not what
```

**Two front ends, on purpose.** Inertia + React for the storefront (it must look
like a luxury house), Filament for the back office (it must be fast to build and
boring to use). They are not alternatives here; each is used where it excels.

---

## Conventions

- `declare(strict_types=1);` in every PHP file.
- **Tests are PHPUnit classes** extending `Tests\TestCase`. `tests/Pest.php` is
  empty — Pest-style `it()` functions will not run. Follow the existing files.
- Filament v5 namespaces differ from v4: `Filament\Schemas\Schema`,
  `Filament\Schemas\Components\{Tabs,Tab,Section,Grid}`, `Filament\Actions\*`,
  `Filament\Support\Icons\Heroicon`. Resources scaffold into
  `Resources/<Plural>/{Resource.php,Pages/,Schemas/,Tables/}`.
- Translatable Filament fields go through `App\Filament\Support\Translated`
  (hand-built — the official plugin has no v5 release).
- A single `JsonResource` arrives in Inertia wrapped in `data`. Call `->resolve()`
  in the controller when the page expects the object itself.
- Laravel paginator: the numbered buttons are in `meta.links`; top-level `links`
  is `{first,last,prev,next}`. Reading the wrong one throws in the browser.
- Prefer portable SQL. `<=>` is MySQL-only and breaks the SQLite suite.

## Feature workflow

migration → model + enum → factory → Filament resource → storefront controller
→ `JsonResource` → `types/catalog.ts` → Inertia page → `lang/{ar,en}` strings →
tests → **live HTTP run against MySQL** → `composer test` → report.
