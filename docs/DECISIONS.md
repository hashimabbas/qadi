# Decisions

Why things are the way they are. Each entry is settled; reopen only on request.

### 1. Inertia storefront **and** Filament admin, not one or the other
The storefront has to look like a luxury house, which needs real control over
markup and motion. The back office has to be built quickly and be dull to use,
which is what Filament is for. The client's own framing: this is an
architectural decision, not a shortcut.

### 2. Product + variants, not flat products
One fragrance in 50 ml and 100 ml is one story and two SKUs. Flat products would
duplicate the name, the pyramid and the images, and would let the two drift apart.

### 3. Fragrance pyramid, olfactory family, occasion and gender
Chosen as the product vocabulary. **Concentration and longevity were explicitly
excluded** — do not add `edp`/`edt` or "lasts 8 hours" fields.

### 4. One dark theme, no toggle
A theme pair doubles every design decision and halves the care each gets. The
reference designs the client approved are dark. The Laravel appearance switcher,
its middleware, hook and settings page were deleted rather than left unused.

### 5. Arabic first in every bilingual editor
`App\Filament\Support\Translated` puts the Arabic tab first and makes Arabic the
required locale. The shop's customers read Arabic; English is the translation.

### 6. EGP with no fraction digits, Latin digits in Arabic
Perfume prices here are whole pounds; `.00` is noise. Arabic uses
`ar-EG-u-nu-latn` so the numerals stay Latin — Egyptian retail convention.
ICU puts a **non-breaking space** between currency and amount so a price never
wraps; assert the real character in tests.

### 7. Shipping fees in the database, not a config file
A courier's tariff changes without a deploy. 27 governorates with Arabic and
English names, fees and delivery windows, editable in Filament under *Shipping*.
There is deliberately **no delete action** — governorates are referenced by carts
and later by orders, so deactivating replaces deleting.

### 8. The cart quotes prices live; the order will freeze them
See `ARCHITECTURE.md`. A cart is a wish; an order is a record.

### 9. `->databaseTransactions()` on the Filament panel
Without it, a product form that failed on the second variant's duplicate SKU
left the product and the first variant committed while telling the editor it had
failed. Every create and update now runs in one transaction. A test asserts the
failed submission leaves **zero** rows.

### 10. `Translated` was hand-built
`filament/spatie-laravel-translatable-plugin` has no v5 release (2.x–4.x all
conflict with `filament/filament ^5.12`). The replacement is ~60 lines binding
fields to `"{$name}.{$locale}"` dot paths inside a `Tabs` component.

### 11. Listeners are registered explicitly
Event auto-discovery is **off** in this application. `MergeGuestCart` is wired in
`AppServiceProvider::boot()`. A listener left to be discovered simply never runs,
silently. Confirm with `php artisan event:list`.

### 12. Cairo as the Arabic default
`GE SS` is licensed and not served by Bunny. The client approved Cairo as the
default; `--font-arabic` still lists GE SS first so supplying the files is a
drop-in.

### 13. Panel access is role-gated and verification-gated
`User::canAccessPanel()` requires the `admin` panel, a verified email, and one of
`super-admin` / `admin` / `staff`. Create accounts with `php artisan qadi:admin`,
interactively.
