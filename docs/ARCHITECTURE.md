# Architecture

## Stack

| Layer        | Choice                                                                   |
| ------------ | ------------------------------------------------------------------------ |
| Backend      | Laravel 13 (PHP 8.3+; the dev machine runs 8.4 ZTS on Windows)           |
| Storefront   | React 19 + TypeScript over Inertia 3                                     |
| Build        | **vite-plus** (`vp dev` / `vp build` / `vp check`), not stock Vite       |
| Routes in JS | Laravel Wayfinder — generated _during_ the Vite build                    |
| Admin        | Filament **v5.12**                                                       |
| Database     | MySQL 9 (`utf8mb4_0900_ai_ci`). **Tests run on SQLite `:memory:`**       |
| Styling      | Tailwind CSS v4 (`@theme`, `@utility`, `@custom-variant`) + shadcn/Radix |
| Media        | `spatie/laravel-medialibrary` 11                                         |
| Roles        | `spatie/laravel-permission` 8                                            |
| Translations | `spatie/laravel-translatable` 6 (JSON columns)                           |
| Fonts        | Bunny Fonts via `laravel-vite-plugin/fonts` + the `@fonts` directive     |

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

## Storefront UI layer

Below the pages there is a small amount of shared furniture, and it is shared
on purpose: the same two buttons had been written out by hand in six places and
drifted into three heights, two shadows and only one with the gold sweep.

| File                                     | What it owns                                               |
| ---------------------------------------- | ---------------------------------------------------------- |
| `components/storefront/button.tsx`       | `BrandLink` / `BrandButton` — the gold and ghost buttons   |
| `components/storefront/form.tsx`         | `inputClass`, `fieldClass`, `Fieldset`, `Field`, `Select`  |
| `components/storefront/ornaments.tsx`    | `GoldDivider`, `Eyebrow`, `LatticeBackdrop`, `LightShaft`  |
| `components/storefront/product-card.tsx` | the catalogue card and its loading `ProductCardSkeleton`   |
| `components/storefront/reveal.tsx`       | `Reveal` — scroll-triggered entrance                       |
| `components/storefront/site-header.tsx`  | the header, its drawer, the bag badge, the language switch |
| `components/storefront/site-footer.tsx`  | the footer and every path it advertises                    |
| `components/brand/qadi-mark.tsx`         | the logo, traced from the designer's PDF                   |

Rules that hold the layer together:

- **A button goes through `BrandLink` or `BrandButton`**, and a `<select>`
  through `Select`. Writing the classes out again is how they drifted.
- **`Select` wraps a native `<select>` on purpose.** On a phone it opens the
  system picker, which beats any list this shop could draw, and the
  governorate list is long. What it replaces is only the chrome: a native
  select draws the system's arrow and an `<option>` inherits the operating
  system's menu colours rather than the page's.
- **A field error is a `role="alert"`.** It is what a screen reader needs, and
  it is also how `checkout/index.tsx` finds the first rejected field to scroll
  to — Inertia does not scroll on a failed request, by design.
- **`Reveal`'s resting state is the visible one.** It renders with no
  `data-revealed` attribute and only hides anything once it is running on the
  client, so the server's HTML — and a page whose bundle failed — shows
  everything. It uses a layout effect so nothing flashes between hydration and
  the observer attaching, and it respects `prefers-reduced-motion`.
- **Focus is one gold ring**, declared once on `:focus-visible` in the base
  layer. Almost every control sets `outline-none` and repaints focus as a
  border colour that is nearly invisible on midnight; a `<Link>` got nothing.
- **Every path in the header and footer has a test.** `ChromeLinksTest` fetches
  each one in both languages. Six of them pointed at nothing for weeks, because
  no test had ever followed a link — `DECISIONS.md` 22, `TRAPS.md`.

Motion lives in `resources/css/app.css` as named utilities — `animate-rise`,
`animate-float`, `animate-pan`, `animate-pop`, `reveal`, `skeleton` — and all
of it is disabled under `prefers-reduced-motion`.

## Data model

```
fragrance_families ──┐
                     ├──< products >──┬──< product_variants   (sku, size_ml,
                     │                │      price, box_price, stock)
occasions >──────────┘                ├──< product_notes >──── fragrance_notes
                                      │     (layer: top|heart|base, sort_order)
                                      └──  media  (gallery, banner)

governorates ──< carts >──< cart_items >── product_variants
             │              (with_box)
             └──< orders >──< order_items >── (variant, nullable)
                                 frozen: name, sku, size, box, price

settings  (key → json: bank account, WhatsApp number, hold window)
```

- **Product + variants**, not flat products: one fragrance, several bottle sizes,
  each with its own SKU, price and stock.
- **The gift box is a second price on the size**, not a product and not an
  add-on line. `product_variants.box_price` is the _whole_ price with the box,
  so no edit to `price` can leave a stale surcharge behind; `null` means this
  size is not sold boxed, and the storefront then offers no box choice at all.
  A product carries three image slots — `gallery` (bare bottle, the first is
  the catalogue thumbnail), `box` and `extra`, both single-file and optional.
  The product page's gallery entries are tagged `kind`, so ticking the box
  jumps to the picture of what is actually being bought.
- **`product_notes` is a first-class model**, not a bare pivot. `layer` and
  `sort_order` live on the join, so the fragrance pyramid is ordered data.
- Translatable JSON columns: `products.{name,tagline,description,story,seo_*}`,
  and `name` on every taxonomy table and on `governorates`.
- `ProductVariant::$hidden = ['cost']` — cost price must never reach the browser.
- Slugs are filled from the English name by `App\Models\Concerns\HasAutoSlug`
  and **never rewritten** afterwards, so links survive a rename.

## Cart

`App\Services\CartService` owns every rule. Controllers only translate HTTP.

- A guest cart is a row keyed by a token in the session **and in an encrypted
  60-day `bag_token` cookie**; a member cart is keyed by `user_id`. The session
  is the fast path and the cookie is the cold start — without it a bag died
  with the 120-minute session while its row sat in the database
  (`DECISIONS.md` 24). On login `App\Listeners\MergeGuestCart` folds one into
  the other, **sums** quantities rather than replacing them, and clears both
  copies of the token.
- **The cart stores no prices.** Every total is quoted live from the variant, so
  a week-old cart cannot carry a stale price. Price freezing belongs to the order
  at checkout — the record that must not change.
- `reconcile()` runs whenever the cart is read: if stock fell while the cart sat
  idle, quantities shrink or lines drop **and the customer is told while browsing**,
  not at payment.
- Shipping is `null`, not `0`, until a governorate is chosen. "Not chosen yet"
  and "free" must not read the same on the page.
- **Boxed and bare are separate lines.** The unique key is
  `(cart_id, product_variant_id, with_box)`: they cost different amounts and are
  removed independently. If the box is withdrawn while a bag sits, `reconcile()`
  drops the line rather than quietly charging the bare price.
- Cart line ids are sequential and guessable, so every mutation checks the line
  belongs to the caller's cart and 404s otherwise. A test guards this.

## Orders

An order is the one thing in this project that must never change. Every price,
name, size, box choice and fee is **copied onto it** at purchase; nothing on
the confirmation page or in the admin reads the catalogue. `order_items`
references its variant for stock and for "order it again", but a fragrance
deleted next year must not blank out a line on this year's order, so the
reference is nullable and nothing is displayed through it.

- `OrderService::place()` is the authority on stock: it locks the variant rows,
  checks them again, decrements, and refuses the whole order rather than
  shipping a short one. The cart's `reconcile()` only warns a browsing
  customer. A bag that changed while the checkout form was open is sent back to
  the cart — quietly placing a smaller order would be a different deal.
- **Destinations.** `governorates` holds everywhere the shop delivers: Egypt
  governorate by governorate, because the courier prices it that way, and a
  whole country at one flat rate otherwise — Sudan, so far, marked by the
  `country` column (`App\Enums\ShippingCountry`). The select groups on it.
  `ShippingDestinationResource` is the only place one becomes JSON, for both
  the cart and the checkout. `DECISIONS.md` 31.
- **Guest checkout.** No account; the order carries its own copy of who to
  deliver to. The phone is required and normalised by `App\Rules\MobilePhone`
  so one customer is not three to a search box: Egyptian numbers to
  `01XXXXXXXXX`, anything else to `+<code><number>`. A foreign number is a
  customer, not an error — `DECISIONS.md` 30. Email is optional, so the confirmation
  page has to stand alone: it is reachable by the UUID token in its URL, by a
  signed-in owner, or by the session having proved itself — and is a **404** to
  anyone else, because order numbers are sequential and confirming one exists
  is itself an answer.
- **`App\Support\PlacedOrders`** is that proof: the session's list of order
  numbers it may read. `CheckoutController` writes it when an order is placed
  and `OrderLookupController` writes it when a phone number finds one, and both
  read it through the same class — two spellings of the session key is a bug
  nobody sees until a customer cannot open their own order.
- **`/orders/track`** is how a guest gets back to an order whose link is gone:
  a phone number, the order number optional. It is the one public endpoint that
  reads somebody's record rather than writing a new one, so it is throttled per
  IP and per phone, gives one message for every kind of miss, and lists only
  `OrderSummaryResource` — number, date, status, total, item count.
  `DECISIONS.md` 23 has the trade-off in full.
- **Two payment methods** (`DECISIONS.md` 14). Cash is marked paid when the
  order is delivered, which is the only moment that can know. A bank transfer
  holds stock until `payment_due_at`, the buyer sends the notice to WhatsApp,
  and a human accepts or rejects it — `qadi:expire-orders` cancels the ones
  nobody confirmed and puts the bottles back.
- `OrderStatus::nextStates()` makes the track one-way. Mistakes are fixed with
  a new order, not by rewinding one that already moved stock.

## Back-office access

`App\Enums\PanelArea` lists the panel's screens and is the only place a
permission name is written: `area.view` opens a screen, `area.manage`
changes what is on it. `App\Policies\PanelPolicy` turns those two names
into Laravel's policy methods and every model policy extends it, declaring
only its area; the role editor's policy is registered by hand in
`AppServiceProvider` because its model belongs to the permission package.

Nothing is authorized on a Filament resource. `Resource::canViewAny()` is
consulted when the sidebar is built and **not** when the page authorises
itself, so a check written there hides the link and leaves the URL open —
`TRAPS.md`.

Admission to the panel is holding any `*.view`, not a role name
(`User::hasBackOfficeAccess`), so a role created in the panel works and a
role stripped of every screen cannot sign in. `super-admin` is let past
every permission check by a `Gate::before` limited to those twenty names;
the guards that keep somebody from deleting their own account, or the role
the seeder needs, are policy rules and apply to it too. `DECISIONS.md` 34.

A page has no model and so no policy: `ShopSettings` checks in
`canAccess()` and again in `save()`, since a Livewire method is callable
by name from the browser. The dashboard's three widgets ask for
`orders.view` in `canView()`.

## Language

The storefront is bilingual in the URL: English at the root, Arabic under
`/ar` (`DECISIONS.md` 18 — it was the reverse until 2026-11-28). `SetLocale`
reads which of the two route groups matched and sets the application locale.
It also drops a year-long locale cookie, which nothing reads: the root answers
in English for everyone, which is what keeps it cacheable.

- **Server strings** live in `lang/{ar,en}` as they always have — the cart's
  toasts, the catalogue's size label, the gift-box label on an order line.
- **Validation messages**: `lang/ar/validation.php` covers the rules the
  storefront's forms use, plus Arabic field names. It is a trimmed file on
  purpose; missing keys fall back to English one key at a time. Without it an
  Arabic form answers half in English — see TRAPS.
- **UI strings** live in `lang/{ar,en}/storefront.php` and are shared whole as
  an Inertia prop. React reads them through `useTranslations()`:
  `t('cart.total')`, `choice('shop.results', n)` for counts (Arabic has four
  plural forms), and `url('/shop')` for every internal link, which prefixes
  `/ar` when Arabic is being read.
- **Server-side URLs** go through `App\Support\Locale::route()`, because the
  Arabic routes carry `ar.`-prefixed names. A bare `route('cart')` would send
  an Arabic reader back into English.
- **An order records the locale it was placed in**, so a queued email renders
  in the right language long after the request is gone and staff know which
  language to open a phone call with.
- `dir` and `lang` on `<html>` come from the locale, `:lang(ar)` swaps in the
  Arabic font stack, and layout uses logical properties (`ps`/`pe`/`start`/
  `end`) so RTL needs no mirrored stylesheet.

The **admin panel stays English**: `SetLocale` is only on the storefront
routes, so Filament keeps the application default.

## Theme

One dark design. Brand tokens in `resources/css/app.css`:

| Token               | Hex       | Role                           |
| ------------------- | --------- | ------------------------------ |
| `--color-midnight`  | `#050d34` | Midnight Navy, the ground      |
| `--color-royal`     | `#153a67` | Royal Navy, depth and sections |
| `--color-gold`      | `#c58f47` | Arabian Gold, the accent       |
| `--color-champagne` | `#dec6ac` | highlights                     |
| `--color-burgundy`  | `#5b0f1f` | rich accent                    |
| `--color-sand`      | `#e8dcc7` | neutral text                   |

Type: **Archivo** (Latin), **Dancing Script** (display), **Cairo** (Arabic).

Cairo sits in _every_ stack, immediately behind the Latin face it partners — a
browser falls back per glyph, so Latin still renders in Archivo or Dancing
Script and only the Arabic characters, which neither face can draw, reach
Cairo. Without that, an element carrying `font-sans` or `font-display` on an
Arabic page fell past both faces to whatever the operating system calls a sans.

The brand book specifies the licensed **GE SS** face for Arabic, and it is
deliberately **not** in any stack: the files are not in the project, and naming
it would hand the page to a private copy on one visitor's machine while
everybody else read Cairo. When the licensed files arrive, add an `@font-face`
and put GE SS first — that is a code change, not a drop-in.

`:root` and `.dark` carry identical values so inherited shadcn `dark:` utilities
cannot drift. `@custom-variant rtl` / `ltr` handle direction; `:lang(ar)` swaps
the font stack.

The logo in `resources/js/components/brand/qadi-mark.tsx` was traced from the
designer's PDF with PyMuPDF (`get_svg_image(text_as_path=True)`) and split into
mark, wordmark and lockup. It renders a gold-foil gradient by default and
`currentColor` with `gradient={false}`.
