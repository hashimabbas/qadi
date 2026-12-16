<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\PanelArea;
use App\Support\Settings;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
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
        $this->pictures();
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

        $this->branding();
    }

    /**
     * The icons, asked for the way a browser asks for them.
     *
     * Not `public_path()`: on a shared host the served folder is usually
     * `public_html`, and the app's own `public/` is a copy of it sitting
     * somewhere else — so a disk check reports a missing favicon on a site
     * that serves one perfectly. It reported exactly that on the client's
     * first deploy. The URL is the only thing that answers for both
     * layouts, and it is what a customer's browser does.
     */
    private function branding(): void
    {
        $icons = ['favicon.svg', 'favicon.ico', 'apple-touch-icon.png', 'images/og-card.png'];
        $base = rtrim((string) config('app.url'), '/');

        $missing = [];

        foreach ($icons as $icon) {
            try {
                if (Http::timeout(5)->get($base.'/'.$icon)->failed()) {
                    $missing[] = $icon;
                }
            } catch (Throwable) {
                // The host would not let PHP call its own site. Fall back
                // to the disk, and say which question was answered.
                foreach ($icons as $file) {
                    if (! File::exists(public_path($file))) {
                        $this->warned('branding', "/{$file} is not in the app's own public/ — if that is not the served folder, open the URL yourself.");

                        return;
                    }
                }

                $this->warned('branding', 'present on disk; could not fetch them over HTTP to be sure');

                return;
            }
        }

        $missing === []
            ? $this->passed('branding', 'the icons and the card answer over HTTP')
            : $this->failed('branding', implode(', ', $missing).' answer with an error; the tab falls back to nothing');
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

    /**
     * A real picture, fetched the way a browser fetches it.
     *
     * `public/storage` can be a perfectly good symlink and every bottle
     * still answer 404: on a shared host the served folder is
     * `public_html`, and a link made in the app's own `public/` points at
     * the right file from a folder nobody is serving. The link has to be
     * where the document root is.
     */
    private function pictures(): void
    {
        $media = Media::query()->orderBy('id')->first();

        if ($media === null) {
            $this->warned('pictures', 'none in the database yet');

            return;
        }

        $url = $media->getUrl();
        $absolute = str_starts_with($url, 'http')
            ? $url
            : rtrim((string) config('app.url'), '/').$url;

        try {
            $response = Http::timeout(5)->get($absolute);
        } catch (Throwable) {
            $this->warned('pictures', 'could not fetch '.$url.' to check it');

            return;
        }

        $response->successful()
            ? $this->passed('pictures', 'served from '.$url)
            : $this->failed('pictures', $url.' answers '.$response->status()
                .'. The storage link has to be in the folder the host serves — `public_html/storage`, not the app\'s own `public/storage`.');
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
            : $this->failed('admin account', 'nobody can sign in. Run `php artisan db:seed --class=SuperAdminSeeder`.');

        $this->permissions();
    }

    /**
     * Whether the panel's screens can be reached by anybody but the owner.
     *
     * A host upgraded from a release before permissions existed has the
     * three role names and nothing in them — the owner still gets in
     * through Gate::before, and everybody else signs in to an empty
     * sidebar with nothing anywhere to say why. See docs/TRAPS.md.
     */
    private function permissions(): void
    {
        $missing = array_diff(
            PanelArea::allPermissions(),
            DB::table('permissions')->pluck('name')->all(),
        );

        if ($missing !== []) {
            $this->failed('permissions', count($missing).' missing. Run `php artisan db:seed --class=RoleSeeder`.');

            return;
        }

        $empty = DB::table('roles')
            ->whereNotExists(fn ($query) => $query
                ->selectRaw('1')
                ->from('role_has_permissions')
                ->whereColumn('role_has_permissions.role_id', 'roles.id'))
            ->pluck('name')
            ->all();

        $empty === []
            ? $this->passed('permissions', count(PanelArea::allPermissions()).' granted across every role')
            : $this->warned('permissions', 'no screens granted to: '.implode(', ', $empty).'. Run `php artisan db:seed --class=RoleSeeder`.');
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
            if (extension_loaded($extension)) {
                $this->passed('ext-'.$extension, 'loaded');

                continue;
            }

            $this->failed('ext-'.$extension, match ($extension) {
                // The one that takes down a single page and leaves the
                // rest standing, which reads as a bug in that page.
                'intl' => 'missing — every price formats through it, so /shop answers 500 while the rest of the shop works. cPanel: Select PHP Version → Extensions → intl.',
                'gd' => 'missing — uploaded pictures get no resized copies. cPanel: Select PHP Version → Extensions.',
                default => 'missing; cPanel: Select PHP Version → Extensions.',
            });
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
