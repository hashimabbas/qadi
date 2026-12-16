# Roadmap

Status as of **2026-12-16**. Keep this file honest: it is the first thing read
each session, and a wrong line here costs more than a missing one.

---

## Start here, next session

> ### The shop is live
>
> **`https://qadi-perfumes.com`, 2026-12-15.** The client uploaded it from the
> bundle built on the dev machine; no session has ever had access to the host.
> The storefront, the admin, the catalogue, the pictures and `/shop` all work
> there, confirmed by the client.
>
> Run `php artisan qadi:preflight` **on the host** before believing anything
> about it. `docs/DEPLOY.md` is the whole procedure; `TRAPS.md` has the two
> things that broke on the real host and could not break here — `ext-intl`
> off, which takes down `/shop` alone, and a storage symlink made in the
> app's own `public/` while the host serves `public_html`.
>
> **Left with the client:** the two cron lines (`schedule:run`, and
> `queue:work --stop-when-empty`, without which an uploaded picture never
> gets its resized copies), a look at the live site with their own eyes, and
> a test order deleted so the first real one is QD-10001.
>
> **A change deployed later** is: build here, upload the changed files **with
> `public/build`**, then `migrate --force` and `optimize:clear` there. Never
> `migrate:fresh`. `public/hot` must never travel.

**Everything through phase 12 is built**: catalogue, cart, the gift box,
checkout and orders, the storefront in English and Arabic, the two legal pages,
the contact page, the house page, a back office that opens on real numbers, and
the courier's real shipping rates. 216 tests, 1,445 assertions, green. The shop
can take an order end to end today, in either language, answer a question about
one, and charge what the delivery actually costs.

The storefront then had a UX and UI pass — keyboard focus, a skip link, an
active nav item, a language switch that survives a phone, loading state and
filter chips on the shop, sticky bars for the bag and the buy button, a
guarded empty-bag, and one definition for the two buttons. It also found six
links in the header and footer that went nowhere; `DECISIONS.md` 22 and
`TRAPS.md` have that story, and `ChromeLinksTest` now guards it.

> **`storefront-ux-pass` was merged into `main` on 2026-12-14** — thirteen
> commits, the gate green on `main` afterwards, both pushed. The branch is
> still there and is now behind; branch from `main`.

**Two things before the next feature**, neither of which a session can do for
itself:

- **Look at the storefront in a browser**, at desktop and phone width. Nothing
  here has been seen by anybody: `/about`, `/contact`, `/orders/track`, the
  admin dashboard's
  three widgets, the Arabic typography everywhere now that Cairo carries Arabic
  glyphs, and everything the UX pass added — which is mostly motion, hover and
  phone-width behaviour, none of which can be read out of the HTML a server
  sends. Worth checking specifically: the mobile menu sliding, the sticky bars
  on the bag and on a product, the shop's skeletons while a filter is applied,
  the filter chips wrapping in Arabic, and the `font-display` slots — the home
  page's Arabic motto and the price figures. Newest and least seen: the
  **gold bag pill** in the header once the bag is not empty, the **bag bar**
  pinned to the bottom of a phone on the home page and the shop, the product
  page's **two-row buy bar**, and the **three-step indicator** at phone width
  in Arabic, where only the step in hand is named.

- **Two tests need the SSR process running**, and fail without it on a clean
  tree: `npm run build:ssr`, then `php artisan inertia:start-ssr`, then
  `composer test`. `AboutTest` and `StorefrontLayoutTest` assert on
  server-rendered HTML. This is not a broken suite.

Then the shop learned to **answer a customer who left and came back**, which
is the thing the storefront could not do at all:

- **A bag outlives its session.** The token was kept only in the session, and
  the session lasts 120 minutes, so a guest who came back the next evening
  found an empty bag while their `carts` row sat there untouched. It is now
  also in an encrypted 60-day cookie — `DECISIONS.md` 24.
- **`/orders/track` finds an order from a phone number**, with the order
  number optional because the customer who lost their confirmation link is
  exactly the one who does not have it. A match puts the order in the session,
  so it opens with no token in the URL. This was a real dead end: an order
  paid by bank transfer, its tab closed, could not be reopened to read the
  account number or to say the money had gone out. The privacy cost and what
  is paid for it are in `DECISIONS.md` 23 — **if a WhatsApp sender ever
  arrives, a code on this page is the first thing it should buy.**

The footer's `/orders/track` row is back, since it finally goes somewhere.
229 tests, 1,542 assertions, green, and both features driven over HTTP against
MySQL with the session cookie deleted by hand to imitate a closed browser.

Then, on **2026-12-06**, two things the client found by using the shop himself:

- **The WhatsApp button went nowhere.** The link was correct in every respect
  the project had thought to check and the browser answered `dnsNotFound`:
  `wa.me` is a separate domain from `whatsapp.com`, and a network that filters
  link shorteners kills it while WhatsApp resolves normally. Every such link
  now goes through `App\Support\WhatsApp` and the documented long host. The
  link had a test, and the test asserted the broken URL.
- **The bag had one route to it** — a glyph in the top corner — and adding a
  bottle said nothing about how to pay once its toast had gone. The bag now
  announces itself in the flow of the page whenever it holds something, the
  header glyph becomes a gold pill with the count once it is not empty, and
  the order names its three screens on all three. No controller, service,
  model or migration was touched. 236 tests, 1,577 assertions.

Then, on **2026-12-13**, the fragrance pyramid stopped being a line of text.
Every note can now carry a picture: staff upload it at
`/admin/fragrance-notes`, re-uploading replaces it and the bin removes it, and
the product page draws the notes as a row of medallions with a lettered
fallback for any note nobody has photographed yet. The ten demo notes have
house-drawn artwork — generated with GD rather than licensed from anywhere, and
meant to be replaced by the client's own photography when there is some.
240 tests, 1,602 assertions, and both languages of `/products/oud-royale`
driven over HTTP against MySQL. Nobody has seen it rendered.

The client then opened the panel and found two older faults with it, both now
fixed: every uploader hung on "Loading" because media URLs were built from
`APP_URL` and he was browsing another host, and the main gallery image was
blank because `card` and `full` are queued conversions that no worker had
made. Media is addressed relative to the host now, and
`App\Support\MediaUrl` serves the original until the size asked for exists.
The gallery's caps — twelve files, 8 MB each — are gone at his word, so the
only ceiling left is php.ini's, raised on this machine to 64M a file, 72M a
request, 512M of memory. **A production host will have its own, smaller,
values; `TRAPS.md` says what to look at when a photograph is refused there.**

**`composer test` now needs its own memory limit**, raised from inside
`Tests\TestCase` — the suite had been a few megabytes under php.ini's 128 MB
and the image fixtures tipped it over. `TRAPS.md` has why the obvious fix,
`php -d memory_limit=…`, does nothing.

Then, on **2026-12-16**, the back office learned who is allowed in it. It
had three role names and one door: `super-admin`, `admin` and `staff` all
got in, and past that door every screen was open to all three — the bank
account customers transfer to included.

- **Two screens under a new "Access" group.** `/admin/users` is staff
  accounts, opening on the people who hold a role and keeping the
  storefront's customers behind a tab, with a second tab for granting an
  existing shopper their first role. `/admin/roles` is what a role means:
  a grid of the ten screens, "open" and "change" side by side, each
  checkbox carrying a line about what it actually allows.
- **Twenty permissions, named once**, in `App\Enums\PanelArea`, and
  checked in `App\Policies` — never on a Filament resource, which hides
  the sidebar link and leaves the URL answering 200 (`TRAPS.md`).
  `php artisan db:seed --class=SuperAdminSeeder` makes the first account
  that can open the panel on a host with no terminal, with a generated
  password printed once and no default written anywhere.
- **Roles are editable now**, so admission is a permission rather than a
  list of names: a `packer` invented in the panel works, and a role
  stripped of every screen cannot sign in. `DECISIONS.md` 34 has the
  guards that apply to everybody, the super-admin included.

337 tests, 1,916 assertions. Every screen was driven over HTTP against
MySQL as a super-admin, as `staff` and as a role invented in the panel,
and the three answers differ in the right places. **Nobody has seen
either screen rendered** — the role editor's grid at phone width in
particular.

> **One step when this is deployed**, beyond the usual: run
> `php artisan db:seed --class=RoleSeeder` on the host. The live
> database's three roles were made before there were permissions to hold,
> so until it runs, `admin` and `staff` sign in to an empty sidebar.
> `TRAPS.md` has why the suite could not see this.

What is left is in two piles, and the first pile is **not blocked on code**.

### Blocked on the client

Nothing below can be finished without an answer. All of it is edited at
`/admin/shop-settings` once the answers arrive — no deploy needed.

1. **The bank account** and the name it is held in. Until the account number is
   filled in, **bank transfer is not offered at checkout at all** and every
   order is cash on delivery. This was the single highest-value blank, and as
   of 2026-12-06 **this dev machine holds a bank name, an account name and an
   account number** — so bank transfer is being offered at checkout on the
   strength of them. Read them at `/admin/shop-settings`; they are not written
   here, and they are database rows on one machine rather than anything the
   repository knows. **Nothing in the code can tell a real account from digits
   typed to see the page work, and the number on this machine looks like the
   latter.** Confirm it with the client before a customer is asked to send
   money anywhere. No IBAN yet.
2. ~~**The WhatsApp number**~~ **answered 2026-12-15**: `01000465388`, the
   client's own line, is in the settings. A number typed the local Egyptian way
   now gets its country code on the way to WhatsApp — without one the link
   opened a chat with nobody and said nothing about it (`TRAPS.md`).
3. **The delivery rate to Sudan**, and the window to quote with it. The row
   exists — one destination for the whole country, `DECISIONS.md` 31 — and it
   is listed at `/admin/governorates` the moment somebody puts a figure in it
   and switches it on. It ships switched off because an order the shop cannot
   cost is worse than an order it cannot take.
4. **The hold window** for an unpaid transfer. 48 hours is the placeholder.
5. **Approval of the legal text**, the **returns window** (14 days is the
   placeholder) and the **contact email and phone**. The text is a draft
   written here, not the client's, and a lawyer should read it — `BRIEF.md`.
   The email and phone are now printed on `/contact` as well, which shows a
   fallback sentence until they arrive. The footer printed an invented
   telephone number until 2026-11-28 and now prints none — `DECISIONS.md` 22.
6. **Whether `hello@qadi.com` is a real address.** It is still the one
   printed on the brand book and nothing has confirmed anyone reads it. The
   social handles half of this question is **answered**: the client sent six
   accounts on 2026-12-14 — Instagram, TikTok and Facebook, one pair per
   country — and they are in the footer (`DECISIONS.md` 29). The **WhatsApp
   number is still coming**; the client was waiting on it when the handles
   arrived, and question 2 above is where it lands.
7. **An Arabic campaign plate, and a bigger one.** The banner on
   `/products/oud-royale` is a composed poster with its headline, strapline
   and three captions **baked into the pixels, in English** — so `/ar` shows
   an English headline above an Arabic page, which no `t()` can reach. It
   needs a second image per locale, which means a second media collection and
   an Arabic plate from whoever made the first. Separately it is **720×360**,
   small enough that it is capped at `max-w-[56rem]` rather than run
   full-bleed; a 2000px-wide copy would let it span the page.
   `DECISIONS.md` 28.
8. **Three answers about shipping**, now that RN Express's tariff has
   arrived (`trans_prices.pdf`, applied 2026-11-28 — `DECISIONS.md` 21):
    - **From the client:** does the customer pay the courier's figure exactly,
      or a margin over it? The courier bills 25 EGP per return and 60 EGP for
      a pickup under 7 orders, and nothing covers those today. This blocks the
      zone work, because it changes every figure.
    - **From the courier:** what does collecting cash on delivery cost? The
      tariff is silent and most orders are cash.
    - **From the courier:** 48 hours from when — pickup, or registration?

### Buildable now, in the order I would take them

1. **Shipping zones.** The tariff is in (`DECISIONS.md` 21): 21 governorates
   carry the courier's real figure and 3 unquoted ones are unlisted. What is
   left is the 3 priced by district — Cairo, Giza and Suez. A `zones` table
   under `governorates`, a second select on checkout that appears only for a
   governorate that has zones, and the chosen zone stored on the order so the
   shop can later compare it against what the courier actually billed. The
   customer picks their own zone, in the tariff's own wording, by the client's
   decision. **Waiting on the margin answer above** — it changes every figure,
   and the rates should not be typed in twice.

    An import screen is not worth building yet: the tariff is a one-page
    price list that changes rarely, and the admin already edits rates. Build
    it when the shop has changed rates by hand more than twice.

2. **The rest of "carry on where I left off."** Two layers of the same four
   were built on 2026-12-01; these are the other two, both small:
    - **Remember the address that was typed**, in a cookie, and prefill
      checkout from it with a line that says so and a way to clear it.
      Nothing is saved today, so a customer who leaves mid-form retypes
      their name, phone and street from scratch.
    - **A thin bar for the last order placed** — "QD-10006 is waiting for
      your transfer" — from a cookie holding the number and its token, so
      the customer does not have to find `/orders/track` to get back to it.

3. **Customer account area**: order history, saved addresses, a real account.
   `/orders/track` is now the guest half of this and may be enough for a
   while; what is left is a password, saved addresses and a customer who is
   recognised across devices. The contact page's `topic = order` messages are
   the manual version, and how often they arrive is the argument for building
   it.
4. **Transactional emails beyond the confirmation**: shipped, delivered,
   cancelled. The order already records its locale, so they render in the
   language the customer bought in.
5. **SEO**: per-locale meta from the existing `seo_*` columns, a sitemap with
   both language trees, and `hreflang` pairs — the URL scheme is already right
   for it (`DECISIONS.md` 18).

### Before touching anything, know these four

- `composer test` is the gate, and **a green suite is not evidence** — every
  bug in `TRAPS.md` shipped past one. Count them there rather than trusting a
  number written here; this line said "three" long after there were nineteen.
  Drive the real routes over HTTP against MySQL afterwards, and crawl the links
  while you are there. `TRAPS.md` is short and worth the two minutes.
- `composer test` **does** pass now. It had called PHPStan without
  `--memory-limit=1G` since it was written and died at 128M, so earlier
  sessions ran the three tools by hand. Fixed 2026-12-06 in `composer.json`;
  a bare `vendor/bin/phpstan analyse` still needs the flag.
- **`assertSee` on a storefront word always passes.** Every page ships the
  whole language group as JSON in `<script data-page="app">`, and `assertSee`
  searches the body. Use `Tests\TestCase::rendered()` for anything visible —
  `TRAPS.md` has what it cost to learn.
- The storefront is bilingual **in the URL**: English at `/shop`, Arabic at
  `/ar/shop` — swapped round on 2026-11-28, so an older note that says the
  opposite is stale. Never write a bare `href="/shop"` in a component (use
  `url()`) and never `route('cart')` for a storefront redirect (use
  `Locale::route()`).
- Nothing automated may ever accept a payment. A person does, and the order
  records which person — `DECISIONS.md` 15.
- **A new storefront page needs two lines elsewhere**: its prefix in
  `storefrontPages` in `resources/js/app.tsx`, or it ships wearing the starter
  kit's sidebar, and its route registered inside the `$storefront` closure so
  both languages get it. `StorefrontLayoutTest` catches the first, but only
  against a current `npm run build` — SSR renders from the built bundle.

### Dead links still in the header and the footer

`/about`, `/contact` and `/orders/track` are built. These still point nowhere
and should either be built or removed from `site-footer.tsx`:

- `/collection` — linked from the header and the footer. Probably `/shop`
  filtered, which would make it a redirect rather than a page.
- `/shipping`, `/returns` — the terms of sale already answer both; these could
  redirect to `/terms` with an anchor.
- `/shop?type=discovery`, `/shop?type=gift` — the shop takes no `type`
  filter, so both land on an unfiltered shop today.

### Known gaps, independent of the next phase

- **GE SS Arabic font files** have not been supplied. Cairo is the Arabic face
  the shop ships, and GE SS is **no longer named in any stack**: with no files
  in the project, naming it only handed the page to a private copy installed
  on one visitor's machine. Adding it later is now a small code change — an
  `@font-face` plus putting GE SS first in `--font-arabic` — not a no-op.
- **An admin user now exists on this dev machine** — `admin@qadi.test`,
  `super-admin`. Its password was generated into a scratch file outside the
  repository and is not recorded here; another machine needs
  `php artisan qadi:admin`, run interactively.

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

- `/products/{slug}` opens on the fragrance's `banner` when it has one
  (2026-12-14). Only `oud-royale` carries one so far; the other four demo
  fragrances have no pictures at all, so the shop grid falls back to the
  drawn bottle for them — seeded data, not a fault.
- Home page (hero, story, featured collection, pillars). The newsletter
  signup that used to close the page came off on 2026-12-14 — the client
  has no mailing service to post an address to, and the form swallowed
  every address it was given (`DECISIONS.md` 26).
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

### Phase 5 — the hero on the client's campaign image, and the gift box

- The home hero rebuilt on the client's banner: a pre-blurred full-bleed field
  and a sharp framed crop of the bottles, plus the client's own tagline and the
  Refined / Elegant / Timeless traits. `public/images/hero-*.jpg`.
- **Gift box**: `product_variants.box_price` (nullable, the whole boxed price),
  `cart_items.with_box`, both prices quoted on the card and the product page,
  a two-up presentation picker, boxed and bare as separate bag lines.
- Three image slots per fragrance: bare bottle(s), with-box, spare — the last
  two optional, with the product page's gallery tagged by what it shows.
- Fixed live: cart toasts never reached the browser at all. See TRAPS.

### Phase 6 — checkout and orders

- `orders` + `order_items`: every price, name, size and box choice **frozen**
  at purchase. An order never reads the catalogue again.
- Guest checkout, no account: phone required and normalised (`01XXXXXXXXX`
  in Egypt, `+<code><number>` elsewhere),
  email optional, consent to how the details are used required.
- Stock decremented inside a locked transaction — the cart's `reconcile()` is
  advisory, this is the authority. A bag that changed under the customer is
  sent back to the cart rather than quietly shrunk.
- **Cash on delivery** (paid when delivered) and **bank transfer** (held, the
  buyer sends the notice on WhatsApp, a human accepts or rejects it).
- Confirmation page that stands alone without an email, reachable by the
  session that placed it or by the token in its URL; a stranger gets a 404.
- `OrderPlaced` mail, queued, sent only when an email was given.
- Filament _Orders_: an awaiting-payment queue sorted by age with a navigation
  badge, accept / reject / move-on actions, and a read-only record — no create,
  no delete.
- `/admin/shop-settings`: the bank account, the WhatsApp number and the hold
  window, in the database because they are the client's facts, not ours.
- `qadi:expire-orders`, hourly: cancels transfers whose window ran out and puts
  the bottles back.
- SKUs are generated (`QD-<slug>-<size>`), since the client keeps none.

### Phase 7 — the storefront in Arabic

- Both languages in the URL; `SetLocale`, `App\Support\Locale`, and the
  storefront's routes registered twice with a prefixed name on the secondary
  group. Arabic owned the root as built; **phase 9 swapped that**.
- `lang/{ar,en}/storefront.php` — every word the storefront says — shared whole
  as an Inertia prop and read through `useTranslations()`: `t`, `choice` for
  Arabic's four plural forms, and `url()` for every internal link.
- A working language switch that keeps the reader on the same page, query
  string and all.
- Orders record the language they were placed in, so a queued email renders in
  it and staff know which language to ring in.

### Phase 8 — the privacy policy and the terms of sale

- `/privacy` and `/terms`, bilingual, from `lang/{ar,en}/legal.php` through
  `LegalController` and one `legal/show` template.
- The text quotes the shop's own settings — hold window, returns window,
  contact details — so a policy can never contradict the checkout.
- Linked from the footer and from the checkout's consent line.

### Phase 11 — `/about`, the house page

- Built from the client's own brand book, `qadi_pdf.pdf` (14 pages, all of
  them images — the text was read off rendered pages, not extracted).
- Mission, vision, the thinking behind "The Art of Fragrance" / «فن العطور»,
  and a section on the mark that renders the traced logo rather than a
  picture of it. The story is **not** repeated: it is read from
  `home.story`, one copy for both pages (`DECISIONS.md` 20).
- `id="mission"` is load-bearing — the footer has linked `/about#mission`
  since the storefront was built.
- `StorefrontLayoutTest` now guards **every** storefront page against the
  starter-kit shell, in both languages. It was proved to fail by taking
  `about/` back out of `app.tsx`.

### Phase 10 — the contact page and the shop's inbox

- `/contact` in both languages. The header and the footer had linked it since
  the storefront was built; it was a dead link until now.
- `contact_messages`: name, phone, optional email, topic, the message, and
  **the language it was written in**, so staff answer in it. No IP address —
  the published privacy policy lists what the shop keeps, and this would have
  made that page a lie.
- The page prints only the direct lines the client has filled in. All three are
  still blank, so today it shows one sentence instead of an empty block.
- Admin at `/admin/contact-messages`: a _Waiting_ queue oldest-first with a
  navigation badge, a WhatsApp action that opens the sender's own number, and
  _Mark handled_ which records which person did it. No create. Delete exists,
  for spam only.
- The POST is throttled to five a minute per IP — the only public endpoint that
  writes a row with no purchase behind it.
- **`lang/ar/validation.php`**, written because the Arabic form answered half in
  English. It fixes the checkout's messages at the same time. See TRAPS.

### Phase 9 — English at the root, Arabic under `/ar`

- The client asked for English to own the bare address. `SetLocale::DEFAULT`
  is the one constant that decides it, so the swap was four lines of app code
  — the architecture was built for this (`DECISIONS.md` 18).
- The old `/en/...` URLs are permanently redirected to the root, query string
  included. **The old Arabic URLs were not and cannot be**: `/shop` was
  Arabic and is English now, so the old and new addresses are the same
  string. Arabic has to earn its ranking again under `/ar`.
- English is now the required locale on an admin text field, because a
  fragrance with no English name would render blank on the root.

**Test suite at the end of phase 11: 187 tests, 1,318 assertions, green.**
**Test suite at the end of phase 10: 177 tests, 1,182 assertions, green.**
**Test suite at the end of phase 9: 155 tests, 1,020 assertions, green.**
**Test suite at the end of phase 8: 154 tests, 1,013 assertions, green.**
**Test suite at the end of phase 7: 150 tests, 960 assertions, green.**
**Test suite at the end of phase 6: 144 tests, 905 assertions, green.**
**Test suite at the end of phase 5: 116 tests, green.**
**Test suite at the end of phase 4: 105 tests, 661 assertions, green.**
PHPStan clean, Pint clean, `tsc --noEmit` clean, `vp check` clean, `vp build` passing.

---

## Later

- Customer account area: order history, tracking, saved addresses, wishlist.
- Admin: orders, stock reports, sales dashboard.
- Discount codes and gift notes.
- SEO: sitemap, structured data, per-locale meta from the existing `seo_*` columns.
- Transactional email templates in both languages.
