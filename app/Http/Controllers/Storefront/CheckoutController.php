<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Enums\PaymentMethod;
use App\Exceptions\CartException;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\CartResource;
use App\Http\Resources\OrderResource;
use App\Mail\OrderPlaced;
use App\Models\Governorate;
use App\Models\Order;
use App\Services\CartService;
use App\Services\OrderService;
use App\Support\Locale;
use App\Support\Money;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Checkout: the last page of the shop, and the first page of a record.
 *
 * It is open to guests. Everything the courier needs is typed here, and
 * `OrderService` is what decides whether the shop can actually supply it.
 */
class CheckoutController extends Controller
{
    /** Orders a guest placed in this session, so they may read them back. */
    private const SESSION_ORDERS = 'placed_orders';

    public function __construct(
        private readonly CartService $carts,
        private readonly OrderService $orders,
    ) {}

    public function show(Request $request): Response|RedirectResponse
    {
        $cart = $this->carts->current($request->user());
        $this->carts->reconcile($cart);

        // Nothing to buy: the checkout form would have no total and no
        // purpose, so send them back to the bag rather than render it.
        if ($cart->items->isEmpty()) {
            return redirect()->to(Locale::route('cart'));
        }

        return Inertia::render('checkout/index', [
            'cart' => (new CartResource($cart))->resolve(),
            'governorates' => $this->governorateOptions(),
            'paymentMethods' => $this->paymentMethodOptions(),
            'consent' => __('checkout.consent'),
            'transferHelp' => [
                'title' => __('checkout.transfer.title'),
                'help' => __('checkout.transfer.help'),
                'warning' => __('checkout.transfer.warning'),
            ],
        ]);
    }

    public function store(StoreOrderRequest $request): RedirectResponse
    {
        $cart = $this->carts->current($request->user());

        // Stock moved while the form was open. The customer agreed to a
        // basket and a total; quietly placing a smaller order would be
        // a different deal than the one they accepted, so send them back
        // to the bag to see what changed.
        $adjusted = $this->carts->reconcile($cart);

        if ($adjusted !== []) {
            Inertia::flash('toast', [
                'type' => 'warning',
                'message' => __('cart.adjusted', [
                    'products' => implode(__('general.list_separator'), $adjusted),
                ]),
            ]);

            return redirect()->to(Locale::route('cart'));
        }

        $governorate = Governorate::query()
            ->where('code', $request->validated('governorate'))
            ->firstOrFail();

        try {
            $order = $this->orders->place(
                cart: $cart,
                governorate: $governorate,
                method: PaymentMethod::from($request->validated('payment_method')),
                details: [
                    'customer_name' => $request->validated('customer_name'),
                    // Read off the request, not the validated set: the
                    // normalised `01…` form is merged in after validation.
                    'customer_phone' => (string) $request->input('customer_phone'),
                    'customer_email' => $request->validated('customer_email'),
                    'city' => $request->validated('city'),
                    'street' => $request->validated('street'),
                    'notes' => $request->validated('notes'),
                ],
                user: $request->user(),
            );
        } catch (CartException $exception) {
            Inertia::flash('toast', ['type' => 'error', 'message' => $exception->getMessage()]);

            return back();
        }

        // A guest has no account to prove ownership with, so the session
        // remembers what it placed. The token in the URL covers the case
        // where the session is gone — a different device, or next week.
        $request->session()->push(self::SESSION_ORDERS, $order->number);

        if ($order->customer_email !== null) {
            Mail::to($order->customer_email)->queue(new OrderPlaced($order));
        }

        return redirect()->to(Locale::route('orders.show', [
            'order' => $order->number,
            't' => $order->token,
        ]));
    }

    /**
     * The confirmation page, which must stand alone.
     *
     * Most buyers give no email — see BRIEF.md 18 — so this page is the
     * only copy of the order they will ever have. It is reachable from
     * the session that placed it, from the token in its own URL, or by
     * the signed-in customer who owns it.
     */
    public function confirmation(Request $request, Order $order): Response
    {
        $this->authoriseOrder($request, $order);

        $order->load(['items', 'governorate']);

        return Inertia::render('orders/show', [
            'order' => (new OrderResource($order))->resolve(),
            // Straight from checkout, so the page leads with "thank
            // you" rather than reading as an order being looked up.
            'justPlaced' => $request->filled('t'),
        ]);
    }

    /**
     * The buyer says the transfer has gone out.
     *
     * This records a claim and nothing more: the order moves to "a human
     * must look at this". No code path may accept a payment — see
     * DECISIONS.md 15.
     */
    public function transferSent(Request $request, Order $order): RedirectResponse
    {
        $this->authoriseOrder($request, $order);

        $validated = $request->validate([
            'reference' => ['nullable', 'string', 'max:120'],
        ]);

        $this->orders->markTransferSent($order, $validated['reference'] ?? null);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('orders.transfer_noted')]);

        return back();
    }

    /* ---------------------------------------------------------------- */

    /** @throws HttpException */
    private function authoriseOrder(Request $request, Order $order): void
    {
        $placedHere = in_array(
            $order->number,
            (array) $request->session()->get(self::SESSION_ORDERS, []),
            true,
        );

        $hasToken = hash_equals($order->token, (string) $request->query('t', ''));

        $owns = $request->user() !== null && $order->user_id === $request->user()->getKey();

        // 404 rather than 403: order numbers are sequential, and telling
        // a stranger that QD-10042 exists is itself an answer.
        abort_unless($placedHere || $hasToken || $owns, 404);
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

    /**
     * The two methods the client actually has — DECISIONS.md 14.
     *
     * Bank transfer is offered only once the client's bank details are
     * in the settings; half a transfer screen is worse than none.
     *
     * @return array<int, array<string, mixed>>
     */
    private function paymentMethodOptions(): array
    {
        return collect(PaymentMethod::cases())
            ->reject(fn (PaymentMethod $method) => $method === PaymentMethod::BankTransfer
                && ! Settings::hasBankDetails())
            ->map(fn (PaymentMethod $method) => [
                'value' => $method->value,
                'label' => $method->label(),
            ])
            ->values()
            ->all();
    }
}
