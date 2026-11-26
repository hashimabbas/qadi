# Architecture

## Stack

| Layer | Choice |
| --- | --- |
| Backend | Laravel 13 (PHP 8.3+; the dev machine runs 8.4 ZTS on Windows) |
| Storefront | React 19 + TypeScript over Inertia 3 |
| Build | **vite-plus** (`vp dev` / `vp build` / `vp check`), not stock Vite |
| Routes in JS | Laravel Wayfinder — generated *during* the Vite build |
| Admin | Filament **v5.12** |
| Database | MySQL 9 (`utf8mb4_0900_ai_ci`). **Tests run on SQLite `:memory:`** |
| Styling | Tailwind CSS v4 (`@theme`, `@utility`, `@custom-variant`) + shadcn/Radix |
| Media | `spatie/laravel-medialibrary` 11 |
| Roles | `spatie/laravel-permission` 8 |
| Translations | `spatie/laravel-translatable` 6 (JSON columns) |
| Fonts | Bunny Fonts via `laravel-vite-plugin/fonts` + the `@fonts` directive |

## Two front ends

```
                    ┌─────────────────────────────┐
  customer  ───────▶│ Inertia + React storefront  │──┐
                    └─────────────────────────────┘  │
                                                     ├──▶ Eloquent ──▶ MySQL
                    ┌─────────────────────────────┐  │
  staff     ───────▶│ Filament v5 admin  (/admin) │──┘
                    └─────────────────────────────┘
```

Shared below the surface: the same models, the same enums, the same money
formatter. Nothing in `app/Filament` is imported by the storefront and nothing
in `app/Http/Controllers/Storefront` is imported by the admin.

## Request flow, storefront

```
route (routes/web.php)
  └─ controller (app/Http/Controllers/Storefront/*)   validates, queries, no formatting
       └─ service (app/Services/*)                   business rules, when there are any
            └─ JsonResource (app/Http/Resources/*)   the ONLY model → JSON boundary
                 └─ Inertia page (resources/js/pages/*)
                      typed against resources/js/types/catalog.ts
```

`resources/js/types/catalog.ts` is the contract. When a resource changes shape,
that file changes in the same commit, or the page breaks silently in the browser
while every PHP test still passes.

## Data model

```
fragrance_families ──┐
                     ├──< products >──┬──< product_variants   (sku, size_ml, price, stock)
occasions >──────────┘                ├──< product_notes >──── fragrance_notes
                                      │     (layer: top|heart|base, sort_order)
                                      └──  media  (gallery, banner)

governorates ──< carts >──< cart_items >── product_variants
```

- **Product + variants**, not flat products: one fragrance, several bottle sizes,
  each with its own SKU, price and stock.
- **`product_notes` is a first-class model**, not a bare pivot. `layer` and
  `sort_order` live on the join, so the fragrance pyramid is ordered data.
- Translatable JSON columns: `products.{name,tagline,description,story,seo_*}`,
  and `name` on every taxonomy table and on `governorates`.
- `ProductVariant::$hidden = ['cost']` — cost price must never reach the browser.
- Slugs are filled from the English name by `App\Models\Concerns\HasAutoSlug`
  and **never rewritten** afterwards, so links survive a rename.

## Cart

`App\Services\CartService` owns every rule. Controllers only translate HTTP.

- A guest cart is a row keyed by a token in the session; a member cart is keyed
  by `user_id`. On login `App\Listeners\MergeGuestCart` folds one into the other
  and **sums** quantities rather than replacing them.
- **The cart stores no prices.** Every total is quoted live from the variant, so
  a week-old cart cannot carry a stale price. Price freezing belongs to the order
  at checkout — the record that must not change.
- `reconcile()` runs whenever the cart is read: if stock fell while the cart sat
  idle, quantities shrink or lines drop **and the customer is told while browsing**,
  not at payment.
- Shipping is `null`, not `0`, until a governorate is chosen. "Not chosen yet"
  and "free" must not read the same on the page.
- Cart line ids are sequential and guessable, so every mutation checks the line
  belongs to the caller's cart and 404s otherwise. A test guards this.

## Theme

One dark design. Brand tokens in `resources/css/app.css`:

| Token | Hex | Role |
| --- | --- | --- |
| `--color-midnight` | `#050d34` | Midnight Navy, the ground |
| `--color-royal` | `#153a67` | Royal Navy, depth and sections |
| `--color-gold` | `#c58f47` | Arabian Gold, the accent |
| `--color-champagne` | `#dec6ac` | highlights |
| `--color-burgundy` | `#5b0f1f` | rich accent |
| `--color-sand` | `#e8dcc7` | neutral text |

Type: **Archivo** (Latin), **Dancing Script** (display), **Cairo** (Arabic).
`--font-arabic` lists `GE SS Two`/`GE SS Text` first — the brand's licensed face.
Dropping those files in makes them take effect with no code change; until then
Cairo is the shipping default.

`:root` and `.dark` carry identical values so inherited shadcn `dark:` utilities
cannot drift. `@custom-variant rtl` / `ltr` handle direction; `:lang(ar)` swaps
the font stack.

The logo in `resources/js/components/brand/qadi-mark.tsx` was traced from the
designer's PDF with PyMuPDF (`get_svg_image(text_as_path=True)`) and split into
mark, wordmark and lockup. It renders a gold-foil gradient by default and
`currentColor` with `gradient={false}`.
