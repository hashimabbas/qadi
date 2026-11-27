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
English names, fees and delivery windows, editable in Filament under _Shipping_.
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

### 14. Two payment methods, and no gateway — **supersedes the four-method plan**

The client has **no payment gateway**. Paymob, Fawry and Stripe were written
down early from a stack conversation, not from the client; the client's answer
on 2026-11-27 was cash on delivery, or a bank transfer they check by hand. Build
those two. `orders.payment_method` stays an enum so adding a gateway later is a
migration and a controller, not a reshaping of the orders table.

### 15. A bank transfer is accepted by a human, never by the software — and the proof arrives on WhatsApp

The buyer sends the bank app's notice, or the counter receipt, to the shop's
**WhatsApp**, not to an upload form. Hashim's call on 2026-11-27, and the right
one at this scale: both sides already live in WhatsApp, the manager gets it on
the phone they already carry, and the shop stops holding strangers' banking
documents on a server it would have to secure, back up and eventually delete.

What the software still owns is the **decision**, because that is the part a
dispute turns on:

- The order waits in `awaiting_payment` and the confirmation page carries the
  order number, the amount, the bank details, and a prefilled `wa.me` link —
  the message is written for the buyer, who only attaches the picture. The
  order number in that message is what matches a chat to a row; without it,
  matching is guesswork by the second week.
- The manager records the transfer reference, the amount received, and accept
  or reject, against the order. Who decided and when is stored. The image stays
  in the chat.
- **No rule that auto-accepts a payment may ever be added.** A receipt is a
  picture; it proves nothing. This holds whatever channel it arrives on.
- The hold window still applies: stock is reserved while the order waits, so it
  expires (48h, pending the client's answer) and releases.
- The WhatsApp number is a **setting in the database**, bilingual message
  template included. It will change.

The trade accepted knowingly: evidence lives on a phone, not in the system, and
the flow has one person in it. If a second member of staff appears, or volume
makes the chat unsearchable, the upload path comes back — so keep the order's
payment proof a _nullable_ relation, and do not build the uploader before then.

### 16. SKUs are generated, not demanded

The client keeps no SKUs and no barcodes. The column stays — an order line must
name exactly what was bought — but it is filled as `QD-<slug>-<size>` on save
and may be edited, never required. Barcode remains optional and empty.

### 17. Sudan is a market, not a delivery destination

The house sells in Sudan from one physical shop and ships nowhere outside Egypt.
The storefront therefore takes Egyptian addresses only, prices in EGP only, and
has no country selector. This is a business fact, not a limitation to design
around; revisit only if the client starts shipping.

### 18. Arabic at the root, English under `/en`

The shop's customers read Arabic, so Arabic is the site and English is the
translation — the same ordering the brand book and the admin's bilingual tabs
already use. `/shop` is Arabic; `/en/shop` is English.

The language lives in the URL and nowhere else. A cookie-only switch would
serve two languages from one address: unshareable, unbookmarkable, and
indexable in only one of them. The cookie that `SetLocale` does set decides
nothing except which language a returning visitor gets at `/`.

Mechanically the storefront is registered twice, because an optional route
parameter only matches at the end of a URI (see TRAPS). The English group's
names carry an `en.` prefix and `App\Support\Locale::route()` resolves them,
so no controller knows the site is bilingual.

### 19. React reads strings from one shared bundle, not from props per page

`lang/{ar,en}/storefront.php` is sent whole as a shared Inertia prop and read
through `useTranslations()`. The alternative — each controller passing the
strings its page happens to use — drifts the moment a component moves, and
makes a shared component impossible to translate without touching every
controller that renders it.

Sentences keep Laravel's `:name` placeholders rather than being glued together
in JSX: word order differs between the two languages, and a sentence built from
three JSX fragments cannot be reordered by a translator. Counts go through
`choice()`, which knows Arabic has four plural forms where English has two.
