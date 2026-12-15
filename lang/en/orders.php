<?php

declare(strict_types=1);

return [
    'status' => [
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'shipped' => 'Shipped',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
    ],

    'payment_method' => [
        'cash_on_delivery' => 'Cash on delivery',
        'bank_transfer' => 'Bank transfer',
    ],

    'payment_status' => [
        'pending' => 'Awaiting payment',
        'awaiting_review' => 'Under review',
        'paid' => 'Paid',
        'rejected' => 'Not received',
    ],

    'invalid_phone' => 'Enter a mobile number: an Egyptian one like 01012345678, or any other with its country code, like +249912345678.',

    'placed' => 'Your order :number has been placed.',
    'transfer_noted' => 'Thank you — we will confirm your transfer shortly.',
    'expired_note' => 'Cancelled automatically: no transfer was confirmed in time.',

    /*
     * The WhatsApp message the confirmation page writes for the buyer.
     * The order number is what ties the chat to the row, so it must stay
     * in every translation of this line.
     */
    'whatsapp_message' => 'Hello, I would like to confirm payment for order :number, amount :total. The transfer notice is attached.',

    /*
     * The two lines `/orders/track` fails with. They are server-side
     * because a validator raises them; everything the page itself says
     * is in `storefront.order.track` with the rest of the storefront.
     *
     * `not_found` covers every kind of miss on purpose — a message that
     * distinguished a wrong phone from a wrong order number would answer
     * the question an enumerator is asking.
     */
    'track' => [
        'not_found' => 'We could not find an order with these details. Check the number you ordered with and try again.',
        'throttled' => 'Too many attempts. Please try again in :minutes minutes.',
    ],

    'mail' => [
        'subject' => 'Your QADI order :number',
        'greeting' => 'Thank you, :name.',
        'intro' => 'We have received your order and will be in touch on :phone.',
        'cod' => 'You will pay :total in cash when the courier arrives.',
        'transfer' => 'Your order is held until we confirm your transfer of :total.',
        'items' => 'What you ordered',
        'delivery' => 'Delivering to',
        'subtotal' => 'Subtotal',
        'shipping' => 'Delivery',
        'total' => 'Total',
        'footer' => 'QADI — the art of fragrance.',
    ],
];
