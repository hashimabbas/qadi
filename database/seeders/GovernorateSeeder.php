<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Governorate;
use Illuminate\Database\Seeder;

/**
 * Everywhere the shop delivers: Egypt's 27 governorates at RN Express's
 * rates, and Sudan as one row for the whole country.
 *
 * The figures are the courier's own tariff (`trans_prices.pdf`,
 * 2026-11-28), not estimates. Its nine bands, in working days rather
 * than its headline hours: pickup runs four days a week and closes at
 * 5pm, so a Wednesday-evening order does not leave before Saturday and
 * "48 hours" would be a promise the shop breaks once a week.
 *
 * Two kinds of row carry an exception, each marked where it sits. Cairo,
 * Giza and Suez are priced by district and cannot be one number each;
 * Matrouh, New Valley and North Sinai are in no band at all and ship
 * unlisted, because an order the shop cannot cost is worse than an order
 * it cannot take.
 *
 * Sudan is deliberately **not** split into states — the client's call: the
 * rate is flat for the country, and eighteen rows nobody prices separately
 * would be eighteen rows to keep. It is seeded switched **off**, because
 * its rate has not been quoted yet and an order the shop cannot cost is
 * worse than an order it cannot take. One toggle in the admin lists it.
 *
 * The shop edits all of this in the admin as the tariff changes, and the
 * seeder never overwrites a rate that already exists — an existing
 * database was moved onto these figures by the `apply_rn_express_tariff`
 * migration instead.
 */
class GovernorateSeeder extends Seeder
{
    /** @var list<array{string, string, string, int, int, int, bool}> */
    private const GOVERNORATES = [
        // code, English, Arabic, fee, min days, max days, listed
        // Split by district in the tariff: 70 central, 75 outer Cairo, 80
        // outer Giza. They hold the lower figure until zones exist, so the
        // shop absorbs the difference on an outlying address.
        ['cairo', 'Cairo', 'القاهرة', 70, 2, 4, true],
        ['giza', 'Giza', 'الجيزة', 70, 2, 4, true],

        ['alexandria', 'Alexandria', 'الإسكندرية', 95, 2, 4, true],
        ['qalyubia', 'Qalyubia', 'القليوبية', 95, 2, 4, true],
        ['dakahlia', 'Dakahlia', 'الدقهلية', 95, 2, 4, true],
        ['gharbia', 'Gharbia', 'الغربية', 95, 2, 4, true],
        ['sharqia', 'Sharqia', 'الشرقية', 95, 2, 4, true],
        ['beheira', 'Beheira', 'البحيرة', 95, 2, 4, true],
        ['kafr-el-sheikh', 'Kafr El Sheikh', 'كفر الشيخ', 95, 2, 4, true],
        ['monufia', 'Monufia', 'المنوفية', 95, 2, 4, true],

        // Ain Sokhna lies in Suez but in the 160 band; 100 until zones.
        ['suez', 'Suez', 'السويس', 100, 2, 4, true],
        ['ismailia', 'Ismailia', 'الإسماعيلية', 100, 2, 4, true],
        ['port-said', 'Port Said', 'بورسعيد', 100, 2, 4, true],
        ['damietta', 'Damietta', 'دمياط', 100, 2, 4, true],

        ['fayoum', 'Fayoum', 'الفيوم', 110, 3, 5, true],
        ['beni-suef', 'Beni Suef', 'بني سويف', 110, 3, 5, true],
        ['minya', 'Minya', 'المنيا', 110, 3, 5, true],

        ['asyut', 'Asyut', 'أسيوط', 115, 3, 5, true],
        ['sohag', 'Sohag', 'سوهاج', 115, 3, 5, true],
        ['qena', 'Qena', 'قنا', 115, 3, 5, true],
        ['luxor', 'Luxor', 'الأقصر', 115, 3, 5, true],
        ['aswan', 'Aswan', 'أسوان', 115, 3, 5, true],

        ['red-sea', 'Red Sea', 'البحر الأحمر', 160, 4, 7, true],
        ['south-sinai', 'South Sinai', 'جنوب سيناء', 160, 4, 7, true],

        // In no band of the tariff at all. The fee is the nearest band's,
        // kept only so the row is not zero; it is never charged while the
        // governorate stays unlisted.
        ['matrouh', 'Matrouh', 'مطروح', 160, 4, 7, false],
        ['new-valley', 'New Valley', 'الوادي الجديد', 160, 4, 7, false],
        ['north-sinai', 'North Sinai', 'شمال سيناء', 160, 4, 7, false],
    ];

    /**
     * Destinations outside Egypt: whole countries, one row each.
     *
     * @var list<array{string, string, string, string, int, int, int, bool}>
     */
    private const COUNTRIES = [
        // code, country, English, Arabic, fee, min days, max days, listed
        // The fee is a placeholder and is never charged while the row is
        // switched off — the client had not been quoted one when this was
        // written (2026-12-15), and the window is provisional with it.
        ['sudan', 'SD', 'Sudan', 'السودان', 0, 7, 14, false],
    ];

    public function run(): void
    {
        foreach (self::GOVERNORATES as $index => [$code, $en, $ar, $fee, $min, $max, $listed]) {
            $this->destination($code, 'EG', $en, $ar, $fee, $min, $max, $listed, $index);
        }

        // Sorted after every governorate, so the select reads as Egypt
        // first and elsewhere second however many rows arrive later.
        foreach (self::COUNTRIES as $index => [$code, $country, $en, $ar, $fee, $min, $max, $listed]) {
            $this->destination($code, $country, $en, $ar, $fee, $min, $max, $listed, 100 + $index);
        }
    }

    private function destination(
        string $code,
        string $country,
        string $en,
        string $ar,
        int $fee,
        int $min,
        int $max,
        bool $listed,
        int $sort,
    ): void {
        Governorate::firstOrCreate(
            ['code' => $code],
            [
                'country' => $country,
                'name' => ['en' => $en, 'ar' => $ar],
                'shipping_fee' => $fee,
                'delivery_days_min' => $min,
                'delivery_days_max' => $max,
                'is_active' => $listed,
                'sort_order' => $sort,
            ],
        );
    }
}
