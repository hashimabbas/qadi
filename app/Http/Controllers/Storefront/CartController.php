<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Exceptions\CartException;
use App\Http\Controllers\Controller;
use App\Http\Resources\CartResource;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Governorate;
use App\Models\ProductVariant;
use App\Services\CartService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CartController extends Controller
{
    public function __construct(private readonly CartService $carts) {}

    public function show(Request $request): Response
    {
        $cart = $this->carts->current($request->user());

        // Stock can fall while a bag sits. Say so here, not at payment.
        $adjusted = $this->carts->reconcile($cart);

        $response = Inertia::render('cart/index', [
            'cart' => (new CartResource($cart))->resolve(),
            'governorates' => $this->governorateOptions(),
        ]);

        if ($adjusted !== []) {
            $response->flash('toast', [
                'type' => 'warning',
                'message' => __('cart.adjusted', [
                    'products' => implode(__('general.list_separator'), $adjusted),
                ]),
            ]);
        }

        return $response;
    }

    public function store(Request $request): RedirectResponse
    {
        // A checkbox reaches the server as "on", "true" or "false" —
        // none of which the `boolean` rule accepts, and all of which are
        // truthy when cast. Normalising first means one true/false value
        // is validated, stored and charged.
        $request->merge(['with_box' => $request->boolean('with_box')]);

        $validated = $request->validate([
            'variant' => ['required', 'integer', Rule::exists('product_variants', 'id')],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:'.CartService::MAX_PER_LINE],
            'with_box' => ['nullable', 'boolean'],
        ]);

        $variant = ProductVariant::query()
            ->with('product')
            ->whereKey($validated['variant'])
            ->firstOrFail();

        $cart = $this->carts->current($request->user());

        try {
            // A browser form posts numbers as strings, and `validate`
            // checks the value without casting it — so this must be cast
            // before it reaches a typed signature.
            $this->carts->add(
                $cart,
                $variant,
                (int) ($validated['quantity'] ?? 1),
                $request->boolean('with_box'),
            );
        } catch (CartException $exception) {
            return $this->toast('error', $exception->getMessage());
        }

        return $this->toast('success', __('cart.added'));
    }

    public function update(Request $request, CartItem $item): RedirectResponse
    {
        $cart = $this->authorizedCart($request, $item);

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:0', 'max:'.CartService::MAX_PER_LINE],
        ]);

        try {
            $this->carts->updateQuantity($cart, $item, (int) $validated['quantity']);
        } catch (CartException $exception) {
            return $this->toast('error', $exception->getMessage());
        }

        return $this->toast('success', __('cart.updated'));
    }

    public function destroy(Request $request, CartItem $item): RedirectResponse
    {
        $cart = $this->authorizedCart($request, $item);

        $this->carts->remove($cart, $item);

        return $this->toast('success', __('cart.removed'));
    }

    public function clear(Request $request): RedirectResponse
    {
        $this->carts->clear($this->carts->current($request->user()));

        return $this->toast('success', __('cart.cleared'));
    }

    /** Chooses the delivery governorate, which fixes the shipping fee. */
    public function setGovernorate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'governorate' => [
                'nullable', 'string',
                Rule::exists('governorates', 'code')->where('is_active', true),
            ],
        ]);

        $this->carts->setGovernorate(
            $this->carts->current($request->user()),
            filled($validated['governorate'] ?? null)
                ? Governorate::firstWhere('code', $validated['governorate'])
                : null,
        );

        return back();
    }

    /* ---------------------------------------------------------------- */

    /**
     * Returns to the previous page carrying a toast.
     *
     * `Inertia::flash()`, not `->with('flash', ...)`. A session key named
     * "flash" is only a session key: nothing shares it into the page, so
     * the toaster — which listens on Inertia's own flash channel — never
     * heard a word from the bag. Every "Added to your bag" and every
     * refusal was silently dropped, and no test saw it. See TRAPS.md.
     */
    private function toast(string $type, string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => $type, 'message' => $message]);

        return back();
    }

    /**
     * Confirms the line belongs to the visitor's own bag.
     *
     * Cart item ids are sequential and guessable, so without this check
     * anyone could edit a stranger's bag by changing the id in the URL.
     */
    private function authorizedCart(Request $request, CartItem $item): Cart
    {
        $cart = $this->carts->current($request->user());

        abort_unless($item->cart_id === $cart->getKey(), 404);

        return $cart;
    }

    /** @return array<int, array<string, mixed>> */
    private function governorateOptions(): array
    {
        return Governorate::query()
            ->active()
            ->get()
            ->map(fn (Governorate $governorate) => [
                'code' => $governorate->code,
                'name' => (string) $governorate->name,
                'fee' => Money::format($governorate->shipping_fee),
                'deliveryWindow' => $governorate->deliveryWindow(),
            ])
            ->all();
    }
}
