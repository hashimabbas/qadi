<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Exceptions\CartException;
use App\Http\Controllers\Controller;
use App\Http\Resources\CartResource;
use App\Http\Resources\ShippingDestinationResource;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Governorate;
use App\Models\ProductVariant;
use App\Services\CartService;
use App\Support\Locale;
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
            'destinations' => ShippingDestinationResource::listed(),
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

        // The one toast that carries a way onward. A bottle added is
        // the moment the customer has to be told the order continues
        // somewhere else, and telling them without handing them the
        // door leaves them hunting for an icon.
        return $this->toast('success', __('cart.added'), [
            'label' => __('storefront.cart.open_cart'),
            'href' => Locale::route('cart'),
        ]);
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
     * heard a word from the cart. Every "Added to your cart" and every
     * refusal was silently dropped, and no test saw it. See TRAPS.md.
     *
     * `$action` draws a button inside the toast. It is a link the
     * customer may take, never the only way onward — the toast is gone
     * in four and a half seconds, so anything it offers has to exist
     * elsewhere on the page too.
     *
     * @param  array{label: string, href: string}|null  $action
     */
    private function toast(string $type, string $message, ?array $action = null): RedirectResponse
    {
        Inertia::flash('toast', array_filter([
            'type' => $type,
            'message' => $message,
            'action' => $action,
        ]));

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
}
