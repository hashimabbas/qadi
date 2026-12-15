<?php

declare(strict_types=1);

/*
 * Every word the storefront says.
 *
 * Sent to React whole, once per request, as a shared Inertia prop — the
 * alternative is each controller listing the strings its page happens to
 * use, which drifts the moment a component moves. Keys are grouped by
 * where they are read, not by what they mean.
 */
return [
    // Named for `App\Enums\ShippingCountry`, which groups the delivery
    // select: Egypt by governorate, anywhere else as one country.
    // What a search result and a shared link show, under the name and
    // beside the card in `public/images/og-card.png`. Read alone, with no
    // heading above it — which is why it is not the home page's own copy.
    'meta' => [
        'description' => 'QADI — a Sudanese perfume house in Egypt. Oud, amber and rose composed in small batches, delivered across Egypt and to Sudan.',
        'image_alt' => 'The QADI mark in gold on midnight navy',
    ],

    'countries' => [
        'EG' => 'Egypt',
        'SD' => 'Sudan',
    ],

    'language' => [
        'ar' => 'العربية',
        'en' => 'English',
        'switch' => 'Read this page in :language',
    ],

    'nav' => [
        'home' => 'Home',
        'collection' => 'Collection',
        'shop' => 'Shop',
        'about' => 'About',
        'contact' => 'Contact',
        // Kept for the account icon, which is out of the header until
        // customer accounts exist. BRIEF 17: the shop is guest-first.
        'account' => 'Account',
        'cart' => 'Cart',
        'brand_home' => 'QADI — home',
        'skip' => 'Skip to content',
        'open_menu' => 'Open menu',
        'close_menu' => 'Close menu',
    ],

    'footer' => [
        // The house keeps one account per country. The row label
        // is what tells a customer which page an icon opens.
        'egypt' => 'Egypt',
        'sudan' => 'Sudan',
        // Read aloud in place of the icon: six identical marks
        // otherwise announce as "link" six times over.
        'follow_on' => 'QADI on :network, :country',
        'email' => 'Email the house',
        'shop' => 'Shop',
        'house' => 'The House',
        'service' => 'Service',
        'all_fragrances' => 'All Fragrances',
        // Kept for a curated collection page; there is no route for
        // one, so nothing links here. See the comment in site-footer.
        'maison_collection' => 'The Maison Collection',
        // `?type=` is not a shop filter — the link showed the whole
        // catalogue — and the house sells no discovery set yet.
        'discovery_sets' => 'Discovery Sets',
        'gift_guide' => 'Gift Guide',
        'our_story' => 'Our Story',
        'craftsmanship' => 'Craftsmanship',
        'contact' => 'Contact',
        'shipping' => 'Shipping & Delivery',
        'returns' => 'Returns',
        'track_order' => 'Track Your Order',
        'privacy' => 'Privacy Policy',
        'terms' => 'Terms of Sale',
        'city' => 'Cairo, Egypt',
        'rights' => 'All rights reserved.',
    ],

    'home' => [
        'eyebrow' => 'From Sudan to Egypt',
        'title' => 'The Art of Fragrance',
        'tagline' => 'Crafted to inspire. Made to last.',
        'intro' => 'Every bottle tells a story, every scent evokes an emotion, and every fragrance is designed as a timeless masterpiece.',
        'discover' => 'Discover the Collection',
        'our_story' => 'Our Story',
        'scroll' => 'Scroll',
        'bottle_alt' => 'Three QADI eau de parfum bottles on a gilded rock',

        'traits' => [
            'refined' => 'Refined',
            'elegant' => 'Elegant',
            'timeless' => 'Timeless',
        ],

        'story' => [
            'eyebrow' => 'Our Story',
            'title_lead' => 'From Sudan',
            'title_accent' => 'to Egypt',
            'one' => 'Our journey began in Sudan, where our brand earned a strong reputation and became a trusted name in luxury fragrances.',
            'two' => 'As we expanded to Egypt, we embraced a new chapter with a complete rebranding, introducing a fresh identity and a renewed vision.',
            'pull' => 'Starting over never stopped us — it inspired us to grow stronger.',
            'three' => 'Today, we continue to craft premium, long-lasting perfumes that blend exceptional quality with timeless elegance, offering fragrances that suit every taste and leave a lasting impression.',
        ],

        'collection' => [
            'eyebrow' => 'The Maison Collection',
            'title_lead' => 'Unlock Your',
            'title_accent' => 'Scent Story',
            'explore' => 'Explore All Fragrances',
        ],

        'pillars' => [
            'discovery_title' => 'Discovery Sets',
            'discovery_body' => 'Explore the house through curated miniatures before committing to a full bottle.',
            'bespoke_title' => 'Bespoke Service',
            'bespoke_body' => 'A private consultation to compose a scent that belongs to you alone.',
            'gift_title' => 'Gift Guide',
            'gift_body' => 'Elegant packaging and hand-picked pairings for every occasion.',
        ],
    ],

    'about' => [
        'title' => 'About QADI',
        'eyebrow' => 'The House',
        'heading' => 'The Art of Fragrance',
        // The motto in the *other* language: it belongs to the identity,
        // so both pages show both, and the page tags it with its own lang.
        'motto_other' => 'فن العطور',
        'intro' => 'At QADI we believe a fragrance is not merely a blend of scents and ingredients. It is an art form.',
        'philosophy' => 'Our motto reflects how we work: an unforgettable scent asks for vision, for craftsmanship, and for the hand of a true artist. Every bottle tells a story, every scent carries a feeling, and every fragrance is made to outlast the season it was born in.',

        'mission' => [
            'eyebrow' => 'Our Mission',
            'heading' => 'Crafting excellence in every scent',
            'intro' => 'We create premium perfumes that combine exceptional quality, artistic craftsmanship and long-lasting performance, to deliver a luxurious sensory experience.',
            'ingredients' => 'High-quality ingredients, sourced from the finest fragrance houses.',
            'lasting' => 'Scents that last, and that are remembered.',
            'packaging' => 'Packaging as elegant as what it holds.',
            'service' => 'Exceptional service, and a premium shopping experience.',
            'innovation' => 'Continuous innovation, never at the cost of quality.',
        ],

        'vision' => [
            'eyebrow' => 'Our Vision',
            'heading' => 'Shaping the future of luxury fragrance',
            'intro' => 'To become Egypt’s most admired luxury perfume brand, setting new standards in fragrance, craftsmanship and customer experience.',
            'first_choice' => 'The first choice of those who love a fine fragrance.',
            'timeless' => 'Timeless scents with an identity of their own.',
            'recognised' => 'A house known for elegance, exclusivity and innovation.',
            'confidence' => 'Confidence and self-expression, in every bottle.',
        ],

        'mark' => [
            'eyebrow' => 'The Mark',
            'heading' => 'Anatomy of a timeless mark',
            'intro' => 'The symbol and the wordmark are drawn to work as one: a single identity, precise and unmistakable.',
            'circle_title' => 'The circle',
            'circle_body' => 'A thick, unbroken ring — an ode to luxury, to perfection, and to design that does not date.',
            'word_title' => 'The word',
            'word_body' => 'QADI is set in no standard typeface. It was drawn for the house, and the letter A is where that shows most.',
            'palette_title' => 'The colours',
            'palette_body' => 'Midnight navy and Arabian gold, with champagne and soft sand kept for the quieter detail.',
        ],

        'cta' => [
            'heading' => 'Find the one that is yours',
            'body' => 'Every fragrance in the house was composed to be worn, not admired from a shelf.',
            'shop' => 'Explore the collection',
            'contact' => 'Talk to us',
        ],
    ],

    'shop' => [
        'title' => 'Shop',
        'eyebrow' => 'The Collection',
        'heading' => 'Every Fragrance',
        'search' => 'Search by name or note…',
        'search_label' => 'Search fragrances',
        'sort_by' => 'Sort by',
        'sort' => [
            'newest' => 'Newest first',
            'price_asc' => 'Price: low to high',
            'price_desc' => 'Price: high to low',
            'name' => 'Alphabetical',
        ],
        'filters' => 'Filters',
        'close_filters' => 'Close filters',
        'clear' => 'Clear all',
        'family' => 'Olfactory family',
        'all_families' => 'All families',
        'gender' => 'Intended for',
        'everyone' => 'Everyone',
        'occasion' => 'Occasion',
        'any_occasion' => 'Any occasion',
        'availability' => 'Availability',
        'in_stock_only' => 'In stock only',
        'price' => 'Price',
        'min' => 'Min',
        'max' => 'Max',
        'min_label' => 'Minimum price',
        'max_label' => 'Maximum price',
        'apply' => 'Apply',
        'results' => ':count fragrance|:count fragrances',
        'showing' => 'Showing :from–:to of :total',
        'empty_title' => 'Nothing matches that search',
        'empty_body' => 'Try a different note, or clear the filters to see the whole collection.',
        'pagination' => 'Pagination',
        'from_price' => 'from',
        'with_gift_box' => ':price with gift box',
        'clear_search' => 'Clear the search',
        'active_filters' => 'Filtering by',
        'remove_filter' => 'Remove :filter',
        'price_between' => ':min – :max',
        'loading' => 'Loading fragrances…',
        'sold_out' => 'Sold out',
    ],

    'product' => [
        'back' => 'The Collection',
        'size' => 'Size',
        'presentation' => 'Presentation',
        'bottle_only' => 'Bottle only',
        'with_box' => 'With gift box',
        'without_box_price' => ':price without the box',
        'with_box_price' => ':price with the gift box',
        'save_percent' => 'Save :percent%',
        'low_stock' => 'Only a few left',
        'add_to_bag' => 'Add to cart',
        'adding' => 'Adding…',
        'sold_out' => 'Sold out',
        'decrease' => 'Decrease quantity',
        'increase' => 'Increase quantity',
        'previous_image' => 'Previous image',
        'next_image' => 'Next image',
        'view_image' => 'View image :number',
        'assurance_delivery' => 'Delivered across Egypt in 2–4 days',
        'assurance_authentic' => 'Authentic, sealed and guaranteed',
        'assurance_cod' => 'Cash on delivery available',
        'pyramid_eyebrow' => 'The Composition',
        'pyramid_title' => 'Fragrance Pyramid',
        'story_eyebrow' => 'The Story',
        'related_eyebrow' => 'You May Also Like',
        'related_title' => 'More from the house',
    ],

    'cart' => [
        'title' => 'Your Cart',
        'eyebrow' => 'Your Cart',
        'empty_title' => 'Your cart is empty',
        'empty_body' => 'Nothing has been chosen yet — the collection is waiting.',
        'browse' => 'Browse the collection',
        'continue' => 'Continue shopping',
        'clear' => 'Empty the cart',
        'clear_confirm' => 'Empty the whole cart?',
        'clear_yes' => 'Yes, empty it',
        'clear_no' => 'Keep it',
        'remove' => 'Remove :product',
        'decrease' => 'Decrease quantity',
        'increase' => 'Increase quantity',
        'only_left' => 'Only :count left in stock',
        'bottles' => 'one bottle|:count bottles',
        'summary' => 'Summary',
        'subtotal' => 'Subtotal',
        'delivery' => 'Delivery',
        'select_governorate' => 'Select destination',
        'governorate' => 'Delivering to',
        'total' => 'Total',
        'checkout' => 'Checkout',
        'cod_note' => 'Cash on delivery available',
        'delivery_window' => 'Arrives in :window',

        // Shown wherever the cart is not empty and the page is not the
        // cart. The customer was otherwise left to guess that the order
        // continues from an icon in the corner.
        'in_bag' => 'One bottle in your cart|:count bottles in your cart',
        'go_to_bag' => 'Open the cart',
        // The toast's own button, after something is added.
        'open_cart' => 'Open the cart',
    ],

    /*
     * The three screens an order takes. Named so a first-time customer
     * can see the end of the process before starting it.
     */
    'steps' => [
        'label' => 'Order progress',
        'bag' => 'Cart',
        'details' => 'Details',
        'confirm' => 'Confirmation',
    ],

    'checkout' => [
        'title' => 'Checkout',
        'eyebrow' => 'Checkout',
        'heading' => 'Where is it going?',
        'back' => 'Back to the cart',
        'your_details' => 'Your details',
        'name' => 'Full name',
        'phone' => 'Mobile number',
        'phone_hint' => 'We call it about the delivery; add the country code if it is not Egyptian.',
        'email' => 'Email',
        'email_hint' => 'Optional — for a copy of this order.',
        'address' => 'Delivery address',
        'governorate' => 'Governorate or country',
        'choose_governorate' => 'Choose where it is going',
        'city' => 'City or area',
        'street' => 'Street and building',
        'notes' => 'Anything the courier should know',
        'notes_hint' => 'Optional.',
        'payment' => 'Payment',
        'summary' => 'Your order',
        'subtotal' => 'Subtotal',
        'delivery' => 'Delivery',
        'arrives' => 'Arrives in',
        'place' => 'Place the order',
        'placing' => 'Placing…',
        'no_account' => 'No account needed',
    ],

    'contact' => [
        'title' => 'Contact',
        'eyebrow' => 'The House',
        'heading' => 'Write to us',
        'intro' => 'Tell us what you need and we will answer — on WhatsApp, usually the same day.',
        'reach_heading' => 'Reach us directly',
        'reach_email' => 'Email',
        'reach_phone' => 'Telephone',
        'reach_whatsapp' => 'WhatsApp',
        'reach_whatsapp_action' => 'Open a chat',
        'reach_empty' => 'Our direct lines are being set up. Until then, the form reaches us just as well.',
        'hours' => 'We read messages on Saturday to Thursday.',
        'form_heading' => 'Your message',
        'topic' => 'What is this about?',
        'name' => 'Full name',
        'phone' => 'Mobile number',
        'phone_hint' => 'We answer on WhatsApp; add the country code if it is not Egyptian.',
        'email' => 'Email',
        'email_hint' => 'Optional.',
        'message' => 'Your message',
        'message_hint' => 'Up to 2000 characters.',
        'message_placeholder' => 'How can we help?',
        'send' => 'Send the message',
        'sending' => 'Sending…',
        'privacy_note' => 'We keep what you write here only to answer it.',
    ],

    'order' => [
        'thank_you' => 'Thank you',
        'your_order' => 'Your order',
        'keep_page' => 'Keep this page — it is your receipt. We will call :phone about the delivery.',
        'delivering_to' => 'Delivering to',
        'what_you_ordered' => 'What you ordered',
        'subtotal' => 'Subtotal',
        'delivery' => 'Delivery',
        'total' => 'Total',
        'continue' => 'Continue shopping',

        /*
         * `/orders/track`. The phone is the key and the order number only
         * narrows the search, so the hints have to say so: a customer who
         * lost their link does not have the number, and a field that
         * looks required would turn away the very person this page is for.
         */
        'track' => [
            'title' => 'Track Your Order',
            'eyebrow' => 'Your Order',
            'heading' => 'Find your order again',
            'intro' => 'Enter the mobile number you ordered with. The order number is optional — it only narrows the search.',
            'phone' => 'Mobile number',
            'phone_hint' => 'The number you gave the courier.',
            'number' => 'Order number',
            'number_hint' => 'Optional, for example QD-10006.',
            'submit' => 'Find my order',
            'searching' => 'Searching…',
            'results' => 'Your orders',
            'results_hint' => 'Open an order to see its details, or to tell us a transfer has gone out.',
            'placed_on' => 'Placed :date',
            'items' => ':count item|:count items',
            'open' => 'Open order',
            'privacy_note' => 'We show only the orders placed with this number, and nothing is sent anywhere.',
        ],

        'transfer' => [
            'title' => 'Bank transfer',
            'intro' => 'Transfer :total to the account below, then send the notice from your banking app — or the counter receipt — on WhatsApp. Your order is held until we confirm it.',
            'bank' => 'Bank',
            'account_name' => 'Account name',
            'account_number' => 'Account number',
            'iban' => 'IBAN',
            'copy' => 'Copy :field',
            'send' => 'Send the receipt on WhatsApp',
            'no_number' => 'Send the transfer notice to the shop, and we will confirm your order.',
            'warning' => 'Send only the transfer notice. Never send a card number or a PIN.',
            'received' => 'We have your note and are checking the transfer.',
        ],
    ],
];
