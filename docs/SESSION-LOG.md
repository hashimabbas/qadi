# Session log

A short record per session: what changed, what was learned, where it stopped.
Detail that belongs in `DECISIONS.md` or `TRAPS.md` goes there instead — this is
only the thread of the work.

---

## Session 1 — 2026-11-26

**From a broken install to a working store with an admin panel and a cart.**

Order of work: fixed the install → read the brand book → agreed the stack and
scope → unified the theme → built the catalogue data model → the Filament panel →
the public catalogue → the cart and governorate shipping.

Scope agreed with the client in this session:

- A full e-commerce store, bilingual Arabic + English.
- Laravel 13 + React 19 + Inertia for the storefront, Filament for the admin —
  stated as an architectural decision, not a time-saver.
- MySQL, Tailwind v4, Spatie Media Library, Spatie Permission.
- All four payment methods: Cash on Delivery, Paymob, Fawry, Stripe.
- Product + variants, with fragrance pyramid, olfactory family, occasion and
  gender — **not** concentration or longevity.
- One unified dark design, matching or beating the two reference designs
  supplied (DKHOON OUD, THE MAISON COLLECTION). No light theme, no toggle.
- Cairo as the Arabic font until the licensed GE SS files arrive.

Ended at: 105 tests / 661 assertions green, every static check clean, the cart
flow driven end-to-end over HTTP against live MySQL (two fragrances added, Aswan
chosen, total 8,090 EGP including 90 EGP shipping, then removed and emptied).

Three bugs in this session passed the test suite and failed live — JSON collation
in MySQL, the paginator's two `links`, and a browser posting `"2"` instead of `2`.
They are written up in `TRAPS.md`, and they are the reason the live-verification
step is now part of the feature workflow.

Left open deliberately: the Checkout button is disabled, and the storefront UI is
still English-only. Dev servers were left running on ports 8124, 8125, 8130 and
8140 — stopping them was outside what the session was allowed to do.

---

## Session — 2026-11-27 — the hero section on the client's campaign image

The client supplied one banner, `main_image.jpeg`, 720×360: three bottles on a
gilded rock against navy silk, with "The Art of Fragrance", the line "Crafted to
inspire. Made to last." and three traits (Refined / Elegant / Timeless) already
set in the artwork.

720px is too small to stretch full-bleed, and its baked-in headline would fight
our own `QadiWordmark`. So the image was split into two derivatives, generated
once with GD and committed under `public/images/`:

- `hero-bottles.jpg` — the right-hand 420×360 crop, headline cut away. Shown in
  the hero's gold-framed plate at close to native size, so the bottles stay sharp.
- `hero-field.jpg` — the whole frame, gaussian-blurred and darkened. Used
  full-bleed behind everything, where upscaling no longer shows because the
  source is already soft.

The SVG `PerfumeBottle` left the home hero: a drawn bottle over a photograph of
bottles read as two competing subjects. The component still exists and is unused
on this page only.

Added: the client's tagline and the three trait chips (the icons are lucide
`Gem` / `Droplet` / `Infinity`), a scroll cue, and `animate-pan` in `app.css` —
a 34s drift over the backdrop, inside the existing reduced-motion block.

Verified: `composer test` green (105 / 661), `vp build` passing, `tsc` clean, and
the page driven over HTTP against live MySQL — `/` 200 with the hero markup in
the response, `/images/hero-bottles.jpg` and `/images/hero-field.jpg` both 200.
No browser automation is installed here, so the layout was **not** seen rendered.

A dev server was left running on port 8131; stopping it was outside what this
session was allowed to do.

---

## Session — 2026-11-27 (continued) — the gift box

The client sells some fragrances in a presentation box at a higher price, and
wants both prices visible rather than the boxed one appearing at the bag.

Modelled as a **second price on the size**, not as a product or an add-on line:
`product_variants.box_price` holds the whole boxed price (not the surcharge, so
no later edit to `price` can leave a stale number behind) and is `null` when a
size is not sold boxed. Sizes are priced independently, because a 100 ml box is
a different object from a 30 ml one.

In the bag, `cart_items.with_box` joins the unique key: boxed and bare are two
lines at two prices, removed independently. If staff clear a boxed price while a
bag sits, `reconcile()` drops the line and says so — charging the bare price
instead would change what the customer chose.

Images: three slots per fragrance — `gallery` (bare bottle, many, first is the
thumbnail), `box` and `extra`, both single-file and **optional**. The product
page's gallery entries carry a `kind`, so ticking the gift box jumps to the
picture of the boxed bottle instead of leaving the customer looking at what they
just stopped buying.

Two bugs the suite could not have caught, both found by driving the live site:

- **MySQL errno 1553.** Swapping the `cart_items` unique index failed because
  the `cart_id` foreign key was standing on it. SQLite rebuilds the table and
  never sees it. Fixed by creating the new index before dropping the old.
- **No cart toast has ever reached the browser.** `back()->with('flash', ...)`
  puts the toast in a session key nobody shares into the page, while the toaster
  listens on Inertia's flash channel. Four passing tests asserted the session
  key. Now `Inertia::flash('toast', ...)`, with a regression test that reads
  `viewData('page')['flash']` — Inertia's flash sits beside `props`, so
  `assertInertia` cannot see it.

Both are written up in `TRAPS.md`.

Verified live over HTTP against MySQL with a cookie jar and CSRF header: the
boxed and bare lines of Oud Royale 50 ml priced at 2,750 and 2,400 EGP in the
same bag (subtotal 7,900), the three image slots served as `bottle` / `box` /
`extra`, and a forged box on Citrus Dawn — which has none — refused with the
message now visible on the page. No browser automation is installed, so the
layout of the new presentation picker was **not** seen rendered.

Left open: the storefront UI is still English-only, so the new copy ("Bottle
only", "With gift box") is hard-coded English like the rest of the pages; the
bag's box label comes from `lang/{ar,en}/catalog.php` and is already bilingual.

---

## Session — 2026-11-27 (continued) — the client's answers

Eighteen answers came back from the client and are written up in `BRIEF.md`,
with each one's consequence for the build and its status. Two of them contradict
what this project had written down:

- **No payment gateway exists.** Cash on delivery and a hand-reviewed bank
  transfer are the only methods. Paymob, Fawry and Stripe came from an early
  stack conversation, not from the client, and are off the plan — `DECISIONS.md`
  14 supersedes the phase-0 note above.
- **No SKUs and no barcodes.** The schema makes `sku` required and unique and
  the admin form demands one. It becomes generated instead — `DECISIONS.md` 16.

Also settled: Sudan is a market, not a delivery destination (one physical shop,
nothing shipped outside Egypt), customers are individuals, one courier, and
guest checkout with phone required and email optional.

Still open and listed at the foot of `BRIEF.md`: the courier's tariff file and
whether it has an API, the bank account shown at checkout, how long an order is
held while a transfer is reviewed, and who writes the privacy policy.

`CONTEXT-BUDGET.md` was added in the same pass — the reading order for this
repository and the cheap moves, so a session stops paying twice for what is
already written down.

---

## Session — 2026-11-27 (continued) — checkout and orders

Phase 6. The shop can now take money, in the two ways the client actually has.

**The order freezes everything.** Name (both locales), SKU, size, box choice,
unit price, shipping fee. `order_items.product_variant_id` is nullable and
nothing is read through it — a fragrance deleted next year must not blank out a
line on this year's order. A test renames the product and raises its price
after the fact and asserts the order did not move.

**Stock.** `OrderService::place()` locks the variant rows inside the
transaction, re-checks, decrements, and refuses the whole order rather than
shipping a short one. If `reconcile()` changed the bag while the checkout form
was open, the customer is sent back to the cart instead of having a smaller
order placed for them — they agreed to a basket and a total.

**Guest checkout.** Phone required and normalised to `01XXXXXXXXX` (a custom
rule takes `+20…`, `0020…`, spaces and dashes), email optional, consent
required. The confirmation page stands alone: session or UUID token, and a
**404** — not a 403 — for anyone else, since order numbers are sequential.

**Payment.** Cash on delivery is marked paid at delivery, the only moment that
knows. A bank transfer holds stock until `payment_due_at`, the confirmation page
writes the WhatsApp message with the order number and total in it, and the buyer
attaches the picture. Pressing the button records a _claim_ and moves the order
into the manager's queue; only a person accepts it. `qadi:expire-orders` runs
hourly and cancels what nobody confirmed, returning the stock.

**Admin.** An _Orders_ resource with an awaiting-payment tab sorted by age and
a navigation badge — nothing else would tell the manager a transfer is waiting,
since the money arrives on WhatsApp, outside the system. Accept / reject / move
on, no create, no delete. Plus `/admin/shop-settings` for the bank account, the
WhatsApp number and the hold window, in the database because they are the
client's facts and will change.

**Also:** SKUs are now generated (`QD-<slug>-<size>`) rather than demanded, and
the cart's Checkout button is live.

Verified: 144 tests / 905 assertions green, phpstan and pint clean, `tsc` and
`vp build` clean, and a real purchase driven over HTTP against MySQL — two
boxed bottles of Oud Royale, Cairo, bank transfer: order **QD-10001**, 5,500 +
50 = 5,550 EGP, phone stored as `01012345678` from `+20 101 234 5678`, stock
12 → 10, the bag emptied, the WhatsApp link carrying the order number, and the
order a 404 to a session that did not place it. The admin panel's behaviour is
covered by Livewire tests against the real components; **no browser was
driven** — none is installed here.

Left open: the courier's tariff import, the privacy and terms pages (the
consent sentence has no page behind it yet), the Arabic UI, and the three
settings the client still owes — bank account, WhatsApp number, hold window.
Until the bank account is filled in, bank transfer is not offered at checkout.

---

## Session — 2026-11-27 (continued) — the storefront speaks Arabic

The oldest open item is closed. Arabic sits at the root (`/shop`) and English
under `/en/shop`, because the shop's customers read Arabic and English is the
translation — `DECISIONS.md` 18.

Two things made the shape of it:

- **An optional route parameter only matches at the end of a URI**, so
  `Route::prefix('{locale?}')` served `/en/shop` and 404'd `/shop`. The
  storefront is registered twice instead, the English group with `en.`-prefixed
  names, and `App\Support\Locale::route()` resolves them. A plain
  `route('cart')` would drop an English reader back into Arabic.
- **Inertia shares props on the way _in_**, before route middleware runs, so
  reading the locale eagerly in `share()` reported the application default on
  every page: the whole site answered in English while the URL and `<html
  lang>` said Arabic. Shared as a closure now. Both are in `TRAPS.md`.

Every UI string moved into `lang/{ar,en}/storefront.php`, shared whole and read
with `useTranslations()`. Counts go through `choice()` — Arabic has four plural
forms where English has two — and sentences keep their `:name` placeholders
rather than being glued together in JSX, which cannot be reordered by a
translator. Internal links go through `url()`.

Orders now record the locale they were placed in: a queued email renders long
after the request is gone, and whoever rings the customer needs to know which
language to open with.

Verified: 150 tests / 960 assertions green, pint, phpstan, `tsc` and `vp build`
clean, and both languages driven live over HTTP against MySQL — `<html lang>`
and `dir` correct on every page, the copy rendered server-side in both, the
switch landing on the same page with its query string, an Arabic order placed
end to end (QD-10003, name, city, street and notes all round-tripping Arabic),
the WhatsApp message written in Arabic, and `/admin` still English.

One scare worth knowing about: an Arabic order posted with
`curl --data-urlencode` stored `?????`, which looks exactly like a database
charset bug. Windows hands command-line arguments to a program in the ANSI
codepage, so the text was destroyed before curl saw it — the connection was
utf8mb4 the whole time. Post a UTF-8 file with `--data-binary @file`. In
`TRAPS.md`.

Still open: the courier's tariff import, the privacy and terms pages, and the
three settings the client owes — bank account, WhatsApp number, hold window.

---

## Session — 2026-11-27 (continued) — the privacy policy and the terms

Both pages exist now, in both languages, linked from the footer and from the
checkout's consent line — which had been asking customers to agree to something
with no page behind it.

The text is **a draft written here**, not the client's, and not legal advice.
It was written from what the shop actually does rather than from a template:
guest checkout, a phone number as the identity of an order, a payment notice
that lives in a WhatsApp conversation and never on our servers, delivery inside
Egypt only, three cookies and no tracker. The returns clause says what is
honest about perfume — an opened bottle cannot be resold, so it comes back only
if it arrived damaged or wrong.

Prose lives in `lang/{ar,en}/legal.php`, not in the database: it changes once or
twice a year, it has to be reviewable side by side in both languages, and a
change to it is something the repository should remember. The numbers it quotes
— the hold window, the returns window, the contact details — come from the shop
settings, so a policy cannot drift out of step with the checkout. A test holds
that: set the hold to 72 hours and the terms say 72.

The contact block renders only once the client fills in an email or phone, so
nothing ever reads `:email` on a live page.

Verified: 154 tests / 1,013 assertions green, the whole static gate clean, and
all four pages driven live — Arabic and English, 6 privacy sections and 8 terms
sections each, rendered server-side, with the footer carrying both links.

Awaiting the client: approval of the wording, the real returns window (14 days
is the placeholder), the contact email and phone, and whether a lawyer reads it.

---

## Session end — 2026-11-27

Five pieces of work landed today, each written up above: the hero rebuilt on
the client's campaign image, the gift box, the client's eighteen answers, the
whole checkout and orders phase, the storefront in Arabic and English, and the
privacy and terms pages.

Where the project stands: **the shop can take an order end to end.** A customer
browses in Arabic or English, puts a bottle in the bag boxed or bare, checks
out as a guest with a phone number, pays cash on delivery or says they have
transferred, and the manager works the order from `/admin/orders`. 154 tests,
1,013 assertions, green; pint, PHPStan, `tsc` and `vp build` clean; both
languages and a full purchase driven live over HTTP against MySQL.

Three bugs were found today that a green suite had hidden, all three only
visible against the real server: MySQL refusing to drop the index a foreign key
stood on, the cart's toasts never reaching the browser at all, and Inertia
sharing props before route middleware had set the locale. They are in
`TRAPS.md`, which is the reason that file exists.

**The next session starts at `ROADMAP.md`.** The short version: five answers
are owed by the client, and the bank account is the one that matters — without
it the shop can only take cash. Everything else that is buildable is listed
there in the order I would take it, starting with the courier's tariff import.

Nothing was left half-finished. Dev servers were left running on this machine
(8131 among them); stopping them was outside what the session was allowed to do.

---

## Session — 2026-11-28 — English at the root, Arabic under `/ar`

The client asked for English to be the site's default language. Taken as the
full swap rather than a redirect at `/`: English now owns the bare address
(`/shop`), Arabic lives under `/ar/shop`, and the language is still in the URL
and nowhere else. The half-measure — Arabic keeps the root, `/` bounces new
visitors to `/en` — was offered and declined, and it would have left the next
session reading a root that contradicted its own default.

The app code was four lines. `SetLocale::DEFAULT` and `::SECONDARY` were the
only things that knew which language sat where; `Locale::route()`,
`Locale::prefix()`, the shared Inertia prop and the React link helper all read
through them, and the language switch strips whichever prefix it finds rather
than naming one. Phase 7 built it that way on purpose and the bill came due
cheaply.

Three things were not free:

- **The old `/en/...` URLs** would have 404ed. They are permanently redirected
  to the root — and `Route::permanentRedirect` silently dropped the query
  string, which a bare-path test would never have caught. It is a closure now.
  In `TRAPS.md`.
- **The old Arabic URLs cannot be redirected at all.** `/shop` was Arabic and
  is English today; the old address and the new one are the same string, so
  nothing can tell an old Arabic link from a new English one. Anything indexed
  in Arabic under the root answers in English from now on and `/ar` starts
  from zero. This is the real cost of the swap, it is one-way, and it is
  written into `DECISIONS.md` 18 so nobody prices a swap back as cheap.
- **English is the required locale in the admin now**, not Arabic: a fragrance
  with no English name would render blank on the page the root serves. The
  English tab comes first in the bilingual field for the same reason.

Verified: 155 tests / 1,020 assertions green, pint, PHPStan, `tsc` and
`vp build` clean — and driven live over HTTP against MySQL, which is where the
redirect bug showed up. `/` and `/shop` answer in English with `lang="en"
dir="ltr"`, `/ar` and `/ar/shop` in Arabic with `lang="ar" dir="rtl"`, both
rendered server-side; the five legacy `/en` paths 301 with their queries
intact; `/admin` is still English. Two orders were placed end to end on the
dev database — QD-10004 in Arabic under `/ar` (name, city, street and notes
all round-tripping Arabic, confirmation at `/ar/orders/...`) and QD-10005 in
English at the root. Wayfinder was regenerated with `--with-form`; without
that flag `tsc` fails on the starter kit's auth pages.

Still open, unchanged by today: the courier's tariff import and the five
answers the client owes — `ROADMAP.md`.

---

## Session — 2026-11-28 (continued) — the contact page and the shop's inbox

`/contact` exists in both languages and stores what is written there in
`contact_messages`, worked from `/admin/contact-messages`. The header and the
footer had pointed at `/contact` since the storefront was built, so this closed
a dead link rather than adding a destination.

Nothing is emailed anywhere, deliberately. The shop has no inbox this code
controls, and a message lost in a mail queue is worse than one sitting in a
list with a badge on it — the admin _is_ the inbox. The queue is oldest-first,
because in a list of enquiries the oldest is the one that has been ignored
longest, which is the opposite of how the orders list reads.

Choices worth not re-deriving:

- **Phone required, email optional** — the same bargain the checkout strikes,
  because the shop answers on WhatsApp. The cost is that `EgyptianPhone`
  rejects a number from outside Egypt; the shop ships nowhere else, so that
  trade was already made. If a foreign enquiry ever matters, this is the line
  to change.
- **The message records its locale**, like an order, so staff reply in the
  language it was written in rather than guessing from the name.
- **No IP address is stored.** The published privacy policy lists what the shop
  keeps; adding a category of personal data it does not mention would make that
  page a lie.
- **Marking handled names the person who did it**, and reopening keeps the
  note. Delete exists but is labelled for spam — a real message is kept.
- Five posts a minute per IP. It is the only public endpoint that writes a row
  with no cart and no purchase behind it.
- `Field`, `Fieldset` and the input styling moved out of the checkout page into
  `components/storefront/form.tsx`. Two forms that look different read as two
  different shops.

**A real bug the green suite hid, found by driving the Arabic page live:** the
form answered `أدخل رقم موبايل مصري` and `The name field must be at least 3
characters` in the same error bag. Custom rules were translated; everything
Laravel generates itself was not, because the project had no
`lang/ar/validation.php`. **The checkout had the same hole since phase 6** and
no test saw it — the suite asserted which fields failed, never what the
sentence said. The new file covers the rules both forms use plus Arabic field
names, and is trimmed on purpose so missing keys fall back to English key by
key. A second trap inside it: Arabic pluralises a count of 3–10 and singularises
11 upwards, and one validation line cannot know which it gets, so the message
reads `:min من الأحرف`, which is correct for both. Both in `TRAPS.md`.

Verified: 175 tests / 1,170 assertions green, pint and PHPStan clean, `tsc` and
`vp build` clean. Driven live over HTTP against MySQL: `/contact` and
`/ar/contact` render server-side with the right `lang`/`dir` and translated
topic labels; two messages posted end to end, one in Arabic through a UTF-8
file (name, message and all round-tripping Arabic, phone normalised from
`+20 101 234 5678` to `01012345678`, locale `ar`) and one in English; a post
with no consent, a landline and a two-character message rejected with every
sentence in Arabic; the sixth post in a minute answered 429 and wrote no row.

**The admin screens, driven live afterwards.** An admin user was created for
this machine — `admin@qadi.test`, `super-admin`, with a generated password left
in a file outside the repository, never typed as an argument (rule 6). Logging
in through Fortify's `POST /login` gives Filament a session on the same guard,
so the panel was then driven over HTTP: the list renders every sender with the
Arabic name intact, the translated topic badges, the language column and the
`— waiting` placeholders; the sidebar badge and the _Waiting_ tab badge read
the same count and both fell from 4 to 3 when one message was handled; the
record page shows the Arabic body, a `wa.me` link built from the stored number,
_Mark handled_ and no _Reopen_ while a message waits, and after handling the
_Handling_ section appears with the staff member's name and note while _Reopen_
replaces _Mark handled_. The rest of the panel still answers 200.

Two things curl could not do, and what covers them instead: **Filament's tabs,
search and filters are Livewire state, not URL state** — a request carrying
`?activeTab=all` or `?tableFilters[...]` renders the default tab, so an earlier
reading of that output as "the All tab is missing a row" was wrong. They are
covered by `ContactMessageAdminTest` against the real page class, and tests for
the search and the topic and language filters were added once this was
understood. The _Mark handled_ action's own write is covered there too; what
was verified live is how both of its states render.

While looking at the sidebar: _Messages_ had sorted below _Payment settings_.
The two queues somebody works through daily now sit above the settings page.

---

## Session — 2026-11-28 (continued) — the contact page was wearing the wrong clothes

Hashim sent a screenshot of `/contact` with Laravel's starter-kit sidebar down
the left of it — Dashboard, Repository, Documentation, beside the brand header.

`app.tsx` chooses a layout by component name and falls through to `AppLayout`;
a storefront page opts out by being named in the list. `contact/index` was not
in it. The list is now an array with a comment saying a new page must join it,
and a `isStorefront()` helper instead of a stack of `case` labels, so the next
page is added in one obvious place.

Worth being plain about how this got past a live run: Inertia renders on the
server here, so the account shell was in the HTML I fetched the first time. I
grepped that HTML for `Write to us`, found it, and called the page verified.
Checking that the right thing is present is not the same as checking the wrong
thing is absent. The TRAPS entry says to grep for `Dashboard` on a new
storefront page, which is the cheap version of that lesson.

Verified after the fix: `/contact`, `/ar/contact`, `/shop` and `/privacy`
carry none of the three sidebar words, both contact pages still render their
heading, `/dashboard` still has its shell, and a signed-in customer on
`/contact` still gets no sidebar.

---

## Session — 2026-11-28 (continued) — `/about`, from the client's brand book

Hashim handed over `qadi_pdf.pdf`, the brand book. All 14 pages are images, so
there is no text to extract: the pages were rendered to PNG and read. Worth
knowing for next time — `pdftotext` returns nothing on this file and that is
not a broken file.

What the book gave, and what went on the page: the story (already on the home
page), the mission and its five commitments, the vision and its four, the
thinking behind the motto — "The Art of Fragrance" / «فن العطور» — and the
anatomy of the mark. The copy is the client's own, translated, not written
here; that is the difference between this page and the legal ones, which say
in their own text that they are a draft.

The story is told once. `/about` reads `home.story`, so a client edit lands on
both pages and the two cannot drift into two accounts of the same business —
`DECISIONS.md` 20, which also says why the route is a `Route::inertia` and not
a controller that would only call `Inertia::render`.

`id="mission"` is load-bearing: the footer has linked `/about#mission` since
the storefront was built. Between this page and the contact page, four dead
links in the header and footer are now live; the five that remain are listed
in `ROADMAP.md` with what each one probably wants to be.

**The layout trap, now guarded properly.** Yesterday's fix added `contact/` to
`app.tsx` and documented the trap; `about/` would have walked into it again.
`StorefrontLayoutTest` now checks every storefront page in both languages for
the starter kit's `Documentation` and `Repository`, and the failure message
names the one line that fixes it. It was proved to fail: `about/` was taken
back out of `app.tsx`, the assets rebuilt, and the test reported
`/about is wearing the account shell` before the file was restored.

A detail that guard depends on, and which nearly made it worthless: Inertia
renders on the server here, so the shell is in the HTML — but SSR renders from
the **built** bundle. A page added since the last `npm run build` is not in it,
SSR falls back, and the shell is absent for the wrong reason. The suite has to
run against a current build for that test to mean anything.

Verified: 184 tests / 1,306 assertions green, pint, PHPStan, `tsc` and
`vp build` clean. Driven live: `/about` is `lang="en" dir="ltr"` and `/ar/about`
is `lang="ar" dir="rtl"`, both server-rendered with the mission, vision, mark
and story in place, neither carrying a sidebar word, the mission anchor
present, and every link on the Arabic page pointing into `/ar`. The only Latin
words rendered on the Arabic page are `English` (the switcher), `Fragrance`
(the English motto, shown on purpose) and `QADI`.

Not verified: how it looks. There is no browser in this session, so the page
was read as HTML, never seen. Somebody should open it at both widths.

---

## Session — 2026-11-28 (continued) — Cairo, and why Arabic was not in it

Hashim asked to make sure Cairo is the main Arabic face, and to leave the
decorative faces alone. Checking rather than assuming turned up two faults,
both silent, both live.

**Cairo had no Arabic in it.** `bunny('Cairo', { weights })` defaults `subsets`
to `['latin']`. The shop was downloading _and preloading_ seven weights of a
Cairo whose `unicode-range` ended at U+00FF. Every stack named Cairo and not
one Arabic character could reach it; the Arabic storefront has been rendering
in whatever sans the reader's operating system supplies since phase 0.

**And a font utility outranks `:lang(ar)`.** That rule is in the base layer,
`.font-sans` and `.font-display` are in utilities, same specificity, later
wins. So the home page's own motto — `font-display`, Dancing Script, no Arabic
glyphs either — fell past every named face to the system's cursive.

Fixed with one idea rather than a specificity fight: **Cairo sits in every
stack**, directly behind the Latin face it partners. Fallback is per glyph, so
Archivo and Dancing Script still set every Latin character exactly as before,
and only what they cannot draw reaches Cairo. That is how the decorative face
was left as it is while Arabic still became Cairo — `--font-display` is still
`'Dancing Script'` first, and Latin is untouched.

Two smaller decisions alongside:

- **GE SS is out of the stacks.** The brand book specifies it, the files are
  not in the project, and naming it meant a visitor with a private copy
  installed read a different shop from everybody else. `ROADMAP.md` no longer
  claims that dropping the files in is a no-code change, because it isn't now.
- **Cairo's weights trimmed to 300–700**, the five the storefront actually
  sets. 200 and 900 were being fetched and preloaded for nothing, which pays
  for the Arabic subset twice: preload links went 25 → 28 in total, not 25 →
  32, and the Arabic now works.

Verified: 187 tests / 1,318 assertions green, the whole static gate clean, and
the served pages checked directly — Cairo now ships 10 Arabic-capable faces at
weights 300, 400, 500, 600 and 700, carrying `U+0600-06FF`; before the change
that count was zero. `TypographyTest` guards both halves, because nothing
looks broken when this is wrong: Arabic still renders, in a font nobody chose.

Not verified: how it looks. No browser here. The thing to check by eye is the
Arabic home page's motto and the price figures, which are the `font-display`
slots.

Noticed, not changed: Archivo ships 28 face declarations (seven weights, roman
and italic, two formats) and `public/hot` is left over from a `npm run dev`
somewhere — with it present, Laravel serves assets from the Vite dev server
rather than the build.

---

## Session end — 2026-11-28

Six pieces of work landed, each written up above: English took the root and
Arabic moved to `/ar`; the contact page and the shop's inbox; the starter
kit's sidebar taken off the contact page; `/about` built from the client's
brand book; and Cairo made the Arabic face in fact rather than in name.

**Where the project stands.** The shop takes an order end to end in either
language, answers a question about one from `/admin/contact-messages`, and now
has the three pages a visitor looks for before buying — the house, contact, and
the legal pair. 187 tests, 1,318 assertions, green; pint, PHPStan, `tsc` and
`vp build` clean; every feature driven live over HTTP against MySQL, and the
admin panel driven in a real signed-in session.

**Five bugs a green suite hid, all five found only by driving the thing.** The
suite grew from 154 tests to 187 and every one of these has a regression test:

1. `Route::permanentRedirect` silently drops the query string, so the legacy
   `/en/shop?family=oud` landed on an unfiltered shop.
2. The contact page shipped wrapped in the starter kit's account shell,
   because a new storefront page has to be named in `app.tsx`.
3. An Arabic form answered with translated custom messages and untranslated
   Laravel ones in the same error bag — no `lang/ar/validation.php` existed,
   and the checkout had the same hole since phase 6.
4. Cairo was being downloaded and preloaded with no Arabic glyphs in it; the
   Arabic storefront had been rendering in a system font since phase 0.
5. A Tailwind font utility outranks `:lang(ar)`, so the home page's Arabic
   motto fell past every named face to the system's cursive.

All five are in `TRAPS.md`, which is the reason that file exists. The pattern
worth carrying: **the live run only catches what you grep for.** Number 2 was
sitting in HTML this session had already fetched and read — it was found by a
screenshot, because the check looked for what should be there and never for
what should not.

**What this session could not do**, and is owed:

- **Nobody has seen the pages.** No browser here. `/about`, `/contact` and the
  Arabic typography have been read as HTML only.
- **The work is on a branch**, `contact-page-and-english-default`, pushed, four
  commits ahead of `main`. `main` is untouched at `396b903`.
- An admin user, `admin@qadi.test` with `super-admin`, now exists on this dev
  machine. Its generated password sits in a scratch file outside the
  repository, which a reboot may clear; another machine wants
  `php artisan qadi:admin`, run interactively.

**Left running on this machine**: a Vite dev server on 5173, which is not this
session's and which `public/hot` points at. Every `php artisan serve` this
session started was stopped.

**The next session starts at `ROADMAP.md`.** The short version: merge the
branch, look at the storefront in a browser, then build the courier tariff
import — and the bank account is still the client answer that matters most,
because without it the shop can only take cash.

### Addendum — the branch was merged

`contact-page-and-english-default` went into `main` fast-forward and was
pushed: `main` is now `b88ffff`, and the two names point at the same commit.
Nothing was rebuilt or re-tested for the merge because the tree did not change.
Two lines above are now history rather than instruction — `main` is no longer
at `396b903`, and merging the branch is no longer the next session's first move.
Looking at the storefront in a browser still is.

## Session — 2026-11-28 (continued) — the back office, and what the courier really charges

Six pieces of work, and the last one found a bug that had been costing the
shop money on every order since the first.

### The branch landed, and the repository has one name again

`contact-page-and-english-default` went into `main` fast-forward — `main` held
nothing the branch lacked, so no merge commit and a straight history. Then both
it and `feat/orders-i18n-legal` were deleted, locally and on `origin`, with
`git branch -d` rather than `-D`: the lowercase flag refuses to delete
unmerged work, so its accepting the delete is the last proof nothing was lost.
`main` is now the only branch.

The warning at the head of `ROADMAP.md` said the code was **not** on `main`.
After the merge that was the one line in the file that would send a reader the
wrong way, so it says the opposite now. `SESSION-LOG.md` kept its entry and got
an addendum instead: a log records what a session saw, not the repository as it
stands.

### Signing in put staff on a page with nothing on it

The storefront header's account icon pointed at Fortify's `/login`, which sends
everyone to `config('fortify.home')` — the starter kit's placeholder dashboard,
four grey rectangles and a link to Laravel's documentation. Nothing links from
there to the panel, so the back office looked missing. It was not: the panel
declares no `authGuard`, so it rides the same `web` session and the visitor was
**already authenticated for it**. Only the destination was wrong.

`App\Http\Responses\LoginResponse` now asks `canAccessPanel()` — the same gate
that guards the panel, not a hand-written list of roles that would drift from
it — and redirects accordingly. Three cases the obvious version gets wrong are
covered: an admin whose address is unverified cannot open the panel and must
not be thrown at it, an intended URL still outranks the default, and a customer
without a role keeps the dashboard.

### The header stopped promising a room that does not exist

That same account icon was a door to nothing. `BRIEF.md` 17 settled that the
shop is guest-first — an order carries its own copy of name, phone and address
precisely so it never depends on an account — and no customer account area was
ever built. The icon is out until one is. It also broke the bilingual rule on
its own: `href="/login"` was written literally while every neighbour goes
through `url()`, so an Arabic visitor was pulled out of `/ar` onto an English
page. The `nav.account` strings stay in both locales, commented with why.

The test asserts the absence — and was checked for teeth, which is the lesson
this header already taught once: `href="/cart"`, `/shop`, `/about` and
`/contact` still render in the same SSR output while `/login` is zero, so the
assertion cannot pass on an empty page.

### The dashboard says something now

It held one card, Filament's greeting. Three widgets, in the order somebody
opening the panel in the morning needs them:

- **Needs you** — a queue, not a scoreboard: transfers waiting for a person to
  confirm them, holds that have run out, unanswered contact messages, and sizes
  still listed with no stock behind them. Each is a link to the list that holds
  the work, and each goes grey with a tick when there is none. Four noisy zeros
  would teach staff to stop reading the page.
- **The last 30 days** — every figure against the 30 days before it, because 40
  orders is neither good nor bad on its own. Money counts only once it is real
  (`PaymentStatus::Paid`): an unconfirmed transfer is not revenue, which is
  DECISIONS 15 expressed in arithmetic. Growth from an empty window says so in
  words instead of dividing by zero, and no paid orders gives no average rather
  than an average of nothing.
- **Latest orders** — five rows, the row itself the link. It repeats columns
  from `OrdersTable` rather than reusing it (that table searches, filters and
  acts, none of which belongs on a dashboard) but reads its colours off the
  same enums, so the two cannot drift.

The tests render the widgets through Livewire rather than inspecting classes: a
stat that divides by zero or reads a column that does not exist throws in the
render and nowhere else. The **empty shop is tested first**, because that is
the state every install starts in and the one a seeded dev database hides.

### Every shipping rate in the database was invented

RN Express's tariff arrived as a scanned PDF — no extractable text, so it was
rendered to images and read. Nine bands. Against them, every rate in
`governorates` was a placeholder put in before the shop had a courier, **25 to
50 EGP under the real price**. Qalyubia billed 55 against 95; the Red Sea 110
against 160. Nothing had ever failed and nothing had been logged, because a
number that is simply wrong breaks nothing.

Twenty-one governorates map to one band each and now carry the courier's
figure. Three are in no band at all — Matrouh, New Valley, North Sinai — and
ship unlisted rather than priced at a guess. Three more are priced _by
district_ and cannot be one number each: 70 central Cairo and Giza, 75 outer
Cairo, 80 outer Giza, and Ain Sokhna — inside Suez governorate — in the 160
band while Suez itself is 100. Those three are untouched until a zone field
exists. The client's answer, when asked how to tell central from outlying, was
to let the customer choose: the tariff never defines "outskirts", and the shop
should not guess at an address it cannot see.

The quoted window is in **working days**, not the tariff's headline hours.
Pickup runs four days a week and closes at 5pm, so a Wednesday-evening order
does not leave before Saturday, and "48 hours" is a promise that breaks itself
once a week.

A migration moved the existing database; the seeder still refuses to overwrite
a rate, because the shop edits rates in the admin and a seeder that clobbered
them would undo that work on every deploy. `down()` restores the exact
placeholders rather than another guess. `ShippingTariffTest` holds the tariff
as assertions, so it fails when somebody edits a rate without the courier
having changed one — the only way this class of bug announces itself.

Three things the tariff raises that are **not** code, written into DECISIONS 21
so they are not lost: the courier bills 25 EGP per return and 60 EGP for a
pickup under seven orders and nothing covers either today; it is silent about
what collecting cash costs, while most orders are cash; and it disclaims
liquids and breakables entirely — "under the sender's full responsibility" —
which is exactly what this shop sells, while the published exchange page
promises the customer a remedy the shop may not be able to recover from anyone.

### What was verified live, and what was not

The tariff work was driven over HTTP against MySQL, not only in tests: a real
cart was built, the checkout page offered 24 governorates at the new figures
with the three unquoted ones absent, and **an order actually placed to Qalyubia
was billed 95.00 where it would have been 55.00**. The test order was deleted
afterwards; the shop is back to five.

The dashboard widgets were **not** rendered over HTTP. Creating a throwaway
admin was refused by this environment, and the password from the earlier
session had been deleted on purpose. The nearest available check was used
instead — Livewire renders the widget rather than inspecting its class — and it
is said here plainly because "the tests pass" has been wrong about this project
before.

### Left behind

- `trans_prices.pdf` is in the project folder but **git-ignored**: it carries
  the courier's phone numbers, and the rates it sets live in the seeder and in
  DECISIONS 21. Ignored by name, not by `*.pdf`, because the brand book is
  tracked and a blanket rule would claim otherwise.
- A written plan for the shipping zones exists outside the repository, as a
  page shared with the client. Its substance is in DECISIONS 21 and in the
  roadmap; nothing depends on the page.

**The next session starts at `ROADMAP.md`.** Shipping zones are the next real
feature and they wait on one answer from the client — whether the customer pays
the courier's figure exactly or a margin over it — because it changes every
rate and they should not be typed in twice. The bank account is still the
answer that matters most: without it the shop can only take cash.

---

## Session — 2026-11-28 (continued) — the interface, and the links that went nowhere

Asked for the storefront's UX and UI to be made better and more modern without
touching the logic behind it. No PHP changed except language files and one new
test; no controller, model, service or migration was touched.

### The links were the real defect

The pass started as polish and found a product bug in the first live run. Four
hrefs in the header, the footer and the home page's primary gold button had
never had a route behind them — `/collection`, `/shipping`, `/returns`,
`/orders/track` — and two more, `?type=gift` and `?type=discovery`, resolved
while being ignored outright. The chrome is the only thing on every page, which
made these the most frequently shipped broken links in the project, and 213
green tests had never followed one. `DECISIONS.md` 22 has where each now points
and why; `TRAPS.md` has how to catch it. `ChromeLinksTest` is the guard.

The footer's telephone number went too: `+20 100 000 0000`, invented, printed
as fact on every page, and the kind of thing a customer dials.

### An Arabic card was speaking English

`ProductCard` printed `{price} with gift box` as prose in the component while
`shop.with_gift_box` sat written and translated in both language files, never
called. Verified live after the fix: `/shop` renders the English clause five
times and no Arabic, `/ar/shop` the Arabic seven times and no English.

### What was built, and what each thing fixes

- **A keyboard ring.** Nearly every control in the storefront sets
  `outline-none` and repaints focus as a border colour that is close to
  invisible on midnight; a `<Link>` got nothing at all. One gold
  `:focus-visible` ring in the base layer.
- **A skip link**, a `<main id="main">` for it to reach, and `aria-current` on
  the navigation — the header had no way to say which page you were on.
- **The language switch is visible on a phone.** It was `hidden sm:block`: the
  one control that changes language disappeared on exactly the devices most of
  this shop's customers use.
- **The mobile drawer behaves.** Escape closes it, the body behind it stops
  scrolling, it closes on navigation (Inertia keeps the header mounted, so it
  used to stay open over the page it opened), and its height is a grid row
  rather than the `max-h-96` guess that would have clipped a sixth item.
- **The shop says it is working.** Every filter was a silent request: the old
  results sat unchanged for the round trip, so a slow connection looked exactly
  like a filter that does nothing. Skeleton cards, a live region, and the
  search now runs 450ms after typing instead of only on Enter.
- **Active filters are chips**, each removable. On a phone they were behind a
  drawer with a number on a button, so a customer looking at four bottles had
  no way to see why.
- **The bag cannot be emptied by one stray tap**, and a line locks while its
  quantity request is in flight — three presses on `+` used to send three
  requests that each asked for the same number.
- **A sticky bar on a phone** for the bag's total and for the product's price
  and button. Both were the second column of a two-column grid, which on a
  phone means underneath everything: a five-line bag put Checkout three screens
  down, and a customer who read a product to the end had to scroll back past
  the pyramid, the story and four related fragrances to buy it. The product's
  bar watches the real buy bar and only appears once it has scrolled away.
- **The gallery has arrows, a counter and arrow keys**, and in Arabic the left
  arrow moves forward, because the thumbnails run that way.
- **Checkout takes you to the first thing that is wrong.** Errors render beside
  their field and Inertia does not scroll on a failed request, so a rejected
  phone number three fields up was off screen and the button appeared to do
  nothing. Every field error is now a `role="alert"`, which is both what a
  screen reader needs and how the page finds the field to focus.
- **Native selects wear the brand.** A `<select>` draws the system's arrow and
  an `<option>` inherits the operating system's menu colours; `Select` in
  `storefront/form.tsx` fixes both once. Native on purpose — on a phone it
  opens the system picker, and the governorate list is long.
- **Two buttons, one definition.** `BrandLink` and `BrandButton`. The same two
  shapes had been written out by hand in six places and drifted into three
  heights, two shadows and only one with the gold sweep.
- **Sections arrive as they are scrolled to.** `Reveal` — an intersection
  observer, with the _visible_ state as the resting one, so the server's HTML
  and a page whose bundle failed both show everything. The hero's CSS-only
  `animate-rise` fires on load, which for a section three screens down means it
  finished before the reader got there.
- Toasts flip to the start edge in Arabic; a gold scrollbar; a gold selection.

### A bug of my own, caught live

The active-nav check tested `href === '/'` to recognise home. In English home
resolves to `/`, so it worked. In Arabic it resolves to `/ar`, every Arabic
path is inside it, and `/ar/shop` lit **both** Home and Shop. Which item is
home is a fact about the navigation list, not about the string the locale
builds from it, so it is passed in. Verified after the fix: one item lit per
page, in both languages.

### What was verified live, and what was not

`composer test` passes — 216 tests, 1,445 assertions — and the storefront was
driven over HTTP against MySQL with a real cookie jar: a bottle added to the
bag, the bag priced, the checkout rendered with its governorates, and a
deliberately empty submit rejected with its six errors. Then every storefront
page in both languages was crawled, every internal href pulled out of the HTML
and fetched: **16 pages, zero broken links.**

Two things to be plain about:

- **The two pre-existing test failures were not failures.** `AboutTest` and
  `StorefrontLayoutTest` assert on server-rendered HTML, so they need the SSR
  process: `npm run build:ssr` then `php artisan inertia:start-ssr`. Without it
  they fail on a clean tree too. Worth knowing before a session spends an hour
  on it.
- **Checkout's validation errors do not appear in the SSR pass**, which is
  correct rather than broken: `useForm` holds them as client state. They are in
  the page props and the markup is in the shipped bundle, and that is as far as
  this could be checked without a browser.

### Still a human's job

Nobody has yet looked at any of this in a browser. Everything above was read
out of the HTML the server sent; a hover, a transition, a drawer sliding and
the Arabic type at phone width cannot be read that way. The roadmap's standing
item still stands.

---

## Session — 2026-12-01 — picking up where the customer left off

**Asked for by the client's own test**, not by the roadmap. He placed order
QD-10006, closed the tab on purpose, and found he could not get back to it:

> `http://127.0.0.1:8000/orders/QD-10006?t=ac39bf73-…`

That URL is the whole proof of ownership. Lose it and the order is gone — and
on a bank transfer that means the buyer can no longer read the account number
or tell the shop the money has gone out. He asked for the two things that fix
it without forcing anybody to register. Reading the code first turned up three
separate places where the thread is dropped, not one:

1. the bag's token lived only in the session, and the session lasts 120 minutes;
2. the checkout form is not saved anywhere — not a character of it;
3. the order page accepts the session, the URL token or an account, and the
   first two die with the tab.

Two of the three were built. On his instruction the lookup takes the phone
number alone, with the order number optional: "if he cannot remember the order
number, the phone is the better choice."

### What was built

- **`bag_token`**, an encrypted 60-day cookie beside the session key.
  `CartService::find()` reads the session first and the cookie second, and
  seats the cookie's token back in the session when it finds a bag that still
  exists. A pruned token is ignored rather than adopted — otherwise every later
  request carries a bag that cannot be found while `current()` quietly makes a
  second one. Signing in clears the cookie along with the session key.
  `DECISIONS.md` 24.
- **`/orders/track`** — `OrderLookupController`, a phone number, an optional
  order number, and a list when a repeat customer has several. A match writes
  the order numbers into the session, so the confirmation pages open afterwards
  with no token in the URL. The POST redirects rather than renders, so a
  refresh shows the same list instead of searching again.
- **`App\Support\PlacedOrders`** — the session key `placed_orders` was spelled
  in `CheckoutController` and would now have been spelled again in the lookup.
  Two spellings of that key is a bug nobody sees until a customer cannot open
  their own order.
- **`OrderSummaryResource`**, deliberately thinner than `OrderResource`: number,
  date, status, total, item count. No address, no telephone, no bottles. The
  lookup finds orders from a phone number, and a phone number is not hard to
  come by.
- The footer's `/orders/track` row is back, and its row in `ChromeLinksTest`
  moved out of "still unbuilt" and into the contract — which is the exact
  thing `DECISIONS.md` 22 asked a later session to do.

### The trade-off, said plainly

A phone number alone opens an order. That was the client's call and it is the
right one for this shop — but it means anyone who knows a number can see that
it has orders. What is paid for it: throttled per IP and per phone, counted
before the query so a miss costs an attacker what a hit does; one failure
message for every kind of miss, because distinguishing a wrong phone from a
wrong order number answers the question an enumerator is asking; and a list
that says almost nothing. `DECISIONS.md` 23. **If a WhatsApp sender ever
arrives for the payment notices, a code on this page is the first thing it
should buy.**

### Two traps, both new to `TRAPS.md`

- **`/orders/track` is an order numbered "track"** unless the static route is
  declared above `orders/{order}`. It resolved to the confirmation page, found
  no such order and returned 404 — the same 404 a dead link gives, on a page
  that had just been written.
- **A cookie read off a test response cannot be handed back.** The test client
  encrypts every value given to `withCookie()`, so an already-encrypted one is
  encrypted twice and arrives as a plausible string that matches nothing.
  Three tests failed exactly as though the feature did not work. The jar is
  also a singleton between requests in a test, so a queued cookie reappears in
  the next response's headers.

### Verified

`composer test` green — 229 tests, 1,542 assertions, with the SSR process
running. Then both features over HTTP against MySQL:

- a bottle added to a bag, **the session cookie deleted from the jar by hand**,
  and the bag and the header badge both still there on the next request;
- `/orders/QD-10006` 404 from a cold jar, then the client's own phone number
  posted to `/orders/track`, the list coming back with his four orders, and
  QD-10006 opening with its bank details and **no token in the URL** — the
  exact dead end he hit, now a way out;
- `+20 101 234 5678` and `10006` typed loosely, landing straight on the order;
- a stranger's number: the generic message, and QD-10006 still 404.

Arabic `/ar/orders/track` was checked for English leakage — none — and both
`/shop` and `/ar/shop` carry the footer's new link.

### Where it stopped

The other two layers of the same idea are not built and are written up as
ROADMAP item 2: **remembering the address that was typed** (a customer who
leaves mid-checkout still retypes everything) and **a thin bar for the last
order placed**. Neither is hard; both were out of the scope agreed for this
session.

Still nobody's eyes: `/orders/track` has not been seen in a browser, at either
width, in either language. `npm run check` reports a formatting issue in
`README.md` that predates this session and was left alone.

---

## Session — 2026-12-06 — the link that went nowhere, and the bag nobody could find

**Both items came from the client using the shop**, not from the roadmap. He
opened QD-10012, pressed the button that asks him to confirm his transfer, and
got `dnsNotFound`. Then he asked the wider question: how is a customer supposed
to know that the order continues from an icon in the corner?

### The WhatsApp link

The link was right in every respect the project had thought to check — digits
only, no plus sign, no spaces, the message URL-encoded, the order number and
the amount inside it — and it went nowhere. `wa.me` is a separate domain from
`whatsapp.com`, so a network that filters link shorteners takes it down while
WhatsApp itself is fine. Measured on his connection: `whatsapp.com`,
`api.whatsapp.com`, `about.me` and `telegram.me` all resolved; only `wa.me`
timed out, through the router and through `8.8.8.8` alike.

`App\Support\WhatsApp` now builds every one of these links on the documented
long host, and drops the `text=` parameter when there is no message, because an
empty draft is worse than no draft. The host had been written out by hand in
three files — the order page's confirm button, the contact page's direct line,
and the link a manager opens to answer a customer — which is why there was no
one place to fix it.

Two lessons past the host. **The link had a test, and the test asserted the
broken URL**: a test pins what you wrote, not what works, and no suite can tell
you a domain is unreachable. And `CLAUDE.md` rule 8 — a link must go somewhere,
and something must prove it — was written about hrefs pointing at routes that
had never existed. It reaches past the app's own routing too.

### The route to the bag

The bag had one way in: a small glyph at the top of the page. Adding a bottle
flashed a toast for four and a half seconds and then the screen said nothing at
all about how to pay. On a phone — roughly seven in ten of this shop's
customers — that corner is also the furthest point from the thumb.

No controller, service, model or migration was touched. The PHP that changed is
the two language files, one test and the test base class.

- **The glyph says something now.** An empty bag stays quiet furniture; a bag
  holding something becomes a gold-bordered pill with the count beside it in
  full. It had been a grey mark with a 1rem dot, between a language pill and a
  menu icon — three shapes of equal weight, one of which was the only way to
  pay — and the dot said "9+" past nine. 44px tall rather than 40.
- **`bag-bar.tsx`**, one component used three ways: pinned to the bottom of a
  phone on the home page and the shop, where the header scrolls away and takes
  the glyph with it; as a second row on the product page's existing buy bar
  rather than a second fixed bar on top of the first; and as a panel directly
  under the add-to-bag button, where "and now what?" is actually asked. Two
  rows and not three controls in one, because on a 360px screen a bag pill, a
  price and a gold button cannot share a line without the button shrinking
  below a thumb. The product page's end spacer is measured from the bar now
  instead of being the fixed `h-24` that assumed one row.
- **`order-steps.tsx`** — bag, details, confirmation, named on all three
  screens. A customer who has never bought here cannot tell a checkout that
  ends in one form from one that ends in five, and that is decided before they
  start. Only the step in hand is named at phone width; the numbers carry the
  rest. Not drawn over an empty bag.
- The toast was resting on the default bottom inset, which now belongs to a bar
  on every page that has one — so it was landing on top of the one control it
  was telling the customer to press.

### Two traps, both found writing one test

- **`assertSee` on a storefront word always passes.** Every page ships the whole
  of `lang/{locale}/storefront.php` as JSON inside `<script data-page="app">` —
  that is how React gets its words — and `assertSee` searches the whole
  response. So `assertSee('View bag')` passes on every page in the shop and
  `assertDontSee('View bag')` fails on every page in the shop, neither saying
  anything about what was rendered. **The first test written that way passed
  against a component that was returning `null`.**
  `Tests\TestCase::rendered()` strips the script blocks.
- **PHP and React disagree about Arabic plurals.** The four forms in these files
  are written for `choose()` in `i18n.ts` — 1 / 2 / 3-10 / 11+ — while PHP's
  own selector reads the same four as 0 / 1 / 2 / 3-10. `trans_choice` returns
  a different form from the one on screen, the singular included. Nothing is
  broken in the shop, where only React reads these keys; it is fatal to a test
  that builds its expectation that way.

### Verified

Pint, PHPStan at `--memory-limit=1G`, `tsc` and `vp check` green. **236 tests,
1,577 assertions**, green with the SSR process running.

Then over HTTP against MySQL, with a cookie jar and two bottles in the bag: the
bag line on the home page, the shop and the product page in both languages; the
three steps on the bag, the checkout and the order page in both languages with
`aria-current="step"`; the order page emitting the long WhatsApp host and no
occurrence of `wa.me`; that URL answering `200` from this machine; and a visitor
with an empty bag shown none of it.

Driving the cart over real HTTP needs the CSRF token, and the `XSRF-TOKEN`
cookie is encrypted _and_ URL-encoded in a curl jar — decode, then decrypt,
then post it as `_token`. Worth knowing before losing twenty minutes to a
string of 419s.

### Where it stopped

**`composer test` is broken and was not fixed**: it calls PHPStan without
`--memory-limit=1G` and dies at 128M. It predates this session, it is one line
in `composer.json`, and it means the command `CLAUDE.md` calls "the gate" does
not currently pass on this machine. Everything above was checked by running the
three tools separately.

The bank account and the WhatsApp number now have values at
`/admin/shop-settings`, so **bank transfer is being offered at checkout**. The
account number on this machine looks like placeholder digits. Nothing in the
code can tell the difference, and no session should assume it either — ask.

Still nobody's eyes. Motion, a bar sliding, the gold pill at Arabic phone
width: none of it can be read out of the HTML a server sends. `npm run check`
still reports a formatting issue in `README.md` that predates this branch and
was left alone.

---

## Session — 2026-12-13 — a picture for every note

The fragrance pyramid printed its notes as one line of text — "Saffron ·
Damask Rose · Cambodian Oud" — and the client asked for pictures: supplied by
us for the notes already in the catalogue, uploaded by staff for the ones they
add later, and replaceable from the admin.

`FragranceNote` is now a `HasMedia` model with one single-file `image`
collection and two square conversions, `thumb` (240) and `card` (640), both
**unqueued** — a note image is small, and a missing conversion would show as a
broken frame on any machine where the queue worker is not running. Single-file
is the point of the collection: re-uploading replaces, so a note can never show
one picture in the panel and another in the shop.

`/admin/fragrance-notes` gained a "Picture" section with a 1:1 image editor and
a thumbnail column in the list. `ProductDetailResource` now sends each note as
`{slug, name, image|null}` instead of a bare string, and the product page draws
a row of round medallions with the name underneath. `image` is null until
somebody uploads one, and the medallion then falls back to the note's first
letter in the display face — one note without a picture does not leave a hole
in the row. The picture carries `alt=""` on purpose: its name is already beside
it.

The ten demo notes have artwork, generated rather than borrowed. The house has
no photography of its raw materials and stock photographs carry a licence the
client has not agreed to, so `Database\Seeders\Support\NoteArt` draws each one
with GD: the material's own colour over midnight navy, one motif per note
(citrus wedges for bergamot, petals for the rose, grain for the two woods, a
resin drop for amber, pods for vanilla). Seeded from the slug, so every machine
draws the same picture. `NoteImageSeeder` attaches them and **skips any note
that already has an image**, so a real photograph is never painted over;
`--force-art` overrides that. `DemoCatalogSeeder` calls it at the end.

Two things worth keeping. GD's `imageantialias()` silently ignores
`imagesetthickness()`, which turned the wood grain into cobwebs until it was
switched off — the halving from 1600 to 800 does the smoothing instead. And a
thick GD line has butt ends, so a curve drawn in long segments shows a
staircase at every bend; the strokes step every 10–14 px for that reason.

Verified: `composer test` green — 240 tests, 1,602 assertions — and the pages
driven over HTTP against MySQL on port 8211. `/products/oud-royale` and
`/ar/products/oud-royale` both 200 with the note images in the server-rendered
markup, and every one of the ten conversion URLs answering 200. The admin side
is covered by `FragranceNoteImageTest` (the field exists, an upload lands, a
second upload replaces the first, and the picture can be taken away again) but
**the panel was not seen in a browser**, and neither was the medallion row:
there is still no browser automation on this machine.

One thing fixed on the way: the suite had been within a few megabytes of
php.ini's 128 MB limit, and the new image fixtures tipped it over —
`TRAPS.md` has why `php -d memory_limit=` on the gate does not help.

### Two things the client found the same day

Both in the panel and on the product page, both older than this session.

**Every uploader sat on "Loading — waiting for size."** `APP_URL` is
`localhost:8000`, the panel was open on `127.0.0.1:8000`, and the public disk
built its URLs from `APP_URL` — so FilePond, which fetches a file with XHR to
measure it, was asking another origin, and nothing answers with CORS headers.
The public disk's URL is now root-relative. `TRAPS.md`, `DECISIONS.md` 25.

**The main gallery image was blank while its thumbnails rendered.** `card` and
`full` are queued conversions and no worker had made them; `getUrl('full')`
names a file either way. `App\Support\MediaUrl` now asks
`generated_conversions` first and serves the original until the real size
exists, and the existing media was regenerated with
`media-library:regenerate --only-missing`.

The gallery's twelve-file cap is gone with them, and at the client's word the
8 MB per-file cap too — on every upload in the panel, products and notes
alike. What is left is PHP's own `upload_max_filesize` and the accepted mime
types, which still turn a RAW file away. Livewire caps a
temporary upload at 12 MB of its own accord and that would have become the
real limit unannounced, so `AppServiceProvider` now raises it to whatever PHP
allows: one ceiling to explain, not two. **A host with a smaller
`upload_max_filesize` is the thing to check if a large photograph is ever
refused — the panel no longer has an opinion.**

Then php.ini itself, on the client's word: `upload_max_filesize` 20M → **64M**,
`post_max_size` 25M → **72M** — it has to stay above the file size or PHP
discards the whole request body — and `memory_limit` 128M → **512M**, because
that is what gives way next: GD holds a decoded image, not a compressed one, so
a genuinely 64 MB photograph would be accepted and then fail while its
conversions were made. Backups beside the file, dated. Nothing in the
repository repeats any of the three numbers; `AppServiceProvider` reads the
first one and Livewire's rule follows it.

243 tests, 1,620 assertions, and the product page driven over HTTP against
MySQL with every image URL answering 200.

### Seen, at last

Not by this session — by the client, who sent screenshots. The panel's
uploaders and the product page have now been looked at by somebody, which is
how both bugs above arrived. **The pyramid's medallion row still has not
been**: it sits below the fold of the screenshot that found the blank bottle
shot. It is the one piece of this work nobody has confirmed with their eyes.

---

## Session — 2026-12-14 — the pictures that were there all along

Three things the client asked for, and one of them was not the bug it looked
like.

### The newsletter came off the home page

"Join the House · Be the first to discover new releases", an email field and a
Subscribe button. Behind them: `onSubmit={(event) => event.preventDefault()}`
and nothing else. No route, no controller, no table. A visitor typed their
address, pressed the button, and it went nowhere.

`ROADMAP.md` had carried this as open question 6 for the client, and the answer
came today: the house has no mailing service. So it is gone rather than wired
to a `subscribers` table — storing addresses nobody can send to collects
personal data the house cannot use, behind a button still promising to write.
The `home.newsletter.*` keys went with it, so nothing is left to suggest the
feature half-exists. `DECISIONS.md` 26.

### Six images uploaded, three slots black — and every conversion was fine

The client's screenshot of `/products/oud-royale`: five gallery thumbnails,
three of them empty. It reads exactly like the queued-conversion trap found
the day before, and it was not that. Every conversion existed, on disk and in
`generated_conversions`. `file_exists($media->getPath())` returned **true**
for all six.

They answered **403**, not 404. The files were on the wrong disk.

`SpatieMediaLibraryFileUpload` is a Filament field before it is a
media-library one. Given no `disk()`, it takes
`config('filament.default_filesystem_disk')` — `env('FILESYSTEM_DISK',
'local')` — and `local` is `storage/app/private`, which `public/storage` does
not point at. Media-library's own `disk_name` defaults to `public` and was
never consulted.

So the two ways a picture enters this app disagreed, and **the split is why it
stayed hidden**: seeders call `->toMediaCollection()`, take `public`, and
work. Staff uploads went through Filament, took `local`, and 403'd. Every demo
image is seeded, so the storefront looked right on a fresh machine and broke
only for the client — the one path no test and no seeder walks.

The four uploaders now name their disk. **Not** fixed by changing
`filament.default_filesystem_disk`, which is one line and would have covered
every future uploader too: that key also places Filament's exports, and the
orders table carries names, phone numbers and street addresses. A config that
makes images reachable must not quietly make an export of customer data
reachable.

`php artisan qadi:rescue-media` repairs rows written before the fix — moves
the original, re-points `disk` and `conversions_disk`, empties
`generated_conversions` so nothing is claimed before it exists, regenerates.
It leaves the private copy behind: a half-finished move must not lose a file
the client cannot upload again. `--dry-run` lists first. Run here on the four
stranded rows, then the queue drained by hand for the two queued sizes.

`TRAPS.md`, `DECISIONS.md` 27.

### What the suite was asking, and what it was not

`FragranceNoteImageTest` faked the `public` disk, uploaded, and asserted
`hasMedia('image')` — true no matter where the bytes went. The question was
whether a picture was attached. Nobody asked where.

`MediaDiskTest` forces `filament.default_filesystem_disk` back to `local`,
fakes **both** disks, and asserts the row's `disk` and that `local` is empty.
Faking only `public` is not enough: a write to a real `local` succeeds
quietly — and did, repeatedly. `storage/app/private/1` and `/2` held forty-odd
111-byte PNGs when this session opened, droppings from every past run of the
note test. They are gone with the rest.

The guard was checked by removing the fix and watching it fail, not by
watching it pass.

### The sixth image was never drawn at all

Six uploaded, five in the gallery strip — because `banner` is not a gallery
slot. It had been sent to the browser and declared in `types/catalog.ts` since
the collection was added, and **no component ever read it**. Found by grepping
`resources/js/` for the word, not by any test: the payload was correct the
whole time it showed nothing.

`/products/{slug}` now opens on it when there is one. The first attempt was
wrong and the correction is the useful part of this entry: it went up
full-bleed under `object-cover` with `animate-pan`, the drift written for the
home page's field photograph. Then the file was opened and looked at. It is
not a photograph — it is a composed poster, 720×360, with its own headline
("The Art Of Fragrance"), a strapline and three captioned marks laid out
inside a 2:1 frame. Covered into a 416px band at desktop width it lost three
fifths of its height, headline off the top and marks off the bottom, and the
pan then scaled and slid what survived. **A treatment had been chosen for a
kind of image the client had not sent, from the shape of the data alone.**

It is contained now, centred, capped at `max-w-[56rem]`, letterboxed into
midnight, no pan. The cap is the resolution talking: 720px stretched across a
desktop viewport is a near-threefold upscale and the headline went soft.
Decorative — `alt=""`, `aria-hidden` — because the name it illustrates is the
`h1` directly beneath, and because the plate's words are English and must not
be read aloud on the Arabic page.

`ProductBannerTest` asserts on the server-rendered `<img>`, and tells it from
the prop by the slashes: `data-page` escapes them, the markup does not. Also
checked by removing the render and watching it fail.

**The guard needed repairing too, and this is the sharper lesson.** Its
companion assertion — that a fragrance without a plate grows no band — was
keyed on `animate-pan`. The moment the plate stopped panning, that test went
on passing while asserting nothing whatever. It keys on a `data-banner` hook
now. A second assertion written in the same pass, that the plate is contained
rather than covered, was deleted outright: it read the whole page for
`object-cover`, which belongs to the related-fragrance cards further down, and
passed only because the fixture has no related products with pictures. **A
whole-page substring cannot ask a question about one element.**

Two things left for the client: the plate's text is English and baked into the
pixels, so `/ar` shows an English headline — a second image per locale is the
fix — and 720×360 is small for the job even contained. `DECISIONS.md` 28.

### The footer's icons point at the house now

Two of them had pointed at `instagram.com` and `facebook.com` themselves since
the footer was built — links that went somewhere, just not to QADI. The client
sent the real handles.

**Six, not three.** A separate account per country: Sudan where the house
began, Egypt where it trades. Egypt leads, because this shop ships inside
Egypt only. Each row is prefixed with its country rather than merged into one
strip of six marks — the two Instagram handles differ by a single dot,
`qadifragrance` against `qadi.fragrance`, and nothing on an icon says which is
which. Every link's accessible name is "QADI on :network, :country" in both
languages; without one a screen reader reads six links called "link".

The URLs arrived carrying `igsi`, `_t`, `rdid` and `share_url` — one-time
parameters from whichever phone copied the link. They expire, so the link
would rot quietly, and they describe the person who shared rather than the
house. Stripped to the canonical profile address; `SocialLinksTest` asserts
none came back.

Lucide dropped brand glyphs and keeps only Instagram and Facebook, so TikTok
is drawn in `social-icons.tsx` at the same weight. `aria-label="Email"` was
English written into a component, which the house rules forbid; it comes from
`lang/` now. `DECISIONS.md` 29.

### Still the client's word, and still unseen

The test does **not** call the networks. A suite that fetched Instagram would
be slow, flaky, and would tell them whenever anyone ran it, so it asserts the
links are rendered and spelled as given — not that the accounts exist.

And **nothing in this session was looked at**. No browser was available to it:
every claim above rests on the served HTML, the status codes and the suite.
The banner's height, the strength of its gradients and the alignment of the
two social rows are the pieces most likely to need a nudge once somebody opens
the page.

### Where the open questions stand

Question 6, the newsletter, is **closed** — the form is gone. Question 5 is
**half** closed: the handles are in, `hello@qadi.com` is still the address
printed on the brand book with nothing confirming anyone reads it. The
**WhatsApp number is still coming** — the client was waiting on it when the
handles arrived, and it lands in question 2, where the number on this machine
carries a Sudanese country code for a house trading in Egypt.

The trap count written into `CLAUDE.md` was wrong for the second time — "three"
once, then "twenty-one". It is thirty-three now, and the line says so. The
commit message on `0ccdd02` cites "TRAPS.md 34 and 35" and should not, twice
over: the entries in that file are headings and carry no numbers at all, and
this session added **one** of them — "Filament never asks media-library which
disk to use". Read the file, not that reference. Three sessions have now
miscounted this file in three different ways, which is the argument for never
writing the figure anywhere but here.

252 tests, 1,674 assertions. The storefront driven over HTTP against MySQL in
both languages: every image URL 200, six social links and six distinct
accessible names on every page, no placeholder surviving anywhere.

## Session — 2026-12-15 — the number arrived, and it was not the only one

**The WhatsApp number the last four sessions were waiting on came in:
`01000465388`, the client's own line.** It replaced the Sudanese number the
settings carried, and on the way in it exposed a failure with nothing to see.

### A number with no country code does not fail, it just reaches nobody

`Settings::whatsappNumber()` stripped the non-digits and stopped. That is
right for `+249960754111` and wrong for `01000465388` — the shape Egypt
writes, and the shape the admin field's own placeholder had been inviting.
The trunk `0` sits where the country code belongs, so WhatsApp gets
`phone=01000465388`, finds no account, and opens on an empty chat. No error,
no 404: the button works and reaches no one.

The translation now happens in `Settings::whatsappNumber()`, for the four
live Egyptian networks only, so the house's old Sudanese line still passes
through whole. `WhatsApp::link()` had three tests and all three passed it a
number that already carried its code, so the class was never asked the
question that mattered. `TRAPS.md` has the entry.

### Then the client's second sentence, which was worth more than the first

A buyer may be Sudanese and hold no Egyptian number — and the checkout
refused them. `EgyptianPhone` accepted `01[0125]XXXXXXXX` and nothing else,
and there was a **test asserting the refusal, named for it, green**:
`test_a_landline_or_a_foreign_number_is_refused`. It had looked like input
validation since checkout was built on 2026-11-27. It was a sales policy: a
Sudanese buyer at a Sudanese house's shop could not finish a checkout, and
the words they got —
"Enter an Egyptian mobile number" — told them the shop was not for them.

`App\Rules\MobilePhone` replaces it. What it refuses is a number nobody
could dial, never a number from elsewhere. Two stored shapes, one per number:
Egyptian stays `01XXXXXXXXX`, everything else keeps `+<code><number>`. The
tidier single E.164 column was considered and not taken — `DECISIONS.md` 30
has the reasons, the admin's search box among them.

One piece of friction was kept on purpose: a bare number with no country code
is refused, because `0912345678` is an ordinary Sudanese mobile and an
ordinary Egyptian typo in the same ten digits. So the hint under the phone
field on **both** checkout and contact now asks for the code before the field
is typed in, in both languages, rather than only the error asking after.

`MobilePhone::dialled()` is now the one place a stored number becomes a
dialling string. `ContactMessage::whatsappUrl()` had assembled one by hand as
`'20'.ltrim($phone, '0')` — correct for every number the old rule accepted,
wrong for every number it refused.

### Driven live, and then cleaned up after

A real order was placed over HTTP against MySQL on `+249 91 234 5678`:
QD-10014, stored as `+249912345678`, confirmation page rendering it, and
`/orders/track` finding it again from `00249 91 234 5678`. `0912345678` was
refused with the new message. Both hints were checked in the served HTML on
`/checkout`, `/ar/checkout`, `/contact` and `/ar/contact`.

The client asked for the test order off the database afterwards, so it went,
in one transaction, with the bottle it had taken put back on the shelf —
variant 6 from 4 to 5. Twelve orders left, all demo data.

**Nothing here was seen in a browser.** No browser was available to this
session either; every claim above rests on the served HTML, the status codes
and the suite. The checkout and contact hints are now a sentence longer than
the slot they sit in was designed for — they share a flex row with the field's
label — and that is the piece most likely to need a nudge once somebody opens
the page.

### Where the open questions stand

Question 2 is **closed**: the WhatsApp number is the client's and it is in the
settings, where staff can change it without a deploy. Question 5 is still
half — `hello@qadi.com` remains the brand book's address with nothing
confirming anyone reads it.

`BRIEF.md` 91 — "is the site for Egypt alone?" — had never been answered,
and the strict phone rule had been answering it the wrong way without anyone
deciding to. **Half of it is now settled**: a customer's phone may come from
anywhere. The other half is not, and this session did not touch it — shipping
is still a list of Egyptian governorates, so the shop sells to a Sudanese
phone at an Egyptian address and to nowhere else. If the client means to ship
outside Egypt, that is a shipping question, not a phone one.

The trap count is **thirty-four** — this session added one. `CLAUDE.md` rule 5
was updated to match, for the fourth time; the file itself says why the figure
should never have been written anywhere but there.

279 tests, 1,710 assertions, every static check clean. Both commits are
pushed to `origin/main`.

### Sudan became a place the shop delivers to

The client sells to Sudan at a rate of its own and does not want its states
listed. `governorates` holds two kinds of row now, told apart by a `country`
column with `App\Enums\ShippingCountry` as its closed list: Egypt
governorate by governorate, because the courier prices it that way, and a
whole country at one flat rate otherwise. The table keeps its name —
renaming it would move `governorate_id` on every order ever placed to buy
what a column already buys — so the _words_ changed instead: "Governorate or
country" in the field, "Destinations" in the admin, `destinations` in the
Inertia prop. `DECISIONS.md` 31.

The select groups by country. Ungrouped, "Sudan — EGP 500" sat among the
governorates and read as one of them.

It ships switched **off**, because the client has no rate for it yet. The
seeder has refused to invent one since Matrouh and New Valley were left
unlisted: an order the shop cannot cost is worse than an order it cannot
take. Cash on delivery stays available everywhere — asked directly, the
client said both methods apply.

The cart and the checkout had each built the destination list in a private
method of its own, which had to agree and nothing made it. One
`ShippingDestinationResource` now.

### The cart was not recognisable as a cart

The client's own report: customers were not finishing orders. Three things
were wrong at once and only the first was visible.

`ShoppingBag` is a handbag with a handle and at 18px in a dark header it
reads as a briefcase; `ShoppingCart` is the one shape a shopper recognises
without being taught. The pill is labelled now as well as drawn, once the
cart holds something. And the whole storefront said "bag" and «الحقيبة» —
defensible in English, not what an Arabic shopper calls it, and the client's
own word twice over was «السلة». One concept, one word per language, and it
is the word on the glyph.

The toast said what had happened and not what to do: it reads "Added to your
cart. Open the cart to complete your order." and carries a button to the
cart in the page's own language. `DECISIONS.md` 32.

### Laravel's logo was in the tab, and its name in the title

For three weeks. `APP_NAME` was never changed from the starter kit's
default, `VITE_APP_NAME` inherits it, and `public/` still held the kit's
three icons. It is the first thing a customer sees of the house and the one
part of the window a page does not draw, which is why no test caught it.

`public/favicon.svg` is the same `QadiMark` the header draws, lifted from
the component with its transforms intact. The raster sizes and the 1200×630
card were rendered from those same paths, so none can drift from the
designer's artwork. The head carries `og:` and `twitter:` tags and a
description in the page's own language, because an Inertia page gives a
crawler a mount point and little else.

Then the client sent a screenshot and the logo was still there — of the
**admin** tab. Filament renders its own layout and emits no icon link at all
unless a panel names one. And a favicon is cached harder than anything else
a browser keeps, so every icon URL carries `?v=` from
`App\Support\Brand::VERSION`. `DECISIONS.md` 33.

### The shop was built as the host would receive it, and it was broken

`qadi:content-dump` writes the catalogue, the pictures' rows, the shipping
rates as the shop has edited them and the settings — and no orders, carts,
contact messages or accounts. Twelve test orders on a live shop are sales
the client did not make, and `Order::nextNumber()` counts from the last id,
so they would have numbered the first real order QD-10013.
`--with-schema --with-admin` makes a single file for a host with no
terminal.

Then the bundle itself was built — no dev dependencies, `APP_DEBUG` off, SSR
off — and **driven over HTTP from that copy**. It served HTML at 200 and
loaded no CSS and no JavaScript at all: `public/hot` had travelled with it.
Vite writes it while `npm run dev` runs, git never carries it, an upload
does, and with it present every page asks a dev server on the uploader's
laptop for its assets. Nothing in the suite can see that file; only driving
what will actually be uploaded can. `TRAPS.md`.

The same run caught Sudan listed at 0.00 — free delivery to another country,
decided by nobody — which the export had already carried. Both the export
and the check refuse that now.

### Live, and what the real host taught

**The shop is up at `https://qadi-perfumes.com`.** The client uploaded it;
this session had no access to the host and said so.

Two failures came back, and both are now in `TRAPS.md` because both are the
file's own subject — green suite, broken live:

- `/shop` answered 500 while every other page worked. `ext-intl` was off,
  which a shared host does by default, and `Money::format()` builds a
  `NumberFormatter`. The shop prints its filter's price range even when the
  catalogue is empty, so it is the one page that formats a price whatever
  the data.
- Every picture answered 404 while `storage:link` and the check both
  reported a good link. They were truthful about the wrong folder: the host
  serves `public_html` and the link was made inside the app's own `public/`.

`qadi:preflight` was written for this session and changed twice because of
it. It now fetches the icons and a real picture **over HTTP** rather than
looking on disk — a disk check had already failed a site that was serving
its favicon perfectly. It reports the hot file, the built assets, the
storage link, writable directories, the database and its pending
migrations, a destination listed at no charge, the WhatsApp number, an admin
account, `APP_DEBUG`, `APP_KEY`, `APP_URL`, the three extensions, the queue
and SSR, and exits non-zero on anything a customer would meet.

### Where it stopped

The storefront, the admin, the catalogue, the pictures and `/shop` all work
on the host, confirmed by the client. Left for them, with the lines written
out in `DEPLOY.md`: the two cron entries — `schedule:run` for the unpaid
transfer sweep, and `queue:work --stop-when-empty` which is this shop's
substitute for a worker, without which a picture uploaded in the admin never
gets its resized copies — and a look at the live site with their own eyes,
ending with a test order deleted so the first real one is QD-10001.

Still waiting on the client: **the delivery rate to Sudan** and its window;
the row is there and one number and one toggle list it. The bank account on
the host is whatever they filled in, and nothing in the code can tell a real
account from digits typed to see the page work.

The trap count is **thirty-seven** — this session added three.

304 tests, 1,843 assertions, every static check clean.

## Session — 2026-12-16 — who is allowed in the back office

The ask, from the client through Hashim: screens for entering users, for
setting what they may do, and for the screens they may reach — plus a
seeder for a super-admin, because that is the step that makes the rest of
it administrable.

### What was there

More than nothing and less than it looked. `spatie/laravel-permission` was
installed, `RoleSeeder` created three role names, and
`User::canAccessPanel` let any of the three in. Past that door there was
no authorization anywhere in the panel: `staff` could open
`/admin/shop-settings` and read — and change — the bank account customers
transfer money to. There was no screen for making a staff account at all.
`php artisan qadi:admin`, on a terminal, was the only way anybody became
an administrator.

### What was built

`App\Enums\PanelArea` is the back office screen by screen: ten cases, each
with `area.view` and `area.manage`. Twenty permissions, named in exactly
one place, which is the only thing between `orders.manage` being granted
and `order.manage` being checked. The enum also carries each screen's
sidebar group and the sentence under its checkbox, so the role editor and
the sidebar cannot describe the same screen differently.

The checks are policies — `App\Policies\PanelPolicy` and eight subclasses
that declare nothing but their area. **Not** `canViewAny()` on the
resources, which was the first attempt and is a trap: Filament asks the
resource when it builds the sidebar and asks the policy when the page
authorises itself, so that version hid the link and left `/admin/users`
answering 200. It is in `TRAPS.md`.

`/admin/users` opens on the accounts that hold a role, with tabs for
customers and for everything — granting an existing shopper their first
role is how somebody who already buys here becomes staff, and without
that tab the only way to find them is to know their email by heart.
`/admin/roles` draws the ten screens as a grid, open and change side by
side, each box with a line about what it allows.

`SuperAdminSeeder` reads `config/qadi.php`; with no password set it
generates one and prints it once. No default password is written anywhere
in this repository, and none should be: it would be the shop's front
door, in a public git history.

### Three things that only showed up outside the suite

**The super-admin bypass was too wide.** `Gate::before` returning a
blanket `true` also answered `delete` on the owner's own account and on
the role the seeder needs, so every integrity guard was bypassed for
precisely the person most able to lock the shop out of itself. It answers
for the twenty permission names and nothing else now. Caught by a test
written to assert the guard, which is the only reason it was caught.

**A key added in `mutateFormDataBeforeCreate` is silently dropped** if the
model does not declare it fillable. `CreateUser` set `email_verified_at`
there, the column stayed null, and the form reported success — the new
member of staff would have been refused at a login screen that does not
say why. `assertHasNoFormErrors()` passed throughout.

**The seeder left the live shop's roles empty.** It was written to grant
defaults only to a role it creates itself, so that re-running it could
never undo an afternoon of somebody deciding who does what. On a fresh
database that is right and the whole suite agreed. On MySQL, where the
three roles had existed since long before there were permissions to hold,
it skipped all three and left them with nothing: the owner still got in
through `Gate::before`, and everybody else would have signed in to an
empty sidebar. The rule is "while the role holds no permissions at all"
now. `RefreshDatabase` means every test starts on the fresh path, so both
cases are asserted explicitly.

### Where it stopped

Every screen was driven over HTTP against MySQL through the real login
form, as a super-admin, as `staff`, and as a `catalogue-editor` role
invented in the panel: the sidebar, the dashboard widgets and eight paths
answer differently for each, in the right places. The throwaway accounts
were deleted afterwards.

**Nobody has seen either screen rendered.** The role editor's grid at
phone width in particular — twenty checkboxes two to a row, each with a
description under it.

One thing is left for the deploy, and it is in `DEPLOY.md` step 10: run
`php artisan db:seed --class=RoleSeeder` on the host, or `admin` and
`staff` sign in to nothing.

The trap count is **forty** — this session added three.

337 tests, 1,916 assertions, every static check clean.
