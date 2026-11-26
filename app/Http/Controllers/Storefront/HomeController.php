<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductCardResource;
use App\Models\Product;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('welcome', [
            'featured' => ProductCardResource::collection(
                Product::query()
                    ->published()
                    ->featured()
                    ->with(['family', 'variants', 'media'])
                    ->limit(3)
                    ->get(),
            ),
        ]);
    }
}
