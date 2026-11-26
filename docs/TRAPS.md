# Traps

Bugs this project has actually shipped, each of which **passed a green test
suite**. Read this before writing tests, not after.

## Why the suite misses them

1. **Engine divergence.** Tests run on SQLite `:memory:`; production is MySQL 9.
   The difference has cut in both directions.
2. **No browser in the loop.** React never executes during `php artisan test`.
   An Inertia prop of the wrong *shape* passes every server-side assertion.
3. **Test requests do not look like browser requests.** A test passes real PHP
   types; a browser form posts strings.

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
A duplicate SKU on the second variant row raised errors *and* committed the
product and the first variant. **Fix:** `->databaseTransactions()` on the panel
plus a repeater-level cross-row SKU rule.

### A repeater ordered on the wrong table
`orderColumn('sort_order')` on the notes repeater produced
`no such column: fragrance_notes.sort_order` — `sort_order` lives on the join.
**Fix:** the `ProductNote` model and pointing the repeater at `noteAssignments`.

### `useForm({})` does not track `router.post`
The Add-to-bag button would never have shown its "Adding…" state. Use local
`useState` with `onStart` / `onFinish`.

### Factory `unique()` exhaustion
`fake()->unique()->randomElement([...6 items])` threw `Maximum retries of 10000
reached` at 13 products. The slug already carries a uniqueness suffix, so the
name does not need `unique()`.

---

## Environment traps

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

### Tooling notes
- PHPStan needs `--memory-limit=1G`.
- `tests/Pest.php` is empty: write PHPUnit classes, not `it()` functions.
- Git Bash heredocs mangle backslashes in inline Python; write the script to a
  file first.
