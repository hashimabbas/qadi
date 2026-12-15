# Client brief

What the client answered, on **2026-11-27**, and what each answer means for the
build. This is the source of truth for _what the shop must do_; `DECISIONS.md`
is the source of truth for _why the code is shaped the way it is_.

A line marked **✅ built** needs nothing. **next** is the phase being built now.
**⚠️ conflicts** means the code today contradicts the client and must change.
**❓open** means a decision is still missing — those are collected at the end.

---

## 1. Market and goods

| #   | The client said                                                   | What it means                                                                                                                             | Status       |
| --- | ----------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------------------- | ------------ |
| 1   | The market is **Egypt and Sudan**                                 | The storefront is bilingual AR/EN and priced in EGP. Sudan is a market, not a delivery destination — see 10                               | ✅ built     |
| 2   | Only the client's **own manufactured perfumes**, not other brands | No brand/supplier dimension, no marketplace, no reseller pricing. One house, one catalogue                                                | ✅ built     |
| 3   | Customers are **individuals, not companies**                      | No company name, tax ID, VAT number or B2B price list on the order. Keep checkout short                                                   | ✅ built     |
| 4   | **Different sizes** exist                                         | Product + variants, already the data model                                                                                                | ✅ built     |
| 5   | **Price differs by size**                                         | Price lives on the variant, never on the product                                                                                          | ✅ built     |
| 6   | **No different concentrations** for now                           | Confirms `DECISIONS.md` 3 — no EDP/EDT field, no longevity field. Do not add one                                                          | ✅ built     |
| 7   | A **gift box** exists; it raises the price                        | `product_variants.box_price` (the whole boxed price, nullable), `cart_items.with_box`, both prices shown on the card and the product page | ✅ built     |
| 9   | **No SKU and no barcode** today                                   | The database makes `sku` required and unique, and the admin form demands it. Staff would have to invent one per size                      | ⚠️ conflicts |

## 2. Delivery

| #   | The client said                                                                                                                    | What it means                                                                                                                                                        | Status                           |
| --- | ---------------------------------------------------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------- | -------------------------------- |
| 8   | **One courier company**                                                                                                            | No carrier selection at checkout, no per-carrier rates. One tariff table is enough                                                                                   | ✅ built                         |
| 10  | Ships **inside Egypt only**. Selling in Sudan happens at **one physical location**; nothing is shipped to a customer outside Egypt | The storefront takes Egyptian addresses only. The Sudan side of the business is offline and out of scope — no country picker, no second currency                     | ✅ built                         |
| 11  | **All Egyptian governorates**                                                                                                      | 27 governorates seeded                                                                                                                                               | ✅ built                         |
| 12  | The **fee differs per governorate**                                                                                                | Tiered fees, 50 EGP Cairo/Giza to 120 EGP frontier, editable in Filament                                                                                             | ✅ built                         |
| 13  | The courier sends an **updated price list as a file**, periodically                                                                | Today an editor retypes 27 rows by hand, which is where a wrong fee will come from. Needs a file import: upload the courier's file, preview what changes, then apply | ❓open — waiting for a real file |
| 14  | The courier **may have an API**                                                                                                    | To be checked. If it exists, rates and tracking can be pulled instead of imported. Until then the importer is the plan, and it stays useful as the fallback          | ❓open                           |
| 15  | The **manager runs everything** — orders, and handing parcels to the courier                                                       | One real staff user for now. The `super-admin`/`admin`/`staff` roles already exist and cost nothing; no separate warehouse or dispatcher workflow is needed          | ✅ built                         |

## 3. Payment

| #   | The client said                                                                                                                                                                                                           | What it means                                                                               | Status                                           |
| --- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------- | ------------------------------------------------ |
| 16  | **Cash on delivery**, or **bank transfer** that the client reviews by hand. **No payment gateway exists yet**                                                                                                             | This supersedes the earlier plan of Paymob, Fawry and Stripe. Those are not being built now | ⚠️ conflicts with `SESSION-LOG.md` phase-0 notes |
| 16b | Hashim's proposal: the customer sends the **bank app's payment notice / receipt**, the client opens the order, looks at it, and marks the payment accepted or rejected — the same for an over-the-counter or ATM transfer | Reviewed below. Sound, with conditions                                                      | **next phase**                                   |

## 4. Accounts and data

| #   | The client said                                                 | What it means                                                                                                                   | Status                               |
| --- | --------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------ |
| 17  | **Guest checkout**, with the details typed at order time        | The order stores its own copy of name, phone and address — it must not depend on an account that may never exist                | **next phase**                       |
| 17b | Those details must be covered by a **privacy and terms policy** | Two bilingual public pages, linked from the footer and from the checkout's consent line                                         | ❓open — needs the client's own text |
| 18  | **Phone required, email optional**                              | Phone is the identity of an Egyptian order; email is only a convenience. Every confirmation path must work with no email at all | **next phase**                       |

---

## What has been done about the conflicts

1. **SKU and barcode** — generated as `QD-<slug>-<size>` on save, never
   demanded. The column stays because an order line must name exactly what was
   bought. Nothing in the storefront shows it.
2. **Payment methods** — cash on delivery and hand-reviewed bank transfer are
   built; the three gateways are off the plan. `payment_method` is an enum, so
   adding one later is a case and a controller.
3. **No email on an order** — the confirmation page stands alone, reachable by
   its token, and an email goes out only when one was given.

## Still to build

4. **Shipping fee import.** A Filament action that takes the courier's file,
   shows a diff against the current 27 rows, and applies it in a transaction —
   never a silent overwrite of live fees. Waiting on a sample file.
5. **Privacy policy and terms of sale** — built and linked, with a **draft**
   text written here from what the shop does. The client approves the wording;
   a lawyer should read it before it is relied on. The returns window (14 days)
   is a placeholder and a setting.

## Open questions for the client

1. **The courier's file** — which format, and does it name governorates in
   Arabic or English? A sample settles the importer in an hour.
2. **Does the courier have an API**, and does it return tracking numbers?
3. **Which bank account** is shown to the customer on the transfer screen, and
   in whose name? It must be exact, bilingual, and copy-able. And **which
   WhatsApp number** receives the payment proof — the same one, or a separate
   business line?
4. **How long is an order held** while a transfer is being reviewed? Stock is
   reserved during that window, so it cannot be open-ended. 48 hours is the
   usual answer.
5. **Privacy policy and terms**: drafted here and awaiting approval. Does a
   lawyer review it, and what is the real returns window?
6. **Sudan**: is the physical shop ever to appear on the site — an address, a
   phone, opening hours — or is the site for Egypt alone? **Partly answered,
   2026-12-15**: the shop delivers to Sudan at a flat rate, as one destination
   rather than a list of states, and a customer's phone may come from anywhere
   (`DECISIONS.md` 30, 31). The rate itself has not been quoted and the row
   waits switched off. The physical shop's own address and hours are still
   unasked.
7. **Returns and exchanges**: is there a policy, and does it need a page?
8. **Does the gift box have its own stock**, or is it always available when the
   fragrance is?
9. **Order numbering**: any format the client already uses on paper?
10. **A free-delivery threshold** or a minimum order value — now or never?
