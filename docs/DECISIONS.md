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

### 18. English at the root, Arabic under `/ar`

`/shop` is English; `/ar/shop` is Arabic. Both are complete — this is which
one owns the bare address, not which one exists.

The language lives in the URL and nowhere else. A cookie-only switch would
serve two languages from one address: unshareable, unbookmarkable, and
indexable in only one of them. `SetLocale` still writes a locale cookie, but
nothing reads it, and nothing should without a reason: a root that answers
differently per visitor cannot be cached or crawled reliably.

Mechanically the storefront is registered twice, because an optional route
parameter only matches at the end of a URI (see TRAPS). The prefixed group's
names carry an `ar.` prefix and `App\Support\Locale::route()` resolves them,
so no controller knows the site is bilingual. One constant decides the whole
scheme — `SetLocale::DEFAULT`.

**This was the other way round until 2026-11-28**, when the client asked for
English at the root. What the swap cost, so nobody has to re-derive it:

- The old English URLs (`/en/shop`) are permanently redirected to the root,
  query string and all. That redirect is in `routes/web.php` and is expected
  to stay for as long as the old links do.
- **The old Arabic URLs cannot be redirected and were not.** `/shop` was
  Arabic and is English now; the old address and the new one are the same
  string, so there is no way to tell an old Arabic link from a new English
  one. Anything indexed in Arabic under the root simply answers in English
  from now on, and `/ar/shop` has to earn its ranking again. This is the real
  price of the swap and it is one-way — swapping back would cost it twice.
- A fragrance's **English** name is the required one in the admin now
  (`App\Filament\Support\Translated`), because a product with no English
  copy would render blank on the page the root serves. It was Arabic before.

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

### 20. The house's story is told in one place

`/about` does not repeat the story the home page already tells. It reads the
same `storefront.home.story` lines, so a client edit lands on both pages at
once and the two can never drift into two accounts of the same business.

What `/about` adds is what the brand book has and the home page has no room
for: the mission, the vision, the thinking behind the motto, and the mark.
That copy is the client's own, lifted from `qadi_pdf.pdf` and translated,
not written here — unlike the legal pages, which say so because they are a
draft.

The page therefore takes no props and is registered with `Route::inertia`. A
controller whose only statement is `Inertia::render` is a file to keep in step
for nothing; when `/about` needs data, it earns a controller then.

### 21. Shipping rates are the courier's, and a governorate the courier has not priced is not for sale

Every rate in `governorates` was invented until 2026-11-28 — a plausible
starting point put in before the shop had a courier. RN Express's tariff
(`trans_prices.pdf`) came in 25 to 50 EGP higher on every line, so each order
outside Cairo had been losing the shop money since the first one, silently:
nothing failed, nothing was logged, the figures were simply wrong.

Twenty-one governorates map to one band each and now carry the courier's
figure. Three do not, and they are different problems:

- **Cairo, Giza and Suez are priced by district.** The tariff charges 70 for
  central Cairo and Giza, 75 for outer Cairo, 80 for outer Giza, and puts Ain
  Sokhna — which lies inside Suez governorate — in the 160 band while Suez
  itself is 100. One number per governorate cannot say that, so they are left
  as they are until a zone field exists. The customer will pick their own zone
  from the tariff's own wording, which is the client's call (2026-11-28): the
  tariff never defines "outskirts", and the shop should not guess at an address
  it cannot see.
- **Matrouh, New Valley and North Sinai appear in no band at all.** They ship
  inactive rather than priced at a guess. An order the shop cannot cost is
  worse than an order it cannot take, and `is_active` already removes a
  governorate from both the checkout list and the request's validation, so no
  new mechanism was needed.

The quoted window is the tariff's in **working days**, not its headline hours.
The courier collects four days a week — Saturday, Sunday, Tuesday, Wednesday,
last pickup 5pm — so an order placed on Wednesday evening does not leave before
Saturday. "48 hours" is a promise that breaks itself once a week.

Existing databases were moved by a migration, not by the seeder: the seeder
deliberately never overwrites a rate, because the shop edits rates in the admin
and a seeder that clobbered them would undo that work on every deploy. The
seeder's own figures were updated too, so a fresh install starts correct.

`ShippingTariffTest` holds the tariff as assertions. It is meant to fail when
somebody edits a rate without the courier having changed one — the only way
this class of bug announces itself.

**Still open, and not this decision's to settle:** whether the customer pays
the courier's figure exactly or a margin over it, what the courier charges to
collect cash on delivery, and the three split governorates' zones.

### 22. A link in the storefront's furniture has to go somewhere

Found by driving the real routes rather than by a test, 2026-11-28. The header,
the footer and the home page's primary gold button carried hrefs that had never
had a route behind them:

| Linked from                    | Target            | What the customer got           |
| ------------------------------ | ----------------- | ------------------------------- |
| header nav, hero's gold button | `/collection`     | 404, in both languages          |
| footer, Service                | `/shipping`       | 404                             |
| footer, Service                | `/returns`        | 404                             |
| footer, Service                | `/orders/track`   | 404                             |
| footer, Shop                   | `?type=gift`      | the whole catalogue, unfiltered |
| footer, Shop                   | `?type=discovery` | the whole catalogue, unfiltered |

Nothing had ever failed. Every storefront test renders a page and reads its
props; not one of them followed a link, and the chrome is the only thing that
appears on all of it — which made these the most frequently shipped broken
links in the project. `ChromeLinksTest` is the guard: it walks every
destination the header and footer offer, in both languages, and asserts the
four unbuilt paths are still unbuilt, so the day one is built the test says so
rather than leaving its row pointed at a substitute.

Where they now point, and why:

- **`/collection` is gone from the navigation**, and the hero's button goes to
  `/shop`. The shop _is_ the collection — `shop.eyebrow` reads "The
  Collection", `shop.heading` "Every Fragrance". `nav.collection` and
  `footer.maison_collection` stay in both language files, commented, for the
  day a curated page exists.
- **Delivery and returns point at `/terms`**, which has a clause for each
  ("Delivery", "Cancelling and returning"). They deserve pages of their own;
  until then a page that answers the question beats a 404.
- **Tracking an order is out of the footer** until the customer account area
  exists — `ROADMAP.md` item 2.
- **The Gift Guide is out, and not because it 404'd.**
  `/shop?occasion=special` is a filter `ShopController` validates against the
  `occasions` table, and staff edit occasions in the admin: rename that slug
  and a link in the footer of every page starts bouncing customers back with
  "the selected occasion is invalid". The shop's own filter panel reads the
  occasions from the database, which is the only place that cannot fall out of
  step with them. A footer row is not worth a hidden dependency on an editable
  row.

The same pass took the telephone number out of the footer. It was
`+20 100 000 0000` — invented, and printed as fact on every page of the shop,
where a customer would have dialled it. The real one is still a blank the
client has to fill, and `/contact` already says so rather than guessing. The
social handles and `hello@qadi.com` are placeholders too, and now say so in a
comment.

### 23. A guest finds an order again with their phone number

A guest's confirmation page is proved in one of three ways: the token in its
URL, the session that placed it, or a signed-in customer's own `user_id`. All
three are losable in the normal course of things. `SESSION_LIFETIME` is 120
minutes, most buyers give no email (`BRIEF.md` 18), and closing the tab takes
the only copy of the link with it. The bug that prompted this was exactly that:
an order placed, the tab closed on purpose, and the order unreachable
afterwards — on a bank transfer, that means the buyer can no longer read the
account number or tell the shop the money has gone out. **The order dies.**

`/orders/track` takes a phone number. The order number is accepted and never
required: it is the half of the pair a customer who lost their link does not
have, and requiring it would turn away the very person the page exists for.
A match puts the order numbers in the session, so the pages open afterwards
with no token in the URL at all.

**The cost is real and was weighed.** Anyone who knows a number can see that it
has orders and open them — name, address, what was bought. The alternatives
were worse: an account forces registration on a shop whose whole checkout is
built for guests (`BRIEF.md` 17), and a code sent by SMS or WhatsApp needs a
gateway the shop does not have and the client has not paid for. What is paid
instead:

- the lookup is throttled per IP **and** per phone number, counted before the
  query so a miss costs an attacker exactly what a hit does;
- one message for every kind of failure, because a message that separated a
  wrong phone from a wrong order number would answer the question an
  enumerator is asking;
- the result list carries only the number, the date, the status and the total
  — `OrderSummaryResource`, deliberately thinner than `OrderResource`. The
  address and the bottles are behind a second, deliberate click.

If a WhatsApp sender ever arrives for the payment notices, a code on this page
is the first thing it should pay for.

### 24. A bag is remembered on the device, not just in the session

The bag's token lived in the session alone, and the session lasts two hours. A
guest who filled a bag at lunchtime and came back in the evening found it empty
while their `carts` row sat in the database untouched — the goods were there
and nothing knew whose they were. `CartService` now writes the same token to an
encrypted `bag_token` cookie and reads it when the session has none, seating it
back in the session on the way through.

Sixty days, not `forever`: a bag is a passing intention and the cookie
identifies a device rather than a person. Long enough for a customer waiting on
payday, short enough that a shared machine does not carry a stranger's bag
indefinitely. A token whose row has been pruned is ignored rather than adopted,
and signing in clears the cookie along with the session key — after the merge
it would be a second claim on a bag that now belongs to somebody.

### 25. Media is addressed relative to the host, not to `APP_URL`

**2026-12-13.** `config/filesystems.php` gives the public disk the URL
`/storage` rather than `APP_URL.'/storage'`.

The client opened the panel on `127.0.0.1:8000` while `APP_URL` says
`localhost:8000`, and every file in every uploader hung on "Loading":
the preview is fetched with XHR, that fetch was cross-origin, and no
CORS headers answer it. The storefront never noticed, because an `<img>`
loads across origins happily.

The cost is that nothing can hand out an absolute image URL any more —
an email with a bottle shot in it, an `og:image`, a feed. None exists
today, and when one does it builds its own absolute URL from the request
or from `APP_URL` at that point, which is the right place for the
decision anyway: only that caller knows which host the reader will use.

### 26. The newsletter signup came off the home page

**2026-12-14.** The home page closed on a "Join the House" block: an email
field, a Subscribe button, and a promise of "new arrivals and private events".
Behind it was `onSubmit={(event) => event.preventDefault()}` and nothing else —
no route, no controller, no table. A visitor typed their address, pressed the
button, and it went nowhere. `ROADMAP.md` carried this as an open question for
the client; the answer, given today, is that QADI has no mailing service to
post an address to.

So it is gone rather than wired to a `subscribers` table. Storing addresses
with no way to send to them collects personal data the house cannot use, and
the button would still be making a promise nobody is in a position to keep —
a form that lies to a visitor is worse than no form. The `home.newsletter.*`
keys are out of `lang/{ar,en}/storefront.php` too, so nothing is left to
mislead the next session into thinking the feature half-exists.

If the client signs up for a list later, this is a new build, not a revert: a
route, validation, a double opt-in, and the provider's API.

### 27. Image uploaders name their disk; the Filament default is left alone

**2026-12-14.** Each `SpatieMediaLibraryFileUpload` in the panel carries
`->disk('public')` — three in `ProductMedia`, one in `FragranceNoteForm`.

They had none, so Filament used `config('filament.default_filesystem_disk')`,
which is `env('FILESYSTEM_DISK', 'local')`, and `local` is
`storage/app/private`. Nothing serves that path. Six pictures the client
uploaded sat there returning 403 while the seeded ones, which take
media-library's own `public` default, rendered — so the bug could only
appear once somebody used the admin, which is the one path no seeder walks.

The one-line alternative was to set `filament.default_filesystem_disk` to
`public` and let every uploader inherit it. Rejected: that key also places
Filament's exports, and the orders table carries names, phone numbers and
street addresses. A config that makes images reachable should not quietly
make an export of customer data reachable too. Four explicit calls are more
to keep in step, and `MediaDiskTest` is what keeps them there — it drives
all four fields with the default forced back to `local`.

`qadi:rescue-media` repairs rows written before this. It moves the original,
re-points `disk` and `conversions_disk`, empties `generated_conversions` so
nothing is claimed before it exists, and regenerates. The private copy stays
until a human deletes it: the client cannot re-upload what a failed move
loses.

### 28. The campaign plate is shown whole, not cropped to a band

**2026-12-14.** `/products/{slug}` opens on the fragrance's `banner` when
it has one: centred, held to `max-w-[56rem]`, letterboxed into midnight,
and **not** cropped.

It had been sent to the browser and declared in `types/catalog.ts` since
the collection was added, and no component ever read it. The client
uploaded a wide campaign shot, the prop arrived, and the page dropped it
— found by grepping `resources/js/` for the word. A props test cannot
catch that shape of bug: the payload was correct the whole time.
`ProductBannerTest` asserts on the server-rendered `<img>` instead, and
tells the two apart by the slashes — the `data-page` JSON escapes them,
the markup does not.

**The first pass had it wrong, and the reason is worth keeping.** It went
up full-bleed under `object-cover` with `animate-pan`, the slow drift
written for the home page's field photograph. Then somebody opened the
file. The plate is not a photograph: it is a composed poster, 720×360,
carrying its own headline ("The Art Of Fragrance"), a strapline and three
captioned marks, all laid out inside a 2:1 frame. Covered into a 416px
band at desktop width it lost three fifths of its height — headline off
the top, marks off the bottom — and the pan then scaled and slid what was
left. The treatment was chosen for a kind of image the client had not
sent.

So: `object-contain`, no pan, and a width cap. The cap is the resolution
talking — at 720px wide the plate was being upscaled nearly threefold
across a desktop viewport and its headline went soft, which on a luxury
shop reads as a cheap print. Held near its own size it stays sharp, and
the midnight either side reads as deliberate matting.

Decorative (`alt=""`, `aria-hidden`), because the name it illustrates is
the `h1` immediately below — and because the plate's own words are
English, which must not be read aloud on the Arabic page.

**Two things this does not solve.** The plate's text is English and baked
into the pixels, so `/ar` shows an English headline; a second image per
locale is the fix, and it needs the client. And 720×360 is small for the
job even contained. Both are the client's to answer — `ROADMAP.md`.

The band carries `data-banner` purely as a test hook. The guard first
keyed on `animate-pan`, and the moment the plate stopped panning the test
went on passing while asserting nothing.

### 29. Six social accounts, labelled by country

**2026-12-14.** The footer carries two rows of three: Egypt, then Sudan,
each with Instagram, TikTok and Facebook. They replace two placeholders
that had pointed at `instagram.com` and `facebook.com` themselves.

The house runs a separate account per country — Sudan is where it began,
Egypt is where it trades — so six, not three. Egypt leads because this
shop ships inside Egypt only; a Sudanese visitor can follow the house but
cannot buy from it here.

**Labelled, not merged.** Six identical marks in one row would be six
coin tosses: the two Instagram handles differ by a single dot,
`qadifragrance` against `qadi.fragrance`, and nothing on the icon says
which is which. Each row is prefixed with its country, and every link's
accessible name is "QADI on :network, :country" — without it a screen
reader announces six links called "link".

**Share tokens stripped.** The URLs arrived with `igsi`, `_t`, `rdid` and
`share_url` parameters. Those are one-time values from whichever phone
copied the link; they expire, which would rot the link quietly, and they
say something about the person who shared rather than about the house.
Reduced to the canonical profile address. `SocialLinksTest` asserts none
came back.

**TikTok is drawn here.** Lucide dropped brand glyphs and keeps only
Instagram and Facebook; `components/storefront/social-icons.tsx` has the
third at the same weight.

**Not verified against the networks.** The handles are the client's word.
Nothing in the suite calls Instagram, TikTok or Facebook — it would be
slow, flaky, and would tell them whenever anyone ran the tests — so the
test asserts the links are rendered and spelled as given, not that the
accounts exist.

### 30. A customer with a foreign number is a customer

2026-12-15. `EgyptianPhone` accepted `01[0125]XXXXXXXX` and refused
everything else, including `+971501234567` — there was a test asserting the
refusal, named for it, green. It had looked like input validation. It was a
sales policy: a Sudanese buyer holding a Sudanese line could not finish a
checkout at a Sudanese house's shop, and the message they were given,
"Enter an Egyptian mobile number", told them the shop was not for them.
`BRIEF.md` 91 — "is the site for Egypt alone?" — had never been answered,
and the strict rule quietly answered it the wrong way.

The rule is now `App\Rules\MobilePhone`. What it refuses is a number
nobody could dial, never a number from elsewhere.

**Two stored shapes, and that is deliberate.** Egyptian numbers keep
`01XXXXXXXXX`; everything else keeps `+<code><number>`. A single E.164
column was the tidier answer and was not taken: `+201012345678` is not what
the courier's sheet says, not what a manager types into the admin's search
box, and a `LIKE` for `0101…` would stop finding its own orders. Nine in
ten numbers are Egyptian and the local shape is the one the shop reads in.

**A bare number with no country code is refused, and this is the one piece
of friction kept on purpose.** `0912345678` is an ordinary Sudanese mobile
and an ordinary Egyptian typo in the same ten digits; nothing distinguishes
them, and the shop guessing means a courier ringing a stranger. So the
checkout hint asks for the code before the field is typed in, in both
languages, rather than only the error asking after.

`MobilePhone::dialled()` is where a stored number becomes a dialling
string. `ContactMessage::whatsappUrl()` had built one by hand as
`'20'.ltrim($phone, '0')`, which is correct for every number the old rule
would accept and wrong for every number it would not.

### 31. Sudan is one destination, not eighteen states

2026-12-15, the client's instruction. The shop delivers to Sudan at a rate
of its own, and the states are not to be listed: one row for the country,
one fee, one window.

`governorates` therefore holds two kinds of row, told apart by a new
`country` column, and `App\Enums\ShippingCountry` is the closed list of
what may go in it. The enum is not a free-text field on purpose — a country
has to be named in Arabic and English before it can appear in a select, and
a translated name cannot come from something staff type.

**The table keeps its name.** `shipping_destinations` is what it now holds,
and renaming it would move `governorate_id` on every order ever placed and
rewrite nine files to buy what a column already bought. The lie is in one
table name, documented here, instead of in a migration that touches live
orders. The _user-facing_ words were changed instead: the field reads
"Governorate or country", the admin lists "Destinations", and the Inertia
prop is `destinations`.

**The select groups by country.** Ungrouped, "Sudan — EGP 500" sat in a
list of governorates and read as one of them. `Governorate::scopeActive()`
orders by country first so `DestinationOptions` folds rather than sorts,
and with a single country no `optgroup` is drawn at all — Egypt-only shops
see exactly the markup they saw before.

**It ships switched off.** The client had no rate for Sudan when this was
built, and `GovernorateSeeder` has refused to invent one since the day
Matrouh and New Valley were left unlisted: an order the shop cannot cost is
worse than an order it cannot take. One toggle and one number in the admin
list it, with no deploy. The delivery window is the client's to set there
too — they asked for it that way.

**Cash on delivery stays available.** Asked directly whether a Sudanese
order may be paid in cash, the client said both methods apply everywhere.
Nothing filters payment methods by destination, and
`ShippingDestinationTest` pins that, so the day it changes it changes on
purpose. The charge is in EGP wherever the order goes — the shop has one
currency, `DECISIONS.md` 3.

**One builder, not two.** The cart and the checkout each assembled this
list in a private method of their own. They had to agree and nothing made
them; `App\Http\Resources\ShippingDestinationResource` is now the only
place a destination becomes JSON, which is the house rule anyway.

### 32. The cart is a cart: the standard glyph, and the word beside it

2026-12-15, the client's report. Customers were not finishing orders
because they did not know the order continues from the corner of the
header. Three things were wrong at once, and only the first was visible.

**The glyph.** `ShoppingBag` is a handbag with a handle, and at 18px in a
dark header it reads as a briefcase. `ShoppingCart` — the trolley with two
wheels — is the one shape a shopper recognises without being taught, which
is the whole argument for it. Swapped everywhere it was drawn: the header,
the bag bar, the cart page's two.

**The word.** An icon asks the customer to recognise it; a word does not.
Once the cart holds something the header pill is labelled "Cart" / "السلة"
beside the count, on `lg` and up where the row has space for it. Empty, it
stays a quiet glyph — a standing invitation to nothing is noise, which is
the same reason `BagBar` draws nothing on an empty cart.

**The vocabulary.** The storefront said "bag" and "الحقيبة" throughout.
"Bag" is a luxury-house convention and defensible in English; «الحقيبة» is
not what an Arabic shopper calls it, and the client's own word, twice over,
was «السلة». One concept now has one word in each language, and it is the
word on the glyph: cart, السلة. If the house prefers "Bag" in English it is
one key — `storefront.nav.cart` — and the Arabic should stay as it is
regardless.

**The toast.** "Added to your bag." names what happened and not what the
customer must now do. It reads "Added to your cart. Open the cart to
complete your order." and carries a button to the cart in the page's own
language — `Locale::route()`, because an Arabic reader sent to `/cart`
lands back in English. The toast is gone in four and a half seconds, so
the button is a shortcut and never the only way onward: the bag bar on a
phone, the notice under the add button on a product, and the labelled pill
all still say the same thing.

**What was not renamed.** `bag-bar.tsx`, `BagLine`, `add_to_bag`, `in_bag`:
the files and keys keep their names. Renaming them would touch every page
that imports them to change nothing a customer sees, and `go_to_bag` is
already read in two languages by tests that would all move with it.

### 33. The tab carries the house's mark, not the framework's

2026-12-15, the client's report. Three weeks of a shop whose tab showed
Laravel's logo and the word "Laravel" — `APP_NAME` was never changed from
the starter kit's default, `VITE_APP_NAME` inherits it, and `public/` still
held the three icons the kit ships. None of it is visible from inside a
page, which is why nothing caught it: every test asserted on what a page
renders, and this is the part of the window the page does not draw.

**The artwork is the component's own paths.** `public/favicon.svg` is the
same `QadiMark` the header draws, lifted from
`components/brand/qadi-mark.tsx` with its transforms intact, over the
brand's midnight navy and in the brand's foil gradient. Not a redraw and
not a trace: if the designer's mark changes, both change from one source.

The raster sizes — `favicon.ico` at 16/32/48, `apple-touch-icon.png`,
`icon-192`, `icon-512` and the 1200×630 card — were rendered from those
same paths by a script written for the job, kept in the session's scratch
directory rather than the repository: it is a one-off, and a build step
nobody will run again is a build step that rots. Re-render by hand if the
mark is ever reissued.

**A shared link now has something to show.** An Inertia page gives a
crawler almost nothing — the markup is a mount point — so a link to the
shop rendered as a bare URL. The head carries `og:` and `twitter:` tags, a
description in the page's own language, and the card. The description is a
`lang/` key and not the home page's copy: the home page's lines are written
to be read under a heading, and this one is read alone beside the name.

**`site.webmanifest`** is there so a phone that saves the shop to its home
screen gets the mark and the navy, instead of a screenshot.

**Two tabs, not one — and the second was the one in the screenshot.**
Filament renders its own layout and emits **no** icon link at all unless a
panel names one, so the back office fell back to whatever `/favicon.ico`
the browser was holding. The panel names it now, and carries the wordmark
above its sidebar instead of the brand name set in the panel's own type.

**A favicon is cached harder than anything else a browser keeps.** The
files were replaced, the server served the new ones, and the tab went on
drawing Laravel's mark, because nothing in the URL had changed. Every icon
URL carries `?v=`, raised by hand in `App\Support\Brand::VERSION`, which
is the only thing that makes a browser look again. Root-relative, not
built from `APP_URL`, for the reason the public disk's URLs are — see
`config/filesystems.php`.

What this does not do is give each page its own `og:image` — a bottle's
picture when a product is shared would be better, and it needs the image
URL plumbed through the page props. Worth doing; not done here.

### 34. Who may open which screen: permissions, not role names

2026-12-16, the client's ask — staff accounts, and the screens each of
them may reach. The panel already had three role names and one gate:
`User::canAccessPanel` let `super-admin`, `admin` and `staff` in and
turned everybody else away. Past that door every screen was open to all
three, including the one holding the bank account customers transfer to.

**Two grants per screen, and no more.** `App\Enums\PanelArea` is the list
of screens; each has `area.view` (open it) and `area.manage` (change what
is on it). Twenty permissions for ten screens. Finer grain — a separate
grant for cancelling an order, say — is a promise the client would have to
keep track of, and a permission nobody can explain is one staff work
around. The enum is the only place a permission name is spelled, which is
the only thing standing between `orders.manage` being granted and
`order.manage` being checked.

**The checks live in policies, not on the resources.** Filament's
`Resource::canViewAny()` is consulted when the sidebar is built, and
`ListRecords` authorises itself through `getViewAnyAuthorizationResponse()`
— which does not consult it. A `canViewAny()` on a resource therefore
hides the navigation item and leaves the URL open. `App\Policies\
PanelPolicy` is one abstract class the model policies extend with nothing
but their `PanelArea`, and Filament finds them by Laravel's own
convention. The exception is the role editor: its model is the permission
package's, so `AppServiceProvider` names that policy by hand — Laravel
only discovers policies for models under `App\Models`.

**The super-admin is past every permission check, by definition.**
`Gate::before` answers true for it — but only for the twenty names in
`PanelArea`. A blanket `true` was written first and it was wrong: it also
answered `delete` on the owner's own account and on the role the seeder
needs, so the integrity guards below were bypassed for exactly the person
most able to lock the shop out of itself. Those guards are not about rank.

**What the roles mean out of the box.** `super-admin` is the owner, and
holds all twenty as a record of intent — the grants are there so that a
screen added next month is never one the owner is locked out of until
somebody ticks a new box. `admin` is a manager: everything except writing
roles, because writing roles is writing one's own reach. `staff` work the
two queues — orders and enquiries — and read the catalogue without
editing it; deliberately no payment settings, which is the bank account.

**The guards that apply to everybody.** A super-admin's account answers
only to another super-admin, or an account holding `staff.manage` could
set the owner's password and sign in as him — an escalation in which every
individual step is permitted. Nobody deletes their own account. Nobody
edits their own roles. The three shipped roles cannot be renamed or
deleted, because `RoleSeeder`, `qadi:admin` and `User::ADMIN_ROLES` all
name them. A role somebody is still wearing cannot be deleted either: it
would take their access away with nothing to say so.

**Admission is a permission, not a list of names.** `canAccessPanel` now
asks whether the account holds any `*.view`, so a role invented in the
panel — `packer`, with orders alone — works, and a role stripped of every
screen cannot sign in. That is the only honest reading of an empty role.
`ADMIN_ROLES` survives as the names the application itself ships and
protects, not as the guest list.

**The dashboard is not gated; its figures are.** A role locked out of the
landing page is a role that cannot sign in at all, so `/admin` opens for
anybody admitted. The three widgets on it count orders, and a widget has
no model and so no policy — each asks for `orders.view` itself.

**The first account comes from a seeder.** `SuperAdminSeeder`, reading
`config/qadi.php`: on the live host there is no terminal to run
`qadi:admin` in. With no password configured it generates one and prints
it once; a default written into this repository would be the shop's front
door, in a public git history. Run twice it promotes and does not reset,
because promoting an account somebody already signs in with is the normal
case.
