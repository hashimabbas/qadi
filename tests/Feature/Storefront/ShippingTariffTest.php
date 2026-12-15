<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use App\Models\Governorate;
use Database\Seeders\GovernorateSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * The courier's tariff, as the shop charges it.
 *
 * Every rate in this table was invented until 2026-11-28 — a placeholder
 * put in before the shop had a courier, 25 to 50 EGP under RN Express's
 * real price, so every order outside Cairo lost money quietly. Nothing
 * failed, nothing was logged; the figures were simply wrong.
 *
 * These assertions are the tariff itself. They are meant to fail when
 * somebody edits a rate in the seeder without the courier having changed
 * it, which is the only way this class of bug announces itself.
 */
class ShippingTariffTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(GovernorateSeeder::class);
    }

    /**
     * The nine bands, by the codes that fall in each.
     *
     * Cairo, Giza and Suez are absent on purpose: the tariff prices them
     * by district, and they hold a band's lower figure until the zone
     * field exists.
     *
     * @return array<int, array{int, int, int, list<string>}>
     */
    public static function bands(): array
    {
        return [
            [95, 2, 4, ['alexandria', 'qalyubia', 'dakahlia', 'gharbia', 'sharqia', 'beheira', 'kafr-el-sheikh', 'monufia']],
            [100, 2, 4, ['ismailia', 'port-said', 'damietta']],
            [110, 3, 5, ['fayoum', 'beni-suef', 'minya']],
            [115, 3, 5, ['asyut', 'sohag', 'qena', 'luxor', 'aswan']],
            [160, 4, 7, ['red-sea', 'south-sinai']],
        ];
    }

    /** @param  list<string>  $codes */
    #[DataProvider('bands')]
    public function test_each_band_charges_what_the_courier_charges(int $fee, int $min, int $max, array $codes): void
    {
        foreach ($codes as $code) {
            $governorate = Governorate::query()->where('code', $code)->sole();

            $this->assertSame(
                number_format($fee, 2, '.', ''),
                $governorate->shipping_fee,
                "{$code} is not on the courier's {$fee} EGP band — the shop pays the difference on every order.",
            );
            $this->assertSame([$min, $max], [
                $governorate->delivery_days_min,
                $governorate->delivery_days_max,
            ], "{$code} quotes a window the courier does not promise.");
        }
    }

    public function test_the_bands_cover_twenty_one_governorates(): void
    {
        // Guards the provider itself. A code quietly dropped from a band
        // would otherwise leave that band passing while testing less.
        $this->assertSame(21, array_sum(array_map(
            static fn (array $band): int => count($band[3]),
            self::bands(),
        )));
    }

    public function test_a_governorate_the_tariff_does_not_price_is_not_offered(): void
    {
        foreach (['matrouh', 'new-valley', 'north-sinai'] as $code) {
            $governorate = Governorate::query()->where('code', $code)->sole();

            $this->assertFalse(
                $governorate->is_active,
                "{$code} is on the checkout list, but the courier has never quoted it — the shop cannot cost that order.",
            );
        }
    }

    public function test_the_three_split_governorates_are_still_waiting_on_zones(): void
    {
        // The tariff prices these by district (70/75 Cairo, 70/80 Giza,
        // 100/160 Suez). Until the zone field exists they each hold one
        // figure, and this test is the reminder that it is provisional.
        foreach (['cairo', 'giza', 'suez'] as $code) {
            $governorate = Governorate::query()->where('code', $code)->sole();

            $this->assertTrue(
                $governorate->is_active,
                "{$code} must stay on the checkout list; it is the shop's biggest market.",
            );
        }
    }

    public function test_the_checkout_list_holds_only_what_the_courier_will_carry(): void
    {
        $listed = Governorate::query()->active()->pluck('code')->all();

        $this->assertCount(24, $listed);

        // Sudan sits in the same table and is unpriced too — see
        // `ShippingDestinationTest`.
        foreach (['matrouh', 'new-valley', 'north-sinai', 'sudan'] as $unquoted) {
            $this->assertNotContains($unquoted, $listed);
        }
    }
}
