<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Enums\Gender;
use App\Http\Controllers\Controller;
use App\Http\Resources\ProductCardResource;
use App\Models\FragranceFamily;
use App\Models\Occasion;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Support\Money;
use App\Support\TranslatedSearch;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ShopController extends Controller
{
    /** How products may be ordered, and the SQL behind each choice. */
    private const SORTS = ['newest', 'price-asc', 'price-desc', 'name'];

    private const PER_PAGE = 12;

    public function __invoke(Request $request): Response
    {
        $filters = $this->validated($request);

        $products = $this->query($filters)
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return Inertia::render('shop/index', [
            'products' => ProductCardResource::collection($products),
            'filters' => $filters,
            'options' => $this->options(),
        ]);
    }

    /* ---------------------------------------------------------------- */

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'family' => ['nullable', 'string', Rule::exists('fragrance_families', 'slug')],
            'occasion' => ['nullable', 'string', Rule::exists('occasions', 'slug')],
            'gender' => ['nullable', Rule::enum(Gender::class)],
            'min' => ['nullable', 'numeric', 'min:0'],
            'max' => ['nullable', 'numeric', 'min:0'],
            'inStock' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(self::SORTS)],
        ]);

        return [
            'q' => $validated['q'] ?? null,
            'family' => $validated['family'] ?? null,
            'occasion' => $validated['occasion'] ?? null,
            'gender' => $validated['gender'] ?? null,
            'min' => isset($validated['min']) ? (float) $validated['min'] : null,
            'max' => isset($validated['max']) ? (float) $validated['max'] : null,
            'inStock' => (bool) ($validated['inStock'] ?? false),
            'sort' => $validated['sort'] ?? 'newest',
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Product>
     */
    private function query(array $filters): Builder
    {
        $query = Product::query()
            ->published()
            ->with(['family', 'variants', 'media']);

        if (filled($filters['q'])) {
            $term = $filters['q'];

            $query->where(function (Builder $q) use ($term): void {
                TranslatedSearch::apply($q, ['name', 'tagline'], $term);

                // Let a shopper find "rose" by its note, not only by name.
                $q->orWhereHas(
                    'notes',
                    fn (Builder $notes) => TranslatedSearch::apply($notes, ['name'], $term),
                );
            });
        }

        if (filled($filters['family'])) {
            $query->whereHas('family', fn (Builder $q) => $q->where('slug', $filters['family']));
        }

        if (filled($filters['occasion'])) {
            $query->whereHas('occasions', fn (Builder $q) => $q->where('slug', $filters['occasion']));
        }

        if (filled($filters['gender'])) {
            $query->where('gender', $filters['gender']);
        }

        // Price bounds apply to any buyable size: a fragrance matches if
        // at least one of its sizes falls inside the range.
        if ($filters['min'] !== null || $filters['max'] !== null) {
            $query->whereHas('variants', function (Builder $q) use ($filters): void {
                $q->where('is_active', true);

                if ($filters['min'] !== null) {
                    $q->where('price', '>=', $filters['min']);
                }

                if ($filters['max'] !== null) {
                    $q->where('price', '<=', $filters['max']);
                }
            });
        }

        if ($filters['inStock']) {
            $query->whereHas('variants', fn (Builder $q) => $q
                ->where('is_active', true)
                ->where(fn (Builder $inner) => $inner
                    ->where('stock_quantity', '>', 0)
                    ->orWhere('allow_backorder', true)));
        }

        return $this->applySort($query, $filters['sort']);
    }

    /**
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    private function applySort(Builder $query, string $sort): Builder
    {
        return match ($sort) {
            // Sorting by price means sorting by the cheapest buyable size,
            // which is the figure the card shows.
            'price-asc' => $query->orderBy(
                $this->cheapestPriceSubquery(),
            ),
            'price-desc' => $query->orderByDesc(
                $this->cheapestPriceSubquery(),
            ),
            'name' => $query->orderBy('name'),
            default => $query->orderByDesc('published_at')->orderByDesc('id'),
        };
    }

    /** @return Builder<ProductVariant> */
    private function cheapestPriceSubquery(): Builder
    {
        return ProductVariant::query()
            ->selectRaw('min(price)')
            ->whereColumn('product_variants.product_id', 'products.id')
            ->where('is_active', true);
    }

    /* ---------------------------------------------------------------- */

    /**
     * The filter choices the sidebar renders. Only families and occasions
     * that actually have a published fragrance are offered, so the shopper
     * never picks a filter that returns nothing.
     *
     * @return array<string, mixed>
     */
    private function options(): array
    {
        $bounds = ProductVariant::query()
            ->where('is_active', true)
            ->whereHas('product', fn (Builder $q) => $q->published())
            ->selectRaw('min(price) as min_price, max(price) as max_price')
            ->first();

        return [
            'families' => FragranceFamily::query()
                ->whereHas('products', fn (Builder $q) => $q->published())
                ->orderBy('sort_order')
                ->get()
                ->map(fn (FragranceFamily $family) => [
                    'slug' => $family->slug,
                    'name' => (string) $family->name,
                ])
                ->all(),

            'occasions' => Occasion::query()
                ->whereHas('products', fn (Builder $q) => $q->published())
                ->orderBy('sort_order')
                ->get()
                ->map(fn (Occasion $occasion) => [
                    'slug' => $occasion->slug,
                    'name' => (string) $occasion->name,
                ])
                ->all(),

            'genders' => collect(Gender::cases())
                ->map(fn (Gender $gender) => [
                    'value' => $gender->value,
                    'label' => $gender->label(),
                ])
                ->all(),

            'priceRange' => [
                'min' => (float) ($bounds->min_price ?? 0),
                'max' => (float) ($bounds->max_price ?? 0),
                'minFormatted' => Money::format($bounds->min_price ?? 0),
                'maxFormatted' => Money::format($bounds->max_price ?? 0),
            ],

            'sorts' => self::SORTS,
        ];
    }
}
