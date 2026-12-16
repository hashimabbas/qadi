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
| Putting it on a shared host        | `docs/DEPLOY.md`                                 |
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
5. **A green test suite is not evidence.** Every bug in `docs/TRAPS.md` — all
   forty of them — shipped past one. (The count in this line has been wrong
   three times now, "three", "twenty-one" and "thirty-seven", which is its
   own lesson: `TRAPS.md` is the tally, not a number written here.) After each feature, drive the real routes over HTTP
   against the live MySQL server before calling it done. If you could not see
   it rendered, say so.
6. **Never commit secrets.** `.env` is ignored and stays ignored. No passwords
   in command lines, in docs, or in commit messages.
7. **Comments explain _why_, never _what_.** Every non-obvious line carries the
   reason it exists. Match the existing tone — plain, specific, no filler.
8. **The back office is gated by permission, not by role name.**
   `App\Enums\PanelArea` is the list of screens and the one place a
   permission name is written; the checks live in `App\Policies`, because
   a `canViewAny()` on a Filament resource hides the sidebar link and
   leaves the URL answering 200. A new admin screen needs a `PanelArea`
   case, a policy, a line in `RoleSeeder`'s defaults and a row in
   `StaffAccessTest`'s screen table — the test asks for the **path**, not
   the sidebar. `DECISIONS.md` 34, `TRAPS.md`.

9. **A link must go somewhere, and something must prove it.** Six hrefs in the
   header and footer pointed at routes that had never existed, on every page,
   through a green suite — no test had ever followed a link. A path added to
   `site-header.tsx` or `site-footer.tsx` goes into `ChromeLinksTest` in the
   same commit, and a filter hardcoded into shared furniture is a dependency on
   a database row staff can edit. `DECISIONS.md` 22, `TRAPS.md`.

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
composer types:check    # phpstan, with the raised memory limit baked in
vendor/bin/phpstan analyse --memory-limit=1G   # the same, run by hand: the
                        # flag is NOT optional — phpstan dies at php.ini's
                        # 128M, and `composer test` passed the limit to
                        # nothing until 2026-12-06

php artisan qadi:admin  # create an admin user — run it INTERACTIVELY,
                        # never pass --password on the command line
php artisan db:seed --class=RoleSeeder          # the panel's 20 permissions
                        # and the three roles. Safe to re-run: it fills a role
                        # that holds nothing and never overrules a grant staff
                        # have made. Run it after deploying a release that adds
                        # a screen — see TRAPS
php artisan db:seed --class=SuperAdminSeeder    # the first account that can
                        # open /admin, for a host with no terminal. Reads
                        # config/qadi.php; with no password set it generates
                        # one and prints it once. Never put one in the repo
php artisan db:seed --class=GovernorateSeeder
php artisan db:seed --class=DemoCatalogSeeder   # 5 demo fragrances, idempotent
php artisan db:seed --class=NoteImageSeeder     # draws the ten notes' pictures;
                        # skips any note that already has one, --force-art replaces
php artisan media-library:regenerate --only-missing   # when a queued `card` or
                        # `full` was never made and the storefront shows a hole
php artisan qadi:preflight   # on a deployed host: assets, storage link,
                        # database, settings, extensions. Fails on anything a
                        # customer would meet. See docs/DEPLOY.md
php artisan qadi:content-dump   # the catalogue, pictures, rates and settings as
                        # SQL for the live host — never an order, a cart or a
                        # contact message. --with-schema --with-admin for a host
                        # with no terminal. See docs/DEPLOY.md
php artisan qadi:rescue-media --dry-run   # pictures stranded on a private disk;
                        # drop --dry-run to move them. Filament uploads landed
                        # there until 2026-12-14 and answered 403 — see TRAPS
```

`composer test` is the gate. Do not report work finished until it passes **and**
you have exercised the feature live.

**Two tests need the SSR process running** and fail without it on a clean tree
— `AboutTest` and `StorefrontLayoutTest` assert on server-rendered HTML. Before
concluding the suite is broken:

```bash
npm run build:ssr                 # builds the client and the SSR bundle
php artisan inertia:start-ssr     # leave it running, then composer test
```

---

## Layout

```
app/Filament/            admin panel (Filament v5) — staff-facing
app/Policies/            who may open which admin screen; PanelPolicy is the
                         rule, one subclass per model. Never a `canViewAny()`
                         on the resource — DECISIONS.md 34, TRAPS.md
app/Http/Controllers/Storefront/   the public store — customer-facing
app/Http/Resources/      the only place a model becomes JSON for React
app/Services/            CartService and friends — business rules live here
app/Support/             Money, TranslatedSearch
app/Enums/               Gender, NoteLayer, PanelArea (the back office's
                         screens, and the only place a permission is spelled)
resources/js/pages/      Inertia pages, one per route
resources/js/components/storefront/   brand furniture — header, footer, cards,
                         ornaments, and the shared controls: button.tsx
                         (BrandLink/BrandButton), form.tsx (Field, Select),
                         reveal.tsx. ARCHITECTURE.md has the rules.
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
- **Storefront buttons go through `BrandLink` / `BrandButton`** and selects
  through `Select` (`components/storefront/`). Hand-written classes are how the
  same two buttons drifted into three heights and two shadows.
- **A field error renders as `role="alert"`.** Screen readers need it, and
  checkout finds the first one to scroll a rejected field into view.
- **No English prose inside a component.** Every customer-facing word comes
  from `lang/{ar,en}/storefront.php` through `t()`. A key can be written,
  translated and still never called — that shipped an English clause onto the
  Arabic shop grid. Grep `components/storefront/` and `pages/` for English.
- Motion is a named utility in `app.css`, never an inline keyframe, and
  everything is disabled under `prefers-reduced-motion`.

## Feature workflow

migration → model + enum → factory → Filament resource → storefront controller
→ `JsonResource` → `types/catalog.ts` → Inertia page → `lang/{ar,en}` strings →
tests → **live HTTP run against MySQL** → `composer test` → report.
