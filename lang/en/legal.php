<?php

declare(strict_types=1);

/*
 * The privacy policy and the terms, in prose.
 *
 * A **draft** written from what the shop actually does — guest checkout,
 * a phone number as the identity of an order, a payment notice sent on
 * WhatsApp, delivery to Egypt and Sudan. It is not legal advice and the
 * client should have a lawyer read it before it is relied on; the open
 * points are listed in BRIEF.md.
 *
 * `:shop`, `:phone`, `:email`, `:hours` and `:days` are filled from the
 * shop settings, so the client changes a contact detail in the admin and
 * both pages follow.
 */
return [
    'updated' => 'Last updated :date',
    'contact_heading' => 'Talk to us',
    'contact_body' => 'Questions about any of this reach us at :email, or on :phone.',

    'privacy' => [
        'title' => 'Privacy Policy',
        'intro' => 'This page says what :shop keeps about you, why we keep it, and for how long. We ask for as little as an order needs, and we do not sell it to anybody.',

        'sections' => [
            [
                'heading' => 'What we keep',
                'body' => "When you place an order we store your name, your mobile number, your delivery address, what you ordered and what you paid. An email address is optional — give one and we send a copy of the order to it; leave it empty and your order works exactly the same.\n\nIf you pay by bank transfer you may send us the notice your banking app produced. That picture stays in our WhatsApp conversation with you; we do not upload it to this website or keep it on our servers. What we record against the order is the reference you give us and whether the payment was accepted.",
            ],
            [
                'heading' => 'Why we keep it',
                'body' => 'To pack and deliver your order, to call you about it if something is unclear, to confirm a payment, and to keep the record of a sale that both of us can point to later. That is all.',
            ],
            [
                'heading' => 'Who sees it',
                'body' => "Only the people running :shop, and the courier — who is given your name, address and phone number because there is no other way to deliver to you.\n\nWe do not sell your details, rent them, or pass them to anyone for advertising.",
            ],
            [
                'heading' => 'How long we keep it',
                'body' => 'An order and its delivery details are kept as the record of a sale. A cart you filled and abandoned is cleared out after a while. If you want your details removed, write to us and we will remove what we are not required to keep.',
            ],
            [
                'heading' => 'Cookies',
                'body' => "This site uses a small number of cookies and nothing else: one remembers your cart so it survives a refresh, one remembers whether you are reading in Arabic or English, and one keeps you signed in if you have an account.\n\nThere is no advertising cookie and no third-party tracker on this site.",
            ],
            [
                'heading' => 'Your choices',
                'body' => 'You can ask us what we hold about you, ask us to correct it, or ask us to delete it. Write to us and we will answer.',
            ],
        ],
    ],

    'terms' => [
        'title' => 'Terms of Sale',
        'intro' => 'These terms cover buying from :shop. Placing an order means you accept them.',

        'sections' => [
            [
                'heading' => 'Ordering',
                'body' => 'You do not need an account. An order exists once you have placed it and seen its number; keep that page, it is your receipt. We may call you on the number you gave to confirm it.',
            ],
            [
                'heading' => 'Prices',
                'body' => 'All prices are in Egyptian pounds and include the gift box only when you choose it — the boxed price is shown beside the plain one before you buy. The price you pay is the price shown when you place the order; a later change to our prices does not affect an order already placed.',
            ],
            [
                'heading' => 'Availability',
                'body' => 'Stock is held for you the moment you order. If something sells out while your cart is open, we tell you before you pay rather than after — we would rather lose the sale than send you a short order.',
            ],
            [
                'heading' => 'Delivery',
                'body' => "We deliver anywhere in Egypt, and to Sudan. The fee depends on where the order is going and is shown before you confirm, along with how long delivery usually takes.\n\nWe ship nowhere else. Delivery windows are the courier's usual times, not a guarantee — public holidays, customs and the weather move them.",
            ],
            [
                'heading' => 'Paying',
                'body' => "Two ways: cash to the courier when your order arrives, or a bank transfer.\n\nIf you transfer, send us the notice from your banking app — or the branch receipt — on WhatsApp, with your order number. A person checks it against the account and then confirms your order. Nothing is automatic, so allow a little time. We hold your order for :hours hours while we wait; after that it is cancelled and the bottles go back on the shelf. You can simply order again.",
            ],
            [
                'heading' => 'Cancelling and returning',
                'body' => "Call us before your order ships and we will cancel it. If you paid by transfer, the money goes back the way it came.\n\nAfter delivery you have :days days to return a fragrance **unopened and with its seal intact**. Perfume cannot be resold once it has been opened, which is why an opened bottle can only be returned if it arrived damaged or is not what you ordered — tell us within 48 hours and send a photograph, and we will replace it or refund it.",
            ],
            [
                'heading' => 'What you receive',
                'body' => 'Photographs are of the actual product, but screens differ and packaging is occasionally updated. A small difference in the box is not a fault; a different fragrance, a damaged bottle or a broken seal is, and we will put it right.',
            ],
            [
                'heading' => 'If these terms change',
                'body' => 'We may update this page. The version that applies to your order is the one published on the day you placed it, and the date at the top says when it last changed.',
            ],
        ],
    ],
];
