<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Governorate;
use Illuminate\Database\Seeder;

/**
 * Egypt's 27 governorates with starting delivery rates.
 *
 * Rates are grouped by how far the courier has to go — Greater Cairo and
 * Alexandria, then the Delta and Canal, then Upper Egypt, then the
 * frontier governorates. They are a starting point the shop edits in the
 * admin as its courier tariff changes; the seeder never overwrites a
 * rate that has already been set.
 */
class GovernorateSeeder extends Seeder
{
    /** @var list<array{string, string, string, int, int, int}> */
    private const GOVERNORATES = [
        // code, English, Arabic, fee, min days, max days
        ['cairo', 'Cairo', 'القاهرة', 50, 1, 2],
        ['giza', 'Giza', 'الجيزة', 50, 1, 2],
        ['qalyubia', 'Qalyubia', 'القليوبية', 55, 2, 3],
        ['alexandria', 'Alexandria', 'الإسكندرية', 60, 2, 3],

        ['beheira', 'Beheira', 'البحيرة', 65, 2, 4],
        ['gharbia', 'Gharbia', 'الغربية', 65, 2, 4],
        ['dakahlia', 'Dakahlia', 'الدقهلية', 65, 2, 4],
        ['monufia', 'Monufia', 'المنوفية', 65, 2, 4],
        ['kafr-el-sheikh', 'Kafr El Sheikh', 'كفر الشيخ', 70, 2, 4],
        ['sharqia', 'Sharqia', 'الشرقية', 65, 2, 4],
        ['damietta', 'Damietta', 'دمياط', 70, 2, 4],

        ['port-said', 'Port Said', 'بورسعيد', 70, 2, 4],
        ['ismailia', 'Ismailia', 'الإسماعيلية', 70, 2, 4],
        ['suez', 'Suez', 'السويس', 70, 2, 4],

        ['fayoum', 'Fayoum', 'الفيوم', 70, 3, 5],
        ['beni-suef', 'Beni Suef', 'بني سويف', 70, 3, 5],
        ['minya', 'Minya', 'المنيا', 75, 3, 5],
        ['asyut', 'Asyut', 'أسيوط', 75, 3, 5],
        ['sohag', 'Sohag', 'سوهاج', 80, 3, 6],
        ['qena', 'Qena', 'قنا', 80, 3, 6],
        ['luxor', 'Luxor', 'الأقصر', 85, 4, 6],
        ['aswan', 'Aswan', 'أسوان', 90, 4, 7],

        ['red-sea', 'Red Sea', 'البحر الأحمر', 110, 4, 7],
        ['new-valley', 'New Valley', 'الوادي الجديد', 120, 5, 8],
        ['matrouh', 'Matrouh', 'مطروح', 110, 4, 7],
        ['north-sinai', 'North Sinai', 'شمال سيناء', 120, 5, 8],
        ['south-sinai', 'South Sinai', 'جنوب سيناء', 120, 5, 8],
    ];

    public function run(): void
    {
        foreach (self::GOVERNORATES as $index => [$code, $en, $ar, $fee, $min, $max]) {
            Governorate::firstOrCreate(
                ['code' => $code],
                [
                    'name' => ['en' => $en, 'ar' => $ar],
                    'shipping_fee' => $fee,
                    'delivery_days_min' => $min,
                    'delivery_days_max' => $max,
                    'is_active' => true,
                    'sort_order' => $index,
                ],
            );
        }
    }
}
