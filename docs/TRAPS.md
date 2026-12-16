# Traps

Bugs this project has actually shipped, each of which **passed a green test
suite**. Read this before writing tests, not after.

## Why the suite misses them

1. **Engine divergence.** Tests run on SQLite `:memory:`; production is MySQL 9.
   The difference has cut in both directions.
2. **No browser in the loop.** React never executes during `php artisan test`.
   An Inertia prop of the wrong _shape_ passes every server-side assertion.
3. **Test requests do not look like browser requests.** A test passes real PHP
   types; a browser form posts strings.
4. **Nothing follows a link.** Every test renders one page and reads its props.
   An `href` is just a string in a React component until somebody clicks it,
   and six of them pointed at nothing for weeks. See below.

So: after every feature, seed realistic data and drive the real routes over HTTP
against the live MySQL server with a cookie jar and a CSRF header. Then state
plainly whether anything was actually seen rendered.

---

## Caught the hard way

### MySQL gives JSON columns a binary collation

`where('name', 'like', '%rose%')` on a translatable column matched `rose` and not
`Rose`, while the rest of the schema is `utf8mb4_0900_ai_ci` and matches either
way — which makes it easy to blame the data. SQLite draws no such distinction and
matched both, so the suite was green. Found only by using the live site.
**Fix:** `App\Support\TranslatedSearch`, which lowers and casts both sides
(`lower(cast(name as char)) like ?`) and behaves identically on both engines.
Columns come from an allowlist, never from input.

### The paginator has two different `links`

`meta.links` is the array of numbered page buttons. Top-level `links` is an
object of `{first,last,prev,next}`. Reading the latter throws
`links.map is not a function` in the browser — reported by the user, invisible to
the suite. **Guarded by** `ShopTest::test_the_pager_links_are_where_the_page_component_reads_them`.

### A browser posts `"2"`, not `2`

`POST /cart` returned 500 live while every cart test passed. Laravel's `integer`
validation rule **checks without casting**, so the string reached a typed
`int $quantity` signature. **Fix:** explicit `(int)` casts in the controller,
plus a regression test that posts strings the way a form does.

### A single `JsonResource` is wrapped in `data`

`product.name` did not exist; `product.data.name` did. Call `->resolve()` in the
controller for a single resource, and keep the wrapper for collections that need
pagination meta.

### `<=>` is MySQL-only

Used in a relevance `orderByRaw`; it took down the whole SQLite suite. Replaced
with `case when fragrance_family_id = ? then 0 else 1 end`. Prefer portable SQL.

### A half-saved product

A duplicate SKU on the second variant row raised errors _and_ committed the
product and the first variant. **Fix:** `->databaseTransactions()` on the panel
plus a repeater-level cross-row SKU rule.

### A repeater ordered on the wrong table

`orderColumn('sort_order')` on the notes repeater produced
`no such column: fragrance_notes.sort_order` — `sort_order` lives on the join.
**Fix:** the `ProductNote` model and pointing the repeater at `noteAssignments`.

### `useForm({})` does not track `router.post`

The Add-to-bag button would never have shown its "Adding…" state. Use local
`useState` with `onStart` / `onFinish`.

### `->with('flash', ...)` is not Inertia's flash

Every cart toast — "Added to your bag", every out-of-stock refusal, the gift
box refusal — was flashed to a **session key named `flash`**. Nothing shares
that key into the page, and the toaster (`use-flash-toast.ts`) listens on
Inertia's own flash channel, so the browser showed nothing at all. Four cart
tests asserted `assertSessionHas('flash.toast.type', ...)` and passed, because
the key really was in the session; it simply never travelled any further.
**Fix:** `Inertia::flash('toast', [...])` then `back()`. Note that Inertia's
flash lands **beside** `props` on the page object, not inside it, so
`assertInertia` cannot see it either — assert
`viewData('page')['flash']['toast']`. **Guarded by**
`CartTest::test_adding_to_the_bag_flashes_a_toast_onto_the_next_page`.

### InnoDB will not drop the index a foreign key is standing on

Replacing `unique(cart_id, product_variant_id)` with
`unique(cart_id, product_variant_id, with_box)` failed on MySQL with errno 1553,
_Cannot drop index … needed in a foreign key constraint_ — the `cart_id`
foreign key was using it. SQLite rebuilds the whole table for a schema change
and never sees this, so the migration was green in the suite and died against
the real database. **Fix:** create the replacement index first, drop the old one
in a second `Schema::table` call. The same ordering applies in reverse in
`down()`.

### Inertia shares props on the way _in_, before route middleware

`HandleInertiaRequests::share()` runs in the Inertia middleware's `handle()`
**before** `$next($request)`, so anything a route's own middleware sets is not
in place yet. Reading `app()->getLocale()` there eagerly reported the
application default on every page — the whole storefront answered in English
while the URL, the `<html lang>` and the routes all said otherwise. A closure
fixes it, because Inertia resolves closures at render time. **Anything a route
middleware decides must be shared as a closure, never as a value.** Guarded by
`LocaleTest::test_the_root_is_english_and_the_ar_prefix_is_arabic`.

### An optional route parameter only matches at the end of a URI

`Route::prefix('{locale?}')` cannot match `/shop` — Laravel's compiled regex
allows an omitted segment only in the trailing position, so `/ar/shop` worked
and `/shop` was a 404. The storefront is therefore registered twice: once at
the root for English, once under `/ar` with `ar.`-prefixed route names, and
`App\Support\Locale::route()` picks the right name. A plain `route('cart')`
in a controller silently sends an Arabic reader back into English.

### `Route::permanentRedirect` throws the query string away

The legacy `/en/...` redirect looked right and was tested with a bare path.
Live, `/en/shop?family=oud&sort=newest` landed on `/shop` with no filters —
Laravel's redirect route substitutes URI parameters into the destination and
stops there. A shop link is mostly query string, so the redirect is a closure
that reads `$request->getQueryString()` and appends it. Guarded by
`LocaleTest::test_the_old_english_urls_are_redirected_to_the_root`, which now
asserts a path _with_ a query.

### Half an Arabic form: Laravel's own validation messages are English

The contact form's Arabic page returned `أدخل رقم موبايل مصري` and
`The name field must be at least 3 characters` **in the same error bag**. A
custom rule and a `messages()` override are translated because the project
wrote them; everything Laravel generates itself — `required`, `min`, `max`,
`email`, `enum` — fell back to English because there was no
`lang/ar/validation.php`. The checkout had the same hole since it was built and
no test saw it: the suite asserted _which_ fields failed, never what the
sentence said.

`lang/ar/validation.php` now holds the rules the storefront's two forms use,
plus an `attributes` list so a message names the field as the customer sees it
rather than as the column is spelt. It is deliberately not the full published
file: anything missing falls back to English key by key. Guarded by
`ContactTest::test_the_arabic_form_answers_entirely_in_arabic`, which rejects
any run of three Latin letters in the bag.

One Arabic trap inside the trap: a count between 3 and 10 takes a plural
(`3 أحرف`) and 11 upwards a singular (`11 حرفًا`), and one validation line
cannot know which it will get. The message says `:min من الأحرف`, which is
correct for both.

### A new storefront page wears the starter kit's sidebar

`resources/js/app.tsx` picks a layout by component name and falls through to
`AppLayout` — the signed-in account shell, with Laravel's sidebar, Dashboard,
Repository and Documentation links. A storefront page has to be named in
`storefrontPages` to opt out of it. `contact/index` was not, so the contact
page shipped wrapped in the account shell while being, in every other respect,
correct.

Two things make this one easy to miss. Inertia renders on the server here, so
the wrong chrome is in the HTML from the first byte rather than flashing in
late — a controller test and an `assertInertia` both pass, because the props
and the component name are right. And a live HTTP check only catches it if you
grep for what should **not** be there: the run that missed this one grepped the
same HTML for `Write to us`, found it, and moved on.

When adding a storefront page, add its prefix to `storefrontPages`, then
confirm against the live page that `Dashboard` and `Documentation` do not
appear in it.

### The Arabic font was loaded without any Arabic in it

Two faults, both silent, both at once.

`bunny('Cairo', { weights: [...] })` in `vite.config.ts` defaults `subsets` to
`['latin']`. The shop was downloading, and preloading, a Cairo whose
`unicode-range` stopped at U+00FF — no Arabic glyph in the file. Every stack
pointed at Cairo and no Arabic character ever reached it.

And a Tailwind font utility beats the `:lang(ar)` rule. `:lang(ar)` lives in
the base layer, `.font-sans` and `.font-display` in utilities, and both have
the same specificity, so the later one wins. The home page's own motto —
`font-display`, Dancing Script, which has no Arabic either — fell past every
named face to the operating system's idea of a cursive.

Both are fixed by the same idea rather than by a specificity fight: **Cairo is
in every stack**, directly behind the Latin face it partners. Fallback is
per glyph, so Latin still renders in Archivo or Dancing Script exactly as
before, and only the characters those faces cannot draw reach Cairo.

Nothing looks broken when this is wrong — Arabic still renders, in a font
nobody chose. `TypographyTest` checks that a served page carries a Cairo
`@font-face` with `U+0600-06FF` in it, and that every stack in `app.css`
names Cairo.

### Factory `unique()` exhaustion

`fake()->unique()->randomElement([...6 items])` threw `Maximum retries of 10000
reached` at 13 products. The slug already carries a uniqueness suffix, so the
name does not need `unique()`.

---

### A link is not tested by rendering the page it is on

The header, the footer and the home page's primary gold button carried four
hrefs with no route behind them — `/collection`, `/shipping`, `/returns`,
`/orders/track`, each a 404 in both languages — and two query strings the shop
ignores, `?type=gift` and `?type=discovery`, which showed the whole catalogue
while claiming to filter it. The storefront's furniture is on every page, so
these shipped more often than any other bug in the project.

Every one of them survived a suite that renders pages and asserts on props,
because an `href` is a prop like any other and `assertSee` on a page that
_contains_ a link says nothing about where the link goes. `DECISIONS.md` 22 has
what each now points at and why.

**How to catch it:** `ChromeLinksTest` holds the chrome's destinations as a
list and fetches each one in both languages. Beyond that, crawl: fetch every
storefront page, pull every internal `href` out of the HTML, and fetch those
too. It takes a minute and it is the only thing that would have found this.

A second lesson in the same pass: `/shop?occasion=special` resolves _and_
filters, so it looked like the right fix for the Gift Guide — but the
controller validates the slug against the `occasions` table, which staff edit
in the admin. A hardcoded filter in shared furniture is a dependency on a row
nobody knows is load-bearing; it was dropped rather than shipped.

### A translation key can exist, be correct in both languages, and never be called

`shop.with_gift_box` was written as `:price with gift box` and
`:price مع علبة الهدية`, and `ProductCard` printed
`{product.boxPrice.formatted} with gift box` as prose in the component instead.
Arabic readers got an English clause in the middle of an Arabic card, on the
shop grid, the home page and every product's related row.

Nothing failed: the key is valid, the page renders, and no test compares a
rendered card against the locale it was rendered in. **Grep for the English
you expect to find in `lang/en` and nowhere else** — a bare English word inside
a `.tsx` file under `pages/` or `components/storefront/` is the whole bug.

### `/orders/track` is an order numbered "track"

`Route::get('orders/{order}')` was registered before the new `orders/track`,
and Laravel matches in the order routes are declared. `/orders/track` resolved
to the confirmation page looking for an order whose number is `track`, found
none, and returned 404 — the same 404 a dead link gives, on a page that had
just been built and tested. The group goes **above** the checkout group in
`routes/web.php`, and the comment there says why.

Worth remembering generally: every static path under a segment that also takes
a route parameter has this problem, and nothing warns about it.

### A cookie read off a test response cannot be handed back

`$this->withCookie('bag_token', $value)` looks like "the browser sends this
cookie". It is not: `MakesHttpRequests::prepareCookiesForRequest()` **encrypts
every value it is given**, because that is what the application's own
`EncryptCookies` middleware will undo. Passing it the encrypted value read off
a previous response encrypts it twice, and `$request->cookie()` then returns
the inner ciphertext — a non-empty string that looks plausible and matches
nothing.

The failure is quiet in a specific way: the cookie arrives, nothing throws, and
the feature simply behaves as though it were absent. `CartMemoryTest` hands
back the plain token off the `carts` row and asserts separately that the
response set the cookie at all.

A second trap in the same file: the `CookieJar` is a singleton the test keeps
between requests, and `AddQueuedCookiesToResponse` does not unqueue what it
applies. A cookie queued by the first request reappears in the headers of the
second, so a response header is not evidence about the request that produced
it — assert on `Cookie::queued()` instead.

### `assertSee` on a storefront string always passes

Found 2026-12-06, writing the first test in this project that asked
whether a word reaches the screen. Every storefront page ships the whole
of `lang/{locale}/storefront.php` as JSON inside
`<script data-page="app">` — that is how React gets its words — and
`assertSee` searches the entire response body. So **`assertSee('View
bag')` passes on every page in the shop, and `assertDontSee('View bag')`
fails on every page in the shop**, neither of them saying anything about
what was rendered. A test written that way passed against a component
that was returning `null`.

`Tests\TestCase::rendered()` strips every `<script>` block and returns
what is left. Use it for any assertion about a visible word; `assertSee`
is still fine for markup that only ever appears rendered, such as an
`href` or a `role`.

### PHP and React disagree about Arabic plurals

`cart.bottles` and `cart.in_bag` carry four forms — `1|2|3-10|11+` —
which is what `choose()` in `resources/js/lib/i18n.ts` implements. PHP's
own selector reads four Arabic segments as `0|1|2|3-10`, so
`trans_choice()` on these keys returns a different form from the one the
browser shows, including for a count of one.

Nothing is broken in the shop: these keys are read only by React. But a
test that builds its expected string with `trans_choice` will fail
against correct markup, which is how this was found. Assert the form
literally, or assert on a key that is not counted.

## Environment traps

### Git Bash mangles Arabic in a command line

`curl --data-urlencode "city=<arabic>"` posted `?????`: Windows hands
command-line arguments to a program in the ANSI codepage, so the text was
already destroyed before curl saw it. It looks exactly like a database
charset bug, and half an hour was spent proving the connection was utf8mb4
all along. **Write the request body to a UTF-8 file and post it with
`--data-binary @file`**, and set `PYTHONIOENCODING=utf-8` before printing
Arabic from a helper script.

### `APP_URL=http://localhost:8000:8000`

A duplicated port in `.env` was the single root cause of three unrelated-looking
failures: Symfony rejected the URI (`Invalid URI: Host is malformed`), which
broke `artisan serve` and `queue:listen`, which broke `wayfinder:generate`, which
broke `npm run build` with a `RolldownError`. **Wayfinder runs inside the Vite
build, so any artisan failure surfaces as a frontend build error.** Check `.env`
before debugging the bundler.

### `DB_CONNECTION` left commented out

Laravel silently fell back to SQLite and migrations ran against a stray
`./qadi` SQLite file instead of MySQL. That file is now gitignored. If data
"disappears", check which connection is actually active.

### `ext-intl` is required

Filament v5 and `App\Support\Money` both need it; Composer refuses to install
without it. Enabled in `C:\php\php.ini` on the dev machine (backup at
`C:\php\php.ini.bak-qadi`).

### The upload ceiling is php.ini's, and only php.ini's

**2026-12-13.** No upload field in the panel sets a size any more, at the
client's word. What decides is `upload_max_filesize`, raised on this dev
machine from 20M to **64M**, with `post_max_size` at **72M** — it has to
stay above the file size or PHP discards the whole request body and the
form comes back empty with no error worth reading. Backup of the file
before the change: `C:\php\php.ini.bak-2026-12-13`.

Livewire's own 12 MB cap on a temporary upload would have become the real
limit unannounced; `AppServiceProvider` derives its rule from
`upload_max_filesize`, so raising php.ini is now the only move needed —
nothing in the repository repeats the number.

`memory_limit` was raised with it, 128M to **512M** (backup:
`C:\php\php.ini.bak-2026-12-14`), because it is what gives way next: GD
holds a decoded image rather than a compressed one, so a genuinely 64 MB
photograph would be accepted and then fail while its conversions were
being made. The suite's own `ini_set` in `Tests\TestCase` stays — it is
there for whatever machine runs the tests, not for this one.

**A production host will have its own, smaller, values.** If a large
photograph is refused there, or an upload succeeds and its conversions do
not appear, these three lines are the first thing to look at.

### `wa.me` does not resolve on a filtered connection

Found live, 2026-12-06. The order page's WhatsApp button was correct in every
respect — digits only, no plus sign, the message URL-encoded — and the browser
answered `dnsNotFound`. `wa.me` is a separate domain from `whatsapp.com`, so a
network that filters link shorteners kills the button while WhatsApp itself
resolves normally. On the dev machine `whatsapp.com`, `api.whatsapp.com`,
`about.me` and `telegram.me` all resolved; only `wa.me` timed out, through the
router and through `8.8.8.8` alike.

Every WhatsApp link now goes through `App\Support\WhatsApp`, which builds the
documented long form `https://api.whatsapp.com/send?phone=…&text=…`. The host
lives in that one class. It had been written out by hand in three files, which
is why there was no single place to fix.

Two lessons beyond the host. The link had a test, and the test asserted the
broken URL — a test pins what you wrote, not what works, and no suite can tell
you a domain is unreachable. And a link that renders is not a link that goes
somewhere: `CLAUDE.md` rule 8 was about hrefs pointing at routes that never
existed, and this is the same rule reaching past the app's own routing.

### A WhatsApp number without a country code opens a chat with nobody

Found while setting the client's real number, 2026-12-15. `Settings::
whatsappNumber()` stripped the non-digits and stopped there, which is right
for `+249960754111` and wrong for `01000465388` — the shape an Egyptian
writes, and the shape the admin field's own placeholder used to invite. The
trunk `0` sits where the country code belongs, so WhatsApp receives
`phone=01000465388`, finds no such account, and opens its app on an empty
chat. No error, no 404, nothing to notice: the button works, it just reaches
no one.

The translation now happens in `Settings::whatsappNumber()`, where the single
caller is, and only for the four live Egyptian networks — the house's old
Sudanese line still passes through untouched. `SettingsWhatsAppNumberTest`
covers the five shapes staff type.

The lesson is the failure mode, not the regex. `WhatsApp::link()` had three
tests and all three passed a number that already carried its code, so the
class was never asked the question that mattered. A fixture written in the
correct shape is a fixture that cannot catch the incorrect one.

### `public/hot` makes a live shop load nothing, at HTTP 200

Found while building the upload bundle, 2026-12-15. Vite writes
`public/hot` while `npm run dev` runs, holding the dev server's address.
`.gitignore` carries it, so git never does — and an FTP upload copies the
folder as it stands. With that file present, `@vite` stops reading the
build manifest and points every page at `http://[::1]:5173`: the shop
answers 200, serves its HTML, and loads no CSS and no JavaScript at all.
On the host that address is the uploader's own laptop, so it fails for
everyone else and works for whoever uploaded it, if their dev server
happens to be running.

Nothing in the suite can see this. The file does not exist in a test run,
the pages render, every assertion passes. It is visible only by driving a
copy of what will actually be uploaded, which is why the bundle is built
and driven before it leaves the machine.

`php artisan qadi:preflight` fails on it, with the other things that can
only go wrong on a host: a missing `public/build`, an unlinked
`public/storage`, pending migrations, `APP_DEBUG` on, a missing admin
account, a destination listed at no charge.

### `ext-intl` takes one page down and leaves the rest standing

Found on the client's first deploy, 2026-12-15. `/shop` answered 500 on the
host; the home page, the contact page, the legal pages and the whole admin
panel worked. It reads as a bug in that one page, and the stack trace is
sixty frames of middleware with the message scrolled off the top.

`Money::format()` builds a `NumberFormatter`, which is `ext-intl`, and the
extension is off by default on a good deal of shared hosting. The shop is
the only page that formats a price **whatever the data**: it prints the
filter's price range even when the catalogue is empty, so it fell over on a
shop with no products in it yet.

Nothing in the suite can see this — the dev machine has `intl`, and a test
that skipped without it would be a test nobody notices. `qadi:preflight`
names the extension, the page it takes down, and the cPanel menu that turns
it on.

### A perfect symlink in a folder nobody serves

Same deploy. `php artisan storage:link` reported success, `qadi:preflight`
reported `public/storage | linked`, and every bottle on the site answered 404.

Both were telling the truth about the wrong folder. On a shared host the
document root is `public_html`, and the app sits elsewhere; `storage:link`
makes the link inside the app's own `public/`, which is served by nobody.
The link has to be made where the document root is:

```bash
ln -s /home/<user>/qadi/storage/app/public /home/<user>/public_html/storage
```

The lesson is the one the icons taught an hour earlier in the same session:
a disk check answers a question nobody asked. `qadi:preflight` now takes the
first `media` row, builds the URL the page would build, and fetches it — and
the icons are fetched the same way, after the check reported a missing
favicon on a site that was serving one.

### A queued conversion is a URL to a file that is not there

Found by the client, 2026-12-13, on `/products/oud-royale`: the three
thumbnails under the main image were all fine and the main image itself
was blank. A product's `thumb` conversion is unqueued, its `card` and
`full` are queued — so when the worker is not running, or died between
the upload and the job, `getUrl('full')` happily returns an address for
a file that was never written. 404, and a hole where the bottle goes.

`generated_conversions` on the media row is the record of what actually
exists. `App\Support\MediaUrl::for()` reads it and serves the original
when the size asked for is missing: heavier than it should be, which is
the right way round. `php artisan media-library:regenerate
--only-missing` makes the real ones afterwards.

The queue is in `composer dev`. A machine running `php artisan serve`
alone has no worker at all, which is exactly where this was found.

### An absolute media URL leaves every admin preview on "Loading"

Found by the client, 2026-12-13, on `/admin/products/oud-royale/edit` and
on a note's edit page. Every uploader showed its files greyed out, named,
and stuck on **Loading — waiting for size**, while the very same images
rendered fine on the storefront.

Nothing was wrong with the files. `APP_URL` is `http://localhost:8000`,
the panel was open on `http://127.0.0.1:8000`, and the public disk built
its URLs from `APP_URL` — so the page was asking a _different origin_ for
its pictures. An `<img>` does not mind that; FilePond does, because it
fetches the file with XHR to measure it before drawing the preview, and
nothing in the app answers with CORS headers. The request dies silently
and the panel waits forever.

The public disk's `url` is now `/storage`, root-relative, so media
follows whatever host served the page. Two lessons: a cross-origin URL
fails in a way that looks like a slow upload rather than an error, and
the storefront working proves nothing about the panel — `<img>` and
`fetch()` have different rules.

### `artisan test` cannot be given a memory limit from the outside

Found 2026-12-13, adding pictures to the fragrance notes. The suite had
been sitting at ~128 MB; three tests that upload a fake image pushed its
peak to ~134, and php.ini here allows 128 — so the run ended with
`Allowed memory size exhausted` inside Symfony's mime guesser, reported
as "Premature end of PHP process", which reads like a broken test rather
than a full process.

`php -d memory_limit=512M artisan test` does **not** fix it: `artisan
test` spawns PHPUnit as a child process and passes no PHP flags to it,
so the flag reaches the parent only. Running
`php -d memory_limit=512M vendor/bin/phpunit` works but is not the gate.
The limit is therefore raised from inside the process, in
`Tests\TestCase::setUp()`. Same 128 MB default as the PHPStan trap below,
and the same lesson: a tool that dies on memory does not say so plainly.

### Filament never asks media-library which disk to use

Found by the client, 2026-12-14, on `/products/oud-royale`: six pictures
uploaded through `/admin`, five slots on the page, three of them black.
It reads exactly like the queued-conversion trap above — and it is not.
Every conversion existed, on disk and in `generated_conversions`.

`SpatieMediaLibraryFileUpload` is a Filament field before it is a
media-library one. With no `disk()` of its own, `BaseFileUpload::getDiskName()`
returns `config('filament.default_filesystem_disk')`, which the package
defines as `env('FILESYSTEM_DISK', 'local')`. `.env` says `local`, and in
Laravel 11+ `local` is `storage/app/private` — a directory `public/storage`
does not point at and no URL reaches. Media-library's own `disk_name`
defaults to `public` and was never consulted.

So the two ways a picture enters this app disagreed, and the split is why
it stayed hidden: seeders call `->toMediaCollection()`, take
media-library's `public`, and work. Staff uploads went through Filament,
took `local`, and 403'd. Every demo image was seeded, so the storefront
looked right on a fresh machine and broke only for the client.

`file_exists($media->getPath())` returns **true** for a stranded file —
it is there, just not anywhere a browser can ask for. Check `$media->disk`,
or fetch the URL over HTTP; the status is 403, not 404, because the
request falls through to Laravel rather than hitting a missing file.

The four uploaders are pinned with `->disk('public')` —
`ProductMedia::DISK` carries the reasoning. Not fixed by setting
`filament.default_filesystem_disk`: that same default places Filament's
exports, and an export of orders carries customer addresses.

`php artisan qadi:rescue-media` moves rows written before the fix and
rebuilds their conversions; `--dry-run` lists them first. It leaves the
private copy behind on purpose — a half-finished move must not lose a
file the client cannot re-upload.

**What the suite was asking.** `FragranceNoteImageTest` faked the `public`
disk, uploaded, and asserted `hasMedia('image')` — true regardless of where
the bytes went. The question was whether a picture was attached; nobody
asked where. `MediaDiskTest` now forces
`filament.default_filesystem_disk` to `local`, fakes **both** disks, and
asserts the row's `disk` and that `local` is empty. Faking only `public`
is not enough: a write to a real `local` succeeds quietly.

### A resource's `canViewAny()` hides the link and leaves the URL open

2026-12-16, while gating the panel. Filament asks the **resource** when it
builds the sidebar and asks the **policy** when a page authorises itself:
`ListRecords` goes through `getViewAnyAuthorizationResponse()`, which does
not consult a `canViewAny()` written on the resource. The override hook
that does exist covers `canCreate()`, `canEdit()` and `canView()` only,
and the framework's own comment on it says to use policies instead.

So the obvious way to gate a screen — a `canViewAny()` on the resource —
removes it from the sidebar and leaves `/admin/users` answering 200 to
anybody who has seen a colleague's screen. A test that asserts the
navigation is hidden passes while the door stands open.

Every check in this panel is a policy under `App\Policies`, and
`StaffAccessTest` asks for the **path** and asserts 403, not the sidebar.
It checks the sidebar too, in one test, so the two cannot drift apart.

### A key added in `mutateFormDataBeforeCreate` is dropped if it is not fillable

`CreateUser` set `email_verified_at` there, and the account was created
without it — no error, no warning. `User` declares `#[Fillable(['name',
'email', 'password'])]`, and Eloquent discards every other key in a mass
assignment in silence. The form said it had saved; the new member of
staff was then refused at the login screen for a reason the login screen
does not give, because `canAccessPanel` requires a verified address.

It is set in `afterCreate()` now, on the model. The test asserts the
column, not the redirect: `assertHasNoFormErrors()` passed throughout.

### A seeder that only fills roles it creates leaves an upgraded shop empty

Caught on MySQL and not in the suite. `RoleSeeder` was written to grant a
role its default permissions **when it creates that role**, so that
re-running it on the live shop could never undo an afternoon of somebody
deciding who does what. On a fresh database that is right, and the whole
suite agreed.

The live database already held `super-admin`, `admin` and `staff` — they
were created months before there was a permission to hold. The seeder saw
three roles, skipped all three, and left them with **nothing**: the owner
still got in through `Gate::before`, and everybody else would have signed
in to a panel with an empty sidebar.

The rule is now "while the role holds no permissions at all" — a role
nobody has configured yet — which fills the three on an upgrade and still
never overrules a grant the client has made. `RefreshDatabase` means every
test starts on the fresh-database path, so neither case covers the other:
both are asserted in `StaffAccessTest`, one of them by deleting the
permission table and re-creating the roles bare.

### Tooling notes

- PHPStan needs `--memory-limit=1G` — it dies at php.ini's 128M, and the
  crash reads as four unrelated child-process fatals. `composer test` called
  it without the flag from the day it was written until 2026-12-06, so **the
  command CLAUDE.md calls "the gate" could not pass**, and three sessions in a
  row ran the three tools separately and reported green without saying why.
- `tests/Pest.php` is empty: write PHPUnit classes, not `it()` functions.
- Git Bash heredocs mangle backslashes in inline Python; write the script to a
  file first.
