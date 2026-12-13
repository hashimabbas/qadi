<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\Gender;
use App\Enums\NoteLayer;
use App\Models\FragranceFamily;
use App\Models\FragranceNote;
use App\Models\Occasion;
use App\Models\Product;
use Illuminate\Database\Seeder;

/**
 * A small, realistic catalogue for development and for showing the site
 * before the client's own products are entered. Safe to run repeatedly:
 * every record is matched on its slug.
 */
class DemoCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $families = collect([
            ['oriental', 'Oriental', 'شرقي'],
            ['woody', 'Woody', 'خشبي'],
            ['floral', 'Floral', 'زهري'],
            ['citrus', 'Citrus', 'حمضي'],
        ])->mapWithKeys(fn (array $row) => [
            $row[0] => FragranceFamily::firstOrCreate(
                ['slug' => $row[0]],
                ['name' => ['en' => $row[1], 'ar' => $row[2]]],
            ),
        ]);

        $occasions = collect([
            ['daily', 'Daily', 'يومي'],
            ['evening', 'Evening', 'مسائي'],
            ['special', 'Special Occasions', 'المناسبات'],
        ])->mapWithKeys(fn (array $row) => [
            $row[0] => Occasion::firstOrCreate(
                ['slug' => $row[0]],
                ['name' => ['en' => $row[1], 'ar' => $row[2]]],
            ),
        ]);

        $notes = collect([
            ['bergamot', 'Bergamot', 'البرغموت'],
            ['saffron', 'Saffron', 'الزعفران'],
            ['damask-rose', 'Damask Rose', 'الورد الدمشقي'],
            ['cambodian-oud', 'Cambodian Oud', 'العود الكمبودي'],
            ['amber', 'Amber', 'العنبر'],
            ['sandalwood', 'Sandalwood', 'خشب الصندل'],
            ['vanilla', 'Vanilla', 'الفانيليا'],
            ['white-musk', 'White Musk', 'المسك الأبيض'],
            ['black-pepper', 'Black Pepper', 'الفلفل الأسود'],
            ['lychee', 'Lychee', 'الليتشي'],
        ])->mapWithKeys(fn (array $row) => [
            $row[0] => FragranceNote::firstOrCreate(
                ['slug' => $row[0]],
                ['name' => ['en' => $row[1], 'ar' => $row[2]]],
            ),
        ]);

        $catalogue = [
            [
                'slug' => 'oud-royale',
                'en' => 'Oud Royale', 'ar' => 'عود رويال',
                'taglineEn' => 'Timeless. Intense. Unforgettable.',
                'taglineAr' => 'خالد. كثيف. لا يُنسى.',
                'family' => 'oriental', 'gender' => Gender::Unisex,
                'occasions' => ['evening', 'special'],
                'featured' => true,
                'pyramid' => [
                    ['saffron', NoteLayer::Top], ['damask-rose', NoteLayer::Heart],
                    ['cambodian-oud', NoteLayer::Base], ['amber', NoteLayer::Base],
                ],
                'sizes' => [[50, 2400, null, 2750], [100, 3200, 3800, 3600]],
            ],
            [
                'slug' => 'nuit-de-caire',
                'en' => 'Nuit de Caire', 'ar' => 'ليل القاهرة',
                'taglineEn' => 'The city after dark.',
                'taglineAr' => 'المدينة بعد الغروب.',
                'family' => 'oriental', 'gender' => Gender::Men,
                'occasions' => ['evening'],
                'featured' => true,
                'pyramid' => [
                    ['bergamot', NoteLayer::Top], ['black-pepper', NoteLayer::Heart],
                    ['vanilla', NoteLayer::Base],
                ],
                'sizes' => [[50, 2100, null, 2450], [100, 2750, null, 3150]],
            ],
            [
                'slug' => 'champagne-rose',
                'en' => 'Champagne Rose', 'ar' => 'وردة الشامبانيا',
                'taglineEn' => 'Soft, luminous, unmistakably yours.',
                'taglineAr' => 'ناعمة ومضيئة ولا تُخطئها.',
                'family' => 'floral', 'gender' => Gender::Women,
                'occasions' => ['daily', 'special'],
                'featured' => true,
                'pyramid' => [
                    ['lychee', NoteLayer::Top], ['damask-rose', NoteLayer::Heart],
                    ['white-musk', NoteLayer::Base],
                ],
                'sizes' => [[30, 1500, null, 1800], [50, 2400, null, 2700]],
            ],
            [
                'slug' => 'sahara-wood',
                'en' => 'Sahara Wood', 'ar' => 'خشب الصحراء',
                'taglineEn' => 'Dry warmth that lingers.',
                'taglineAr' => 'دفء جاف يبقى طويلاً.',
                'family' => 'woody', 'gender' => Gender::Unisex,
                'occasions' => ['daily'],
                'featured' => false,
                'pyramid' => [
                    ['bergamot', NoteLayer::Top], ['sandalwood', NoteLayer::Base],
                    ['amber', NoteLayer::Base],
                ],
                'sizes' => [[100, 1950, null, 2300]],
            ],
            [
                'slug' => 'citrus-dawn',
                'en' => 'Citrus Dawn', 'ar' => 'فجر الحمضيات',
                'taglineEn' => 'First light, bottled.',
                'taglineAr' => 'أول الضوء في زجاجة.',
                'family' => 'citrus', 'gender' => Gender::Unisex,
                'occasions' => ['daily'],
                'featured' => false,
                'pyramid' => [
                    ['bergamot', NoteLayer::Top], ['white-musk', NoteLayer::Base],
                ],
                // Sold out, so the catalogue shows that state too.
                'sizes' => [[50, 1200, null]],
                'stock' => 0,
            ],
        ];

        foreach ($catalogue as $row) {
            $product = Product::updateOrCreate(
                ['slug' => $row['slug']],
                [
                    'name' => ['en' => $row['en'], 'ar' => $row['ar']],
                    'tagline' => ['en' => $row['taglineEn'], 'ar' => $row['taglineAr']],
                    'fragrance_family_id' => $families[$row['family']]->id,
                    'gender' => $row['gender'],
                    'is_active' => true,
                    'is_featured' => $row['featured'],
                    'published_at' => now(),
                ],
            );

            $product->occasions()->sync(
                collect($row['occasions'])->map(fn (string $slug) => $occasions[$slug]->id)->all(),
            );

            $product->noteAssignments()->delete();
            foreach ($row['pyramid'] as $index => [$noteSlug, $layer]) {
                $product->noteAssignments()->create([
                    'fragrance_note_id' => $notes[$noteSlug]->id,
                    'layer' => $layer->value,
                    'sort_order' => $index,
                ]);
            }

            // The fourth column is the price with the gift box, and it
            // is optional: Citrus Dawn is sold bare, so the storefront's
            // "this size has no box" path has demo data too.
            foreach ($row['sizes'] as $index => $size) {
                [$size, $price, $was, $box] = $size + [3 => null];
                $product->variants()->updateOrCreate(
                    ['size_ml' => $size],
                    [
                        'sku' => strtoupper('QD-'.substr($row['slug'], 0, 3)).'-'.$size,
                        'price' => $price,
                        'compare_at_price' => $was,
                        'box_price' => $box,
                        'stock_quantity' => $row['stock'] ?? 12,
                        'is_default' => $index === 0,
                        'is_active' => true,
                        'sort_order' => $index,
                    ],
                );
            }
        }

        // The notes exist by now, so they can be given their pictures.
        $this->call(NoteImageSeeder::class);
    }
}
