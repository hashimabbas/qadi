# Context budget

How to work on this project without burning tokens re-deriving what an earlier
session already knew. Written for an AI agent; useful to a human reading in.

Everything here exists because it has already been paid for once. A session
that re-reads 400 lines of `ProductForm.php` to learn that Filament v5 puts
`Tabs` in `Filament\Schemas\Components` spent a thousand tokens on a line that
is already in `CLAUDE.md`.

---

## The reading order

1. `CLAUDE.md` — hard rules, commands, layout, conventions. Always in context.
2. `docs/ROADMAP.md` — what exists and what is next. **Start every session here.**
3. `docs/BRIEF.md` — what the client actually asked for, and the open questions.
4. Then **one** of: `ARCHITECTURE.md` (how it fits), `DECISIONS.md` (why),
   `TRAPS.md` (what looks fine and is not), `SETUP.md` (getting it running).
5. `SESSION-LOG.md` only when you need to know what a past session did and why.

Read the page you need. Reading all six at the start of a small task costs more
than the task.

## Cheaper moves, in order of how often they matter

- **Grep before reading.** `Grep` with `output_mode: "content"` and `-C 3`
  answers "does this exist and where" for a fraction of a file read.
- **Read a range, not a file.** `Read` takes `offset`/`limit`. A 500-line page
  component rarely needs more than the 60 lines you are changing.
- **One search, many patterns.** Prefer `price|box_price|compare_at` in one
  call over three calls.
- **Edit, do not rewrite.** `Edit` on the two lines that change beats `Write` on
  the whole file, and leaves a diff a human can review.
- **Batch independent calls** into one message. Two greps and a file read that
  do not depend on each other are one turn, not three.
- **Do not re-read what you just wrote.** The tools fail loudly; a successful
  edit is already confirmation.
- **Keep command output small.** `| tail -5` on a test run, `--filter=` on
  PHPUnit. `composer test` prints one JSON line per tool on purpose; do not
  reach for verbose flags unless something failed.
- **Do not dump binary or build output.** Never `cat` a lock file, a bundle, or
  anything under `public/build`.

## Where the answers already are

| Question                                | Answer lives in                     | Do not                           |
| --------------------------------------- | ----------------------------------- | -------------------------------- |
| Which Filament v5 namespace?            | `CLAUDE.md` → Conventions           | grep `vendor/`                   |
| Why no light theme / why these colours? | `DECISIONS.md` 4, `ARCHITECTURE.md` | re-litigate                      |
| Why did a green test still ship a bug?  | `TRAPS.md`                          | rediscover it live               |
| What is built already?                  | `ROADMAP.md` → Done                 | read the whole `app/`            |
| What did the client ask for?            | `BRIEF.md`                          | guess from the code              |
| What shape does React expect?           | `resources/js/types/catalog.ts`     | read the resource _and_ the page |

`types/catalog.ts` is the cheapest file in the repository: one read tells you
the exact shape of every prop the storefront receives, which saves reading the
resource, the controller and the page.

## Write-ups pay for themselves

When a session settles something that was not obvious — a trap, a decision, a
client answer — it goes in the matching doc **in the same session**, in a few
lines. The next session reads three lines instead of spending an hour and
twenty thousand tokens rediscovering it. That is the whole reason `docs/`
exists and the reason it is short.

Conversely: do not write down what the code already says. A doc that lists the
columns of `products` is a doc that will be wrong by next week, and reading it
costs tokens without replacing a glance at the migration.

## Things that are expensive and are usually not worth it

- Spawning a subagent for work you can do in two tool calls. A fresh agent
  re-reads this project from zero.
- Running the whole suite to check one feature. `php artisan test --filter=X`
  first; the full gate once, at the end.
- `npm run build` to check a TypeScript change. `npm run types:check` is seconds
  and says the same thing. Build before you call the work done, not during it.
- Re-running PHPStan without `--memory-limit=1G`. It dies, you run it again,
  you paid twice. `composer test` and `composer types:check` carry the flag
  now; a bare `vendor/bin/phpstan analyse` still does not.
