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
