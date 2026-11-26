# Roadmap

Status as of **2026-11-26**. Keep this file honest: it is the first thing read
each session, and a wrong line here costs more than a missing one.

---

## Start here, next session

**Next phase: checkout and orders.** Nothing is started.

1. `orders` + `order_items` migration. The order **freezes** unit price, product
   name, size and the shipping fee at the moment of purchase — an order is a
   record and must not change when a price does.
2. Delivery address (name, phone, governorate, city/area, street, notes) with
   Egyptian phone validation.
3. Stock decrement on order placement, inside a transaction, with a final stock
   check — the cart's `reconcile()` is advisory, the order is authoritative.
4. **Cash on Delivery first**: it needs no external integration, so the whole
   order pipeline can be proven before a gateway is involved.
5. Then Paymob, then Fawry, then Stripe for international cards. All four were
   agreed with the client.
6. Order confirmation page, bilingual order emails, and a Filament *Orders*
   resource with status transitions.

The Checkout button in `resources/js/pages/cart/index.tsx` is **deliberately
disabled** with the title "Checkout opens once payment is connected". Enabling it
is the last step of this phase, not the first.

### Known gaps, independent of the next phase

- **The storefront UI is English-only.** The data layer is fully bilingual, `dir`
  and `:lang(ar)` are wired, and `lang/{ar,en}` exist — but the header's
  `LanguageSwitch` is non-functional markup and page copy is hard-coded English.
  A locale route/middleware + `__()` on the pages is a phase of its own.
- **GE SS Arabic font files** have not been supplied. Cairo is the default and
  `--font-arabic` lists GE SS first, so dropping the files in is a no-code change.
- **No admin user exists on the dev machine** until someone runs
  `php artisan qadi:admin`.

---

## Done

### Phase 0 — install and brand foundation
- Fixed the broken install (`APP_URL`, `ext-intl`, `DB_CONNECTION`); see TRAPS.
- The brand identity read off the client's PDF: colours, type, mission, voice.
- One unified dark theme; Laravel's appearance switcher removed entirely.
- The logo traced from the designer's PDF into `brand/qadi-mark.tsx`.
- RTL/LTR plumbing: `dir` by locale, `@custom-variant rtl`, Arabic font stack.

### Phase 1 — catalogue data model
- `fragrance_families`, `fragrance_notes`, `occasions`, `products`,
  `product_notes`, `product_variants`, all translatable text in JSON columns.
- `Gender` and `NoteLayer` enums; `HasAutoSlug`; media collections and conversions.
- Factories for every model, with `draft()`, `featured()`, `onSale()`,
  `outOfStock()` states.

### Phase 2 — Filament admin (`/admin`)
- Brand-coloured dark panel, `databaseTransactions()`, role + verification gate.
- Fragrances resource: 5 tabs (details, pyramid, sizes & pricing, images,
  publishing), bilingual tabs on every text field, notes repeater ordered on the
  join, variants repeater with a cross-row duplicate-SKU rule.
- Taxonomy resources (families, notes, occasions) and the governorates resource.
- `php artisan qadi:admin` and `RoleSeeder` (`super-admin`, `admin`, `staff`).

### Phase 3 — public catalogue
- Home page (hero, story, featured collection, pillars, newsletter).
- `/shop`: search, family / gender / occasion / price / in-stock filters, four
  sorts, pagination, partial reloads that preserve scroll and state.
- `/products/{slug}`: gallery, size picker, live price, fragrance pyramid, story,
  related fragrances.
- `Money`, `TranslatedSearch`, three `JsonResource`s, `types/catalog.ts`.

### Phase 4 — cart and Egyptian shipping
- Guest cart by session token, member cart by user, merged on login with
  quantities summed.
- Live price quoting, `reconcile()` on every read, max 10 per line, stock clamping.
- 27 governorates seeded with Arabic and English names, tiered fees
  (Cairo/Giza 50 → frontier 120 EGP) and delivery windows, editable in Filament.
- `null` shipping until a governorate is chosen; ownership-checked line mutations.
- Cart badge in the header via a lazy Inertia prop.

**Test suite at the end of phase 4: 105 tests, 661 assertions, green.**
PHPStan clean, Pint clean, `tsc --noEmit` clean, `vp check` clean, `vp build` passing.

---

## Later

- Customer account area: order history, tracking, saved addresses, wishlist.
- Admin: orders, stock reports, sales dashboard.
- Discount codes and gift notes.
- SEO: sitemap, structured data, per-locale meta from the existing `seo_*` columns.
- Transactional email templates in both languages.
