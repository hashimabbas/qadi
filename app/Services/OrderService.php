<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\CartException;
use App\Models\Cart;
use App\Models\Governorate;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use App\Support\Locale;
use App\Support\Settings;
use Illuminate\Support\Facades\DB;

/**
 * Turning a bag into an order, and what may happen to it afterwards.
 *
 * The cart's `reconcile()` is advisory — it tells a browsing customer
 * that stock moved. This is the authoritative check: it runs inside a
 * transaction, locks the rows it is about to decrement, and refuses the
 * whole order rather than shipping a short one.
 */
class OrderService
{
    public function __construct(private readonly CartService $carts) {}

    /**
     * Places the bag as an order and empties it.
     *
     * @param  array{customer_name: string, customer_phone: string, customer_email: ?string, city: string, street: string, notes: ?string}  $details
     *
     * @throws CartException when the bag is empty or stock has moved
     */
    public function place(
        Cart $cart,
        Governorate $governorate,
        PaymentMethod $method,
        array $details,
        ?User $user = null,
    ): Order {
        if ($cart->items->isEmpty()) {
            throw CartException::emptyBag();
        }

        return DB::transaction(function () use ($cart, $governorate, $method, $details, $user): Order {
            // Locked for the length of the transaction: two customers
            // buying the last bottle at the same moment must not both be
            // told yes. `reconcile()` cannot do this — it does not lock.
            $variants = ProductVariant::query()
                ->whereIn('id', $cart->items->pluck('product_variant_id'))
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $subtotal = 0.0;
            $lines = [];

            foreach ($cart->items as $item) {
                $variant = $variants->get($item->product_variant_id);

                if ($variant === null || ! $variant->is_active) {
                    throw CartException::unavailable();
                }

                $variant->setRelation('product', $item->variant->product);
                $product = $variant->product;

                if (! $variant->allow_backorder && $variant->stock_quantity < $item->quantity) {
                    throw CartException::notEnoughStock(
                        (string) $product->name,
                        max(0, $variant->stock_quantity),
                    );
                }

                // A box withdrawn between browsing and paying. Charging
                // the bare price instead would change what was agreed.
                if ($item->with_box && ! $variant->hasBox()) {
                    throw CartException::boxUnavailable((string) $product->name);
                }

                $unitPrice = $variant->priceFor($item->with_box);
                $lineTotal = (float) $unitPrice * $item->quantity;
                $subtotal += $lineTotal;

                $lines[] = [
                    'product_variant_id' => $variant->getKey(),
                    // The bilingual name exactly as it read today, both
                    // locales, so a later rename cannot rewrite the order.
                    'product_name' => $product->getTranslations('name'),
                    'sku' => $variant->sku,
                    'size_ml' => $variant->size_ml,
                    'with_box' => $item->with_box,
                    'quantity' => $item->quantity,
                    'unit_price' => $unitPrice,
                    'line_total' => $lineTotal,
                ];

                if (! $variant->allow_backorder) {
                    $variant->decrement('stock_quantity', $item->quantity);
                }
            }

            $shipping = (float) $governorate->shipping_fee;

            $order = Order::create([
                'number' => Order::nextNumber(),
                'token' => Order::freshToken(),
                'user_id' => $user?->getKey(),
                'customer_name' => $details['customer_name'],
                'customer_phone' => $details['customer_phone'],
                'customer_email' => $details['customer_email'] ?? null,
                // The language this was bought in: a queued email renders
                // after the request is gone, and whoever rings the
                // customer needs to know which language to open with.
                'locale' => Locale::current(),
                'governorate_id' => $governorate->getKey(),
                'city' => $details['city'],
                'street' => $details['street'],
                'notes' => $details['notes'] ?? null,
                'status' => OrderStatus::Pending,
                'payment_method' => $method,
                'payment_status' => PaymentStatus::Pending,
                'subtotal' => $subtotal,
                'shipping_fee' => $shipping,
                'total' => $subtotal + $shipping,
                // Cash on delivery holds nothing open, so it never expires.
                'payment_due_at' => $method->needsReview()
                    ? now()->addHours(max(1, Settings::int('payment_hold_hours', 48)))
                    : null,
                'placed_at' => now(),
            ]);

            $order->items()->createMany($lines);

            $this->carts->clear($cart);

            return $order->load(['items', 'governorate']);
        });
    }

    /**
     * Records that the buyer says they have transferred.
     *
     * It changes nothing about the money: the order moves to "a human
     * must look at this", and only a human moves it out again.
     */
    public function markTransferSent(Order $order, ?string $reference = null): void
    {
        if (! $order->needsPaymentReview()) {
            return;
        }

        $order->forceFill([
            'payment_status' => PaymentStatus::AwaitingReview,
            'payment_reference' => $reference ?: $order->payment_reference,
        ])->save();
    }

    /** A staff member has seen the money arrive. */
    public function acceptPayment(Order $order, User $staff, ?string $reference = null, ?string $note = null): void
    {
        $order->forceFill([
            'payment_status' => PaymentStatus::Paid,
            'payment_reference' => $reference ?: $order->payment_reference,
            'payment_note' => $note,
            'payment_reviewed_at' => now(),
            'payment_reviewed_by' => $staff->getKey(),
            // Reviewed, so nothing is waiting on a clock any more.
            'payment_due_at' => null,
            'status' => $order->status === OrderStatus::Pending
                ? OrderStatus::Confirmed
                : $order->status,
        ])->save();
    }

    /** A staff member could not find the money. The stock goes back. */
    public function rejectPayment(Order $order, User $staff, ?string $note = null): void
    {
        $order->forceFill([
            'payment_status' => PaymentStatus::Rejected,
            'payment_note' => $note,
            'payment_reviewed_at' => now(),
            'payment_reviewed_by' => $staff->getKey(),
            'payment_due_at' => null,
        ])->save();

        $this->cancel($order, $note);
    }

    /**
     * Cancels an order and returns what it was holding to the shelf.
     *
     * Safe to call twice: an already cancelled order has given its stock
     * back once, and giving it back again would invent bottles.
     */
    public function cancel(Order $order, ?string $reason = null): void
    {
        if ($order->isCancelled()) {
            return;
        }

        DB::transaction(function () use ($order, $reason): void {
            foreach ($order->items as $item) {
                $variant = $item->variant;

                if ($variant !== null && ! $variant->allow_backorder) {
                    $variant->increment('stock_quantity', $item->quantity);
                }
            }

            $order->forceFill([
                'status' => OrderStatus::Cancelled,
                'cancelled_at' => now(),
                'payment_due_at' => null,
                'payment_note' => $reason ?? $order->payment_note,
            ])->save();
        });
    }

    /** Moves an order along its one-way track. */
    public function advance(Order $order, OrderStatus $to): void
    {
        if (! in_array($to, $order->status->nextStates(), true)) {
            return;
        }

        if ($to === OrderStatus::Cancelled) {
            $this->cancel($order);

            return;
        }

        $order->forceFill([
            'status' => $to,
            'delivered_at' => $to === OrderStatus::Delivered ? now() : $order->delivered_at,
            // Cash arrives with the courier; delivery is the moment it is
            // paid, and nothing else will ever record that.
            'payment_status' => $to === OrderStatus::Delivered
                && $order->payment_method === PaymentMethod::CashOnDelivery
                ? PaymentStatus::Paid
                : $order->payment_status,
        ])->save();
    }

    /**
     * Releases orders whose transfer window ran out.
     *
     * @return int how many were cancelled
     */
    public function expireUnpaid(): int
    {
        $expired = Order::query()->expired()->with('items.variant')->get();

        foreach ($expired as $order) {
            $this->cancel($order, __('orders.expired_note'));
        }

        return $expired->count();
    }
}
