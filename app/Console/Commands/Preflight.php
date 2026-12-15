<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Support\Settings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * What to check on the host before telling anybody the shop is open.
 *
 * Everything here is something that cannot be seen from inside a page and
 * has gone wrong at least once. The worst of them is `public/hot`: Vite
 * writes it while `npm run dev` runs, git never carries it, and an upload
 * does — and with it present every page asks a dev server on the
 * uploader\'s laptop for its CSS and its JavaScript. The shop answers 200
 * and renders nothing at all.
 *
 * Read the failures, not the count: a warning is something to decide
 * about, a failure is something the customer will meet.
 */
class Preflight extends Command
{
    protected $signature = 'qadi:preflight';

    protected $description = 'Check a deployed shop: assets, storage, database, settings';

    /** @var list<array{string, string, string}> */
    private array $results = [];

    public function handle(): int
    {
        $this->assets();
        $this->storage();
        $this->database();
        $this->shop();
        $this->environment();

        $this->newLine();
        $this->table(['', 'Check', 'What it found'], array_map(
            static fn (array $row): array => [
                match ($row[0]) {
                    'fail' => '<fg=red>FAIL</>',
                    'warn' => '<fg=yellow>warn</>',
                    default => '<fg=green>ok</>',
                },
                $row[1],
                $row[2],
            ],
            $this->results,
        ));

        $failed = array_filter($this->results, static fn (array $r): bool => $r[0] === 'fail');

        if ($failed !== []) {
            $this->error(count($failed).' check(s) a customer would meet. The shop is not ready.');

            return self::FAILURE;
        }

        $this->info('Nothing here would stop a customer. Open the site and look at it too.');

        return self::SUCCESS;
    }

    private function passed(string $check, string $detail): void
    {
        $this->results[] = ['ok', $check, $detail];
    }

    private function warned(string $check, string $detail): void
    {
        $this->results[] = ['warn', $check, $detail];
    }

    private function failed(string $check, string $detail): void
    {
        $this->results[] = ['fail', $check, $detail];
    }

    private function assets(): void
    {
        // The one that renders a blank shop. See the class comment.
        File::exists(public_path('hot'))
            ? $this->failed('public/hot', 'Delete it. Every page is asking a dev server for its CSS and JavaScript.')
            : $this->passed('public/hot', 'absent, as it must be');

        File::exists(public_path('build/manifest.json'))
            ? $this->passed('public/build', 'built assets are here')
            : $this->failed('public/build', 'missing. Run `npm run build` where Node is, and upload it.');

        foreach (['favicon.svg', 'favicon.ico', 'apple-touch-icon.png', 'images/og-card.png'] as $icon) {
            if (! File::exists(public_path($icon))) {
                $this->failed('branding', "/{$icon} is missing; the tab falls back to nothing.");

                return;
            }
        }

        $this->passed('branding', 'the icons and the shared-link card are in place');
    }

    private function storage(): void
    {
        $link = public_path('storage');

        if (! File::exists($link)) {
            $this->failed('public/storage', 'missing. Run `php artisan storage:link`, or copy storage/app/public here.');
        } elseif (is_link($link)) {
            $this->passed('public/storage', 'linked');
        } else {
            // Works, but a picture uploaded in the admin lands in
            // storage/app/public and never appears under this copy.
            $this->warned('public/storage', 'a copy, not a link: new uploads will not show until it is copied again');
        }

        foreach (['storage/framework', 'storage/logs', 'bootstrap/cache'] as $path) {
            is_writable(base_path($path))
                ? $this->passed($path, 'writable')
                : $this->failed($path, 'not writable; Laravel cannot cache, log or hold a session');
        }
    }

    private function database(): void
    {
        try {
            DB::connection()->getPdo();
        } catch (Throwable $e) {
            $this->failed('database', 'cannot connect: '.$e->getMessage());

            return;
        }

        $this->passed('database', DB::getDatabaseName());

        $ran = DB::table('migrations')->pluck('migration')->all();
        // `glob` answers false on failure, which array_map will not take.
        $files = array_map(
            static fn (string $p): string => pathinfo($p, PATHINFO_FILENAME),
            glob(database_path('migrations/*.php')) ?: [],
        );
        $pending = array_diff($files, $ran);

        $pending === []
            ? $this->passed('migrations', count($files).' run, none pending')
            : $this->failed('migrations', count($pending).' pending. Run `php artisan migrate --force`.');

        $destinations = DB::table('governorates')->where('is_active', true)->count();

        $destinations > 0
            ? $this->passed('destinations', $destinations.' places the shop will deliver to')
            : $this->failed('destinations', 'none active: nobody can check out. Seed them.');

        // A destination switched on before anyone priced it. It happened
        // on the dev machine the day Sudan was added — listed at 0.00,
        // which is free delivery to another country, decided by nobody.
        $unpriced = DB::table('governorates')
            ->where('is_active', true)
            ->where('shipping_fee', '<=', 0)
            ->pluck('code')
            ->all();

        $unpriced === []
            ? $this->passed('delivery charges', 'every listed destination has one')
            : $this->failed('delivery charges', implode(', ', $unpriced).' listed at zero — free delivery nobody decided on');

        $products = DB::table('products')->where('is_active', true)->count();

        $products > 0
            ? $this->passed('catalogue', $products.' fragrances on sale')
            : $this->warned('catalogue', 'no active products: the shop is empty');

        // A test order on the live shop is a sale the client did not make.
        $orders = DB::table('orders')->count();

        $orders === 0
            ? $this->passed('orders', 'none yet, as a shop that has not opened should be')
            : $this->warned('orders', $orders.' already here — check none of them is a test');
    }

    private function shop(): void
    {
        Settings::whatsappNumber() !== ''
            ? $this->passed('whatsapp', 'set, with a country code')
            : $this->warned('whatsapp', 'empty: the order page shows no WhatsApp button');

        Settings::hasBankDetails()
            ? $this->passed('bank details', 'present, so bank transfer is offered')
            : $this->warned('bank details', 'empty: every order will be cash on delivery');

        $admins = DB::table('model_has_roles')->count();

        $admins > 0
            ? $this->passed('admin account', $admins.' account(s) can reach /admin')
            : $this->failed('admin account', 'nobody can sign in. Run `php artisan qadi:admin`.');
    }

    private function environment(): void
    {
        config('app.debug') === false
            ? $this->passed('APP_DEBUG', 'false')
            : $this->failed('APP_DEBUG', 'true — an error page would print the database password');

        config('app.key') !== null && config('app.key') !== ''
            ? $this->passed('APP_KEY', 'set')
            : $this->failed('APP_KEY', 'empty. Run `php artisan key:generate`.');

        str_starts_with((string) config('app.url'), 'http')
            ? $this->passed('APP_URL', (string) config('app.url'))
            : $this->failed('APP_URL', 'not a URL; absolute links and the shared-link card will be wrong');

        foreach (['intl', 'gd', 'pdo_mysql'] as $extension) {
            extension_loaded($extension)
                ? $this->passed('ext-'.$extension, 'loaded')
                : $this->failed('ext-'.$extension, 'missing; ask the host to enable it');
        }

        config('queue.default') === 'sync'
            ? $this->warned('queue', 'sync: uploads resize while staff wait, but nothing is ever stuck')
            : $this->passed('queue', config('queue.default').' — make sure the cron line in DEPLOY.md is set');

        if (config('inertia.ssr.enabled') !== true) {
            $this->passed('inertia ssr', 'off, as a shared host wants it');

            return;
        }

        try {
            Http::timeout(2)->get((string) config('inertia.ssr.url').'/health');
            $this->passed('inertia ssr', 'on, and answering');
        } catch (Throwable) {
            $this->failed('inertia ssr', 'on but unreachable: every page pays for a refused connection');
        }
    }
}
