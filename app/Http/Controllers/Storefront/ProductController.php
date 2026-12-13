<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductCardResource;
use App\Http\Resources\ProductDetailResource;
use App\Models\Product;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function __invoke(string $slug): Response
    {
        $product = Product::query()
            ->published()
            ->where('slug', $slug)
            ->with([
                'family',
                'occasions',
                'variants',
                // The notes' own media comes along: the pyramid asks each
                // note for its picture, and without this that is one query
                // per raw material on every product page.
                'topNotes.media',
                'heartNotes.media',
                'baseNotes.media',
                'media',
            ])
            ->firstOrFail();

        return Inertia::render('products/show', [
            // Resolved rather than returned as a resource: a lone
            // JsonResource would arrive wrapped in a `data` key, which
            // reads badly as an Inertia prop. Collections keep their
            // wrapper because the page also needs their pagination meta.
            'product' => (new ProductDetailResource($product))->resolve(),
            'related' => ProductCardResource::collection($this->related($product)),
        ]);
    }

    /**
     * Four more fragrances to show beneath the product.
     *
     * One query, ordered so the same olfactory family comes first and the
     * newest arrivals fill whatever is left — rather than two queries and
     * a merge, which made the return type ambiguous and the row order
     * depend on how many siblings happened to exist.
     *
     * @return EloquentCollection<int, Product>
     */
    private function related(Product $product): EloquentCollection
    {
        $query = Product::query()
            ->published()
            ->whereKeyNot($product->getKey())
            ->with(['family', 'variants', 'media']);

        // Prefer siblings from the same family. Plain `=` rather than
        // MySQL's `<=>`, so the query also runs on SQLite (which the test
        // suite uses); a product with no family simply skips the clause.
        if ($product->fragrance_family_id !== null) {
            $query->orderByRaw(
                'case when fragrance_family_id = ? then 0 else 1 end',
                [$product->fragrance_family_id],
            );
        }

        return $query
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(4)
            ->get();
    }
}
