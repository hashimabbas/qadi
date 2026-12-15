<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;

/**
 * Exports what the shop sells, and nothing anybody bought.
 *
 * A shared host is loaded by uploading a file through phpMyAdmin, and the
 * obvious way to make that file — dump the whole database — carries the
 * test orders, the abandoned carts and the sessions of whoever was
 * clicking around on the dev machine. Those are somebody's records in a
 * live shop, and `Order::nextNumber()` counts from the last id, so
 * importing twelve test orders would also start the real shop's numbering
 * at QD-10013.
 *
 * So this writes the content tables only: the catalogue, its pictures,
 * the shipping rates as the shop has edited them, and the shop's own
 * settings. Everything else on the host comes from `migrate` and
 * `db:seed`, and the admin account from `qadi:admin`, which is why no
 * users table is in the list — a dev machine's login has no business
 * becoming a live shop's login.
 *
 * mysqldump is not used on purpose: it wants the password on the command
 * line, and `CLAUDE.md` rule 6 says no. This reads the same credentials
 * Laravel already has.
 */
class DumpContent extends Command
{
    protected $signature = 'qadi:content-dump
                            {--path= : Where to write the file; defaults to storage/app/deploy}
                            {--with-schema : Add every table\'s structure, for a host with no command line}
                            {--with-admin : Add an admin account, asked for here, for the same reason}';

    protected $description = 'Write the catalogue, pictures, shipping rates and settings as SQL, with no orders in it';

    /**
     * What the shop sells, in an order that reads sensibly in the file.
     *
     * Foreign keys are switched off around the whole import anyway, since
     * a pivot row cannot be written before both sides of it exist and no
     * ordering survives every future table.
     *
     * @var list<string>
     */
    private const CONTENT = [
        'fragrance_families',
        'fragrance_notes',
        'occasions',
        'products',
        'product_variants',
        'product_notes',
        'occasion_product',
        'media',
        'governorates',
        'settings',
    ];

    /**
     * Rows that `db:seed` would have written, and `migrate` recorded.
     *
     * Carried only with `--with-schema`, which is the case where neither
     * command can be run: a host with no terminal. The `migrations` rows
     * matter most — without them the next deploy's `migrate` would try to
     * build tables that are already there.
     *
     * @var list<string>
     */
    private const REFERENCE = [
        'migrations',
        'roles',
        'permissions',
        'role_has_permissions',
    ];

    /**
     * Never exported, whatever the options.
     *
     * Orders and carts and messages are somebody's records; a dev
     * machine's accounts are nobody's business on a live shop. Sessions,
     * cache and jobs are a running process's scratch paper.
     *
     * The list is also a guard: a table in neither this nor the two above
     * stops the export, so a table added later cannot be exported by
     * accident or left out by it.
     *
     * @var list<string>
     */
    private const LEFT_BEHIND = [
        'orders', 'order_items', 'carts', 'cart_items', 'contact_messages',
        'users', 'passkeys', 'password_reset_tokens', 'sessions',
        'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs',
        'model_has_roles', 'model_has_permissions',
    ];

    public function handle(): int
    {
        $unknown = array_diff(
            $this->tables(),
            self::CONTENT,
            self::REFERENCE,
            self::LEFT_BEHIND,
        );

        if ($unknown !== []) {
            // A table nobody has classified is a table whose rows might
            // be a customer's. Refuse rather than guess.
            $this->error('Unclassified tables: '.implode(', ', $unknown));
            $this->line('Add each to CONTENT, REFERENCE or LEFT_BEHIND in '.class_basename($this).'.');

            return self::FAILURE;
        }

        $schema = (bool) $this->option('with-schema');

        if ($schema && DB::getDriverName() !== 'mysql') {
            // `SHOW CREATE TABLE` is MySQL's own, and the file is going
            // to a MySQL host. Better to say so than to write half of
            // one and let phpMyAdmin report the syntax error.
            $this->error('--with-schema needs the MySQL connection; this one is '.DB::getDriverName().'.');

            return self::FAILURE;
        }

        // Asked for before the file is opened: a half-written export
        // abandoned at a password prompt is worse than none.
        $admin = $this->option('with-admin') ? $this->admin() : null;

        // Nothing is created until the export is certain to be written:
        // a refused run should leave the disk as it found it.
        $directory = (string) ($this->option('path') ?: storage_path('app/deploy'));
        File::ensureDirectoryExists($directory);

        $file = $directory.'/qadi-content-'.now()->format('Y-m-d-Hi').'.sql';

        $handle = fopen($file, 'w');

        if ($handle === false) {
            $this->error("Could not write to {$file}.");

            return self::FAILURE;
        }

        fwrite($handle, $this->preamble($schema));

        $tables = $schema
            ? [...self::CONTENT, ...self::REFERENCE]
            : self::CONTENT;

        if ($schema) {
            // Structure first and all of it, so a table that holds no
            // rows here — `orders`, above all — still exists on the host.
            foreach ($this->tables() as $table) {
                $this->dumpStructure($handle, $table);
            }
        }

        $counts = [];

        foreach ($tables as $table) {
            $counts[$table] = $this->dumpTable($handle, $table);
        }

        if ($admin !== null) {
            fwrite($handle, $admin);
        }

        fwrite($handle, 'SET FOREIGN_KEY_CHECKS = 1;'.PHP_EOL);
        fclose($handle);

        $this->table(['Table', 'Rows'], array_map(
            static fn (string $table, int $rows): array => [$table, $rows],
            array_keys($counts),
            $counts,
        ));

        // Carried faithfully, which is the danger: a destination switched
        // on before it was priced goes to the live shop as free delivery.
        $unpriced = DB::table('governorates')
            ->where('is_active', true)
            ->where('shipping_fee', '<=', 0)
            ->pluck('code')
            ->all();

        if ($unpriced !== []) {
            $this->warn('Listed at no charge, and this file carries them: '.implode(', ', $unpriced));
            $this->line('Price them or switch them off in the admin, then export again.');
        }

        $this->info('Wrote '.$file);
        $this->line($admin === null
            ? 'Carries no orders, carts, contact messages or accounts.'
            : 'Carries no orders, carts or contact messages, and one admin account.');

        return self::SUCCESS;
    }

    /**
     * Every table in *this* database, whichever driver is under it.
     *
     * Not `SHOW TABLES`: that is MySQL's, and the suite runs on SQLite,
     * so the guard this feeds would have been untestable — which is the
     * one part of this command that must not be taken on trust.
     *
     * The schema filter is not decoration. `getTables()` with no schema
     * answers with every database the MySQL user can see, and on a dev
     * machine that is every project ever built on it: the first run of
     * this command listed four hundred tables belonging to other shops.
     *
     * @return list<string>
     */
    private function tables(): array
    {
        $own = DB::getDatabaseName();
        $sqlite = DB::getDriverName() === 'sqlite';

        $tables = [];

        foreach (DB::getSchemaBuilder()->getTables() as $table) {
            $name = (string) $table['name'];

            // SQLite sees one file and keeps its own bookkeeping in it;
            // its schema is called `main` whatever the file is named.
            if ($sqlite ? str_starts_with($name, 'sqlite_') : ($table['schema'] ?? null) !== $own) {
                continue;
            }

            $tables[] = $name;
        }

        return $tables;
    }

    private function preamble(bool $schema): string
    {
        return implode(PHP_EOL, [
            '-- QADI content export, '.now()->toDateTimeString(),
            '--',
            '-- The catalogue and its pictures, the shipping rates as the shop has',
            '-- edited them, and the shop settings. Deliberately absent: orders,',
            '-- carts, contact messages — see qadi:content-dump.',
            '--',
            $schema
                ? '-- Structure included: import into an EMPTY database. Every table is'.PHP_EOL
                    .'-- dropped and rebuilt, so importing this over a live shop would'.PHP_EOL
                    .'-- delete its orders. Read that sentence twice before uploading.'
                : '-- Import into a database that has already been migrated and seeded.'.PHP_EOL
                    .'-- Each table is emptied before it is filled, so running this twice'.PHP_EOL
                    .'-- leaves the same rows and never doubles them.',
            '',
            'SET NAMES utf8mb4;',
            'SET FOREIGN_KEY_CHECKS = 0;',
            '',
        ]).PHP_EOL;
    }

    /** @param  resource  $handle */
    private function dumpStructure($handle, string $table): void
    {
        $create = (array) DB::select('SHOW CREATE TABLE `'.$table.'`')[0];

        fwrite($handle, 'DROP TABLE IF EXISTS `'.$table.'`;'.PHP_EOL);
        fwrite($handle, array_values($create)[1].';'.PHP_EOL.PHP_EOL);
    }

    /**
     * An admin account written into the file, for a host with no terminal.
     *
     * `qadi:admin` is the way to make one and this is not a replacement
     * for it: it exists because a cPanel with phpMyAdmin and no shell
     * cannot run artisan at all, and a shop nobody can sign in to is not
     * deployed. The password is asked for with `secret()`, so it is never
     * typed on a command line or left in a shell's history — `CLAUDE.md`
     * rule 6 — and what reaches the file is the same hash the login would
     * have written.
     */
    private function admin(): string
    {
        $name = (string) $this->ask('Admin name');
        $email = (string) $this->ask('Admin email');
        $password = (string) $this->secret('Admin password (not echoed)');

        if (mb_strlen($password) < 8) {
            // Thrown rather than returned: the caller is about to open a
            // file, and a weak password on a live shop's admin panel is
            // not a thing to warn about and carry on from.
            throw new \RuntimeException('The password must be at least 8 characters.');
        }

        $pdo = DB::getPdo();
        $id = (int) (DB::table('users')->max('id') ?? 0) + 1;
        $now = $pdo->quote(now()->toDateTimeString());

        return implode(PHP_EOL, [
            '-- The admin account, as asked for when this file was written.',
            'DELETE FROM `users` WHERE `email` = '.$pdo->quote($email).';',
            'INSERT INTO `users` (`id`,`name`,`email`,`password`,`created_at`,`updated_at`) VALUES',
            '('.$id.','.$pdo->quote($name).','.$pdo->quote($email).','
                .$pdo->quote(Hash::make($password)).','.$now.','.$now.');',
            '-- Granted by role, the way `User::canAccessPanel()` checks it.',
            'INSERT INTO `model_has_roles` (`role_id`,`model_type`,`model_id`)',
            "SELECT `id`, 'App\\\\Models\\\\User', ".$id.' FROM `roles` '
                ."WHERE `name` = 'super-admin' AND `guard_name` = 'web';",
            '',
        ]).PHP_EOL;
    }

    /** @param  resource  $handle */
    private function dumpTable($handle, string $table): int
    {
        $pdo = DB::getPdo();
        $columns = array_map(
            static fn (string $column): string => '`'.$column.'`',
            DB::getSchemaBuilder()->getColumnListing($table),
        );

        fwrite($handle, '-- '.$table.PHP_EOL);
        fwrite($handle, 'DELETE FROM `'.$table.'`;'.PHP_EOL);

        $written = 0;

        // Chunked, because a single statement holding every picture row
        // can pass what phpMyAdmin will accept in one go.
        DB::table($table)->orderBy(DB::raw('1'))->chunk(100, function ($rows) use ($handle, $table, $columns, $pdo, &$written): void {
            $values = [];

            foreach ($rows as $row) {
                $cells = [];

                foreach ((array) $row as $value) {
                    $cells[] = match (true) {
                        $value === null => 'NULL',
                        is_bool($value) => $value ? '1' : '0',
                        is_int($value), is_float($value) => (string) $value,
                        default => $pdo->quote((string) $value),
                    };
                }

                $values[] = '('.implode(',', $cells).')';
            }

            fwrite($handle, 'INSERT INTO `'.$table.'` ('.implode(',', $columns).') VALUES'.PHP_EOL
                .implode(','.PHP_EOL, $values).';'.PHP_EOL);

            $written += count($values);
        });

        fwrite($handle, PHP_EOL);

        return $written;
    }
}
