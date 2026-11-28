<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * The courier's real rates, replacing the placeholders.
 *
 * Until now every rate in `governorates` was invented: a plausible-looking
 * starting point put in before the shop had a courier. RN Express's tariff
 * (`trans_prices.pdf`, 2026-11-28) is 25 to 50 EGP higher on every line, so
 * each order outside Cairo has been losing the shop money since the first
 * one.
 *
 * This runs as a migration rather than through the seeder because the
 * seeder deliberately never overwrites a rate that already exists — the
 * shop edits rates in the admin, and a seeder that clobbered them would
 * undo the shop's own work on every deploy.
 *
 * Three governorates are left alone: Cairo, Giza and Suez are priced by
 * district in the tariff and cannot be one number each. They keep their
 * old rates until the zone field is built.
 *
 * The quoted window is the tariff's in working days, not its headline
 * hours. The courier collects four days a week — Saturday, Sunday,
 * Tuesday, Wednesday, last pickup 5pm — so an order placed on Wednesday
 * evening does not leave before Saturday, and "48 hours" would be a
 * promise the shop breaks once a week.
 */
return new class extends Migration
{
    /**
     * Code => [fee, min days, max days], from the tariff's own bands.
     *
     * @var array<string, array{int, int, int}>
     */
    private const TARIFF = [
        // 95 EGP, quoted 48h
        'qalyubia' => [95, 2, 4],
        'alexandria' => [95, 2, 4],
        'dakahlia' => [95, 2, 4],
        'gharbia' => [95, 2, 4],
        'sharqia' => [95, 2, 4],
        'beheira' => [95, 2, 4],
        'monufia' => [95, 2, 4],
        'kafr-el-sheikh' => [95, 2, 4],

        // 100 EGP, quoted 48h
        'damietta' => [100, 2, 4],
        'port-said' => [100, 2, 4],
        'ismailia' => [100, 2, 4],

        // 110 EGP, quoted 72h
        'fayoum' => [110, 3, 5],
        'beni-suef' => [110, 3, 5],
        'minya' => [110, 3, 5],

        // 115 EGP, quoted 72h
        'asyut' => [115, 3, 5],
        'sohag' => [115, 3, 5],
        'qena' => [115, 3, 5],
        'luxor' => [115, 3, 5],
        'aswan' => [115, 3, 5],

        // 160 EGP, quoted 4 days
        'red-sea' => [160, 4, 7],
        'south-sinai' => [160, 4, 7],
    ];

    /**
     * Governorates the tariff does not mention at all.
     *
     * Switched off rather than guessed at: an order the shop cannot cost
     * is worse than an order it cannot take. They come back with one edit
     * in the admin once the courier quotes them.
     *
     * @var list<string>
     */
    private const UNQUOTED = ['matrouh', 'new-valley', 'north-sinai'];

    /**
     * What each row held before, so `down()` is a real reversal rather
     * than another guess.
     *
     * @var array<string, array{int, int, int}>
     */
    private const PLACEHOLDERS = [
        'qalyubia' => [55, 2, 3],
        'alexandria' => [60, 2, 3],
        'dakahlia' => [65, 2, 4],
        'gharbia' => [65, 2, 4],
        'sharqia' => [65, 2, 4],
        'beheira' => [65, 2, 4],
        'monufia' => [65, 2, 4],
        'kafr-el-sheikh' => [70, 2, 4],
        'damietta' => [70, 2, 4],
        'port-said' => [70, 2, 4],
        'ismailia' => [70, 2, 4],
        'fayoum' => [70, 3, 5],
        'beni-suef' => [70, 3, 5],
        'minya' => [75, 3, 5],
        'asyut' => [75, 3, 5],
        'sohag' => [80, 3, 6],
        'qena' => [80, 3, 6],
        'luxor' => [85, 4, 6],
        'aswan' => [90, 4, 7],
        'red-sea' => [110, 4, 7],
        'south-sinai' => [120, 5, 8],
    ];

    public function up(): void
    {
        foreach (self::TARIFF as $code => [$fee, $min, $max]) {
            $this->apply($code, $fee, $min, $max);
        }

        DB::table('governorates')
            ->whereIn('code', self::UNQUOTED)
            ->update(['is_active' => false, 'updated_at' => now()]);
    }

    public function down(): void
    {
        foreach (self::PLACEHOLDERS as $code => [$fee, $min, $max]) {
            $this->apply($code, $fee, $min, $max);
        }

        DB::table('governorates')
            ->whereIn('code', self::UNQUOTED)
            ->update(['is_active' => true, 'updated_at' => now()]);
    }

    private function apply(string $code, int $fee, int $min, int $max): void
    {
        DB::table('governorates')
            ->where('code', $code)
            ->update([
                'shipping_fee' => $fee,
                'delivery_days_min' => $min,
                'delivery_days_max' => $max,
                'updated_at' => now(),
            ]);
    }
};
